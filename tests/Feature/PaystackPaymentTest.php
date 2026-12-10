<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Inventory;
use App\Models\InventoryReservation;
use App\Models\Order;
use App\Models\PaymentAttempt;
use App\Models\Product;
use App\Models\User;
use App\Services\Inventory\InventoryService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaystackPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_checkout_initializes_a_server_priced_paystack_transaction(): void
    {
        config([
            'services.paystack.secret_key' => 'sk_test_for_tests_only',
            'services.paystack.webhook_secret' => 'whsec_test_for_tests_only',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.paystack.co/transaction/initialize' => function (HttpRequest $request) {
                return Http::response([
                    'status' => true,
                    'data' => [
                        'authorization_url' => 'https://checkout.paystack.com/test-authorization',
                        'access_code' => 'test-access-code',
                        'reference' => $request['reference'],
                    ],
                ]);
            },
        ]);
        $product = Product::factory()->create([
            'price_cents' => 1299,
            'stock_quantity' => 3,
        ]);
        $this->postJson(route('cart.items.store'), [
            'product_slug' => $product->slug,
            'quantity' => 2,
        ])->assertOk();
        $cart = Cart::query()->firstOrFail();
        $this->withCookie(config('session.cookie'), $cart->session_id);

        $response = $this->post(route('checkout.store'), $this->checkoutData());

        $response->assertRedirect('https://checkout.paystack.com/test-authorization');
        $order = Order::query()->firstOrFail();
        $attempt = PaymentAttempt::query()->firstOrFail();
        $this->assertSame($order->payment->id, $attempt->payment_id);
        $this->assertSame('payment_pending', $order->status);
        $this->assertSame('paystack', $order->payment->provider);
        $this->assertSame('pending', $order->payment->status);
        $this->assertSame('https://checkout.paystack.com/test-authorization', $attempt->authorization_url);
        $this->assertDatabaseHas('orders', ['total_cents' => 2598]);
        $this->assertSame(3, $product->fresh()->stock_quantity);
        $this->assertFalse(Order::query()->firstOrFail()->items()->firstOrFail()->stock_deducted);

        Http::assertSent(fn (HttpRequest $request): bool => $request->url() === 'https://api.paystack.co/transaction/initialize'
            && $request->hasHeader('Authorization', 'Bearer sk_test_for_tests_only')
            && $request['email'] === 'ada@example.test'
            && $request['amount'] === 2598
            && $request['currency'] === 'NGN'
            && $request['reference'] === $attempt->reference
            && $request['metadata']['order_uuid'] === $order->uuid);
    }

    public function test_checkout_without_paystack_credentials_creates_no_order_or_stock_change(): void
    {
        config(['services.paystack.secret_key' => null]);
        Http::preventStrayRequests();
        $product = Product::factory()->create(['stock_quantity' => 3]);
        $this->addProductToCart($product);

        $this->from(route('cart.show'))
            ->post(route('checkout.store'), $this->checkoutData())
            ->assertRedirect(route('cart.show'))
            ->assertSessionHasErrors('payment');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(3, $product->fresh()->stock_quantity);
        $this->assertDatabaseCount('cart_items', 1);
    }

    public function test_verified_paystack_callback_marks_order_paid_and_confirms_variant_inventory_once(): void
    {
        $this->configurePaystack();
        Http::preventStrayRequests();
        Http::fake([
            'https://api.paystack.co/transaction/initialize' => $this->initializeResponse(),
            'https://api.paystack.co/transaction/verify/*' => fn (HttpRequest $request) => $this->verificationResponse($request, 2000),
        ]);
        $product = Product::factory()->create(['stock_quantity' => 3]);
        $variant = $product->variants()->create([
            'sku' => 'PAYSTACK-CALLBACK-001',
            'title' => 'Medium',
            'attributes' => ['size' => 'Medium'],
            'price_minor' => 1000,
            'is_active' => true,
            'is_default' => true,
        ]);
        $variant->inventory()->update(['quantity_on_hand' => 3]);
        $this->addProductToCart($product, 2, $variant->id);
        $this->post(route('checkout.store'), $this->checkoutData())->assertRedirect('https://checkout.paystack.com/test-authorization');
        $order = Order::query()->firstOrFail();
        $attempt = PaymentAttempt::query()->firstOrFail();

        $callbackUrl = route('payments.paystack.callback', ['reference' => $attempt->reference]);
        $this->get($callbackUrl)->assertRedirect(route('orders.show', ['order' => $order->uuid]));
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame('paid', $order->payment->fresh()->status);
        $this->assertDatabaseHas('inventory', [
            'variant_id' => $variant->id,
            'quantity_on_hand' => 1,
            'reserved_quantity' => 0,
        ]);
        $this->assertDatabaseHas('inventory_reservations', [
            'order_id' => $order->id,
            'status' => 'confirmed',
        ]);
        $this->assertDatabaseCount('order_status_histories', 1);

        $this->get($callbackUrl)->assertRedirect(route('orders.show', ['order' => $order->uuid]));
        $this->assertSame(1, Inventory::query()->where('variant_id', $variant->id)->value('quantity_on_hand'));
        $this->assertDatabaseCount('order_status_histories', 1);
    }

    public function test_verified_paystack_callback_deducts_legacy_stock_once(): void
    {
        $this->configurePaystack();
        Http::preventStrayRequests();
        Http::fake([
            'https://api.paystack.co/transaction/initialize' => $this->initializeResponse(),
            'https://api.paystack.co/transaction/verify/*' => fn (HttpRequest $request) => $this->verificationResponse($request, 2000),
        ]);
        $product = Product::factory()->create(['price_cents' => 1000, 'stock_quantity' => 3]);
        $this->addProductToCart($product, 2);
        $this->post(route('checkout.store'), $this->checkoutData())
            ->assertRedirect('https://checkout.paystack.com/test-authorization');
        $order = Order::query()->firstOrFail();
        $attempt = PaymentAttempt::query()->firstOrFail();

        $this->assertSame(3, $product->fresh()->stock_quantity);
        $this->assertFalse($order->items()->firstOrFail()->stock_deducted);

        $callbackUrl = route('payments.paystack.callback', ['reference' => $attempt->reference]);
        $this->get($callbackUrl)->assertRedirect(route('orders.show', ['order' => $order->uuid]));

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame(1, $product->fresh()->stock_quantity);
        $this->assertTrue($order->items()->firstOrFail()->stock_deducted);

        $this->get($callbackUrl)->assertRedirect(route('orders.show', ['order' => $order->uuid]));
        $this->assertSame(1, $product->fresh()->stock_quantity);
    }

    public function test_expired_unpaid_order_releases_variant_and_legacy_product_stock(): void
    {
        $this->configurePaystack();
        Http::preventStrayRequests();
        Http::fake([
            'https://api.paystack.co/transaction/initialize' => $this->initializeResponse(),
        ]);
        $product = Product::factory()->create(['stock_quantity' => 3]);
        $this->addProductToCart($product, 2);
        $this->post(route('checkout.store'), $this->checkoutData())
            ->assertRedirect('https://checkout.paystack.com/test-authorization');

        $order = Order::query()->firstOrFail();
        $reservation = InventoryReservation::query()->where('order_id', $order->id)->firstOrFail();
        $reservation->update(['expires_at' => now()->subMinute()]);

        $this->assertSame(1, app(InventoryService::class)->releaseExpiredReservations());

        $this->assertSame(3, $product->fresh()->stock_quantity);
        $this->assertSame('payment_expired', $order->fresh()->status);
        $this->assertSame('expired', $order->payment->fresh()->status);
        $this->assertSame('expired', $reservation->fresh()->status);
    }

    public function test_callback_does_not_accept_a_successful_transaction_with_the_wrong_amount(): void
    {
        $this->configurePaystack();
        Http::preventStrayRequests();
        Http::fake([
            'https://api.paystack.co/transaction/initialize' => $this->initializeResponse(),
            'https://api.paystack.co/transaction/verify/*' => fn (HttpRequest $request) => $this->verificationResponse($request, 1),
        ]);
        $product = Product::factory()->create(['stock_quantity' => 3, 'price_cents' => 1299]);
        $this->addProductToCart($product, 1);
        $this->post(route('checkout.store'), $this->checkoutData())->assertRedirect('https://checkout.paystack.com/test-authorization');
        $order = Order::query()->firstOrFail();
        $attempt = PaymentAttempt::query()->firstOrFail();

        $this->get(route('payments.paystack.callback', ['reference' => $attempt->reference]))
            ->assertRedirect(route('orders.show', ['order' => $order->uuid]))
            ->assertSessionHasErrors('payment');

        $this->assertSame('payment_pending', $order->fresh()->status);
        $this->assertSame('pending', $order->payment->fresh()->status);
        $this->assertDatabaseCount('order_status_histories', 0);
    }

    public function test_paystack_webhook_rejects_an_invalid_signature_without_calling_paystack(): void
    {
        $this->configurePaystack();
        Http::preventStrayRequests();
        $payload = json_encode(['event' => 'charge.success', 'data' => ['reference' => 'unknown']], JSON_THROW_ON_ERROR);

        $this->call('POST', route('payments.paystack.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_PAYSTACK_SIGNATURE' => 't='.now()->timestamp.',v1=whk_test:'.str_repeat('0', 128),
        ], $payload)->assertUnauthorized();
    }

    public function test_customer_cannot_verify_another_customers_payment_reference(): void
    {
        $this->configurePaystack();
        Http::preventStrayRequests();
        $owner = User::factory()->create();
        $owner->assignRole('customer');
        $otherCustomer = User::factory()->create();
        $otherCustomer->assignRole('customer');
        $order = Order::query()->create([
            'user_id' => $owner->id,
            'uuid' => (string) Str::uuid(),
            'idempotency_key' => (string) Str::uuid(),
            'cart_session_id' => (string) Str::uuid(),
            'customer_name' => $owner->name,
            'customer_email' => $owner->email,
            'customer_phone' => '+2348000000000',
            'delivery_address' => '42 Private Street',
            'status' => 'payment_pending',
            'total_cents' => 1299,
        ]);
        $payment = $order->payment()->create([
            'idempotency_key' => (string) Str::uuid(),
            'amount_cents' => 1299,
            'status' => 'pending',
        ]);
        $attempt = $payment->attempts()->create([
            'reference' => 'CC-PRIVATE-REFERENCE',
            'status' => 'pending',
        ]);

        $this->actingAs($otherCustomer)
            ->get(route('payments.paystack.callback', ['reference' => $attempt->reference]))
            ->assertNotFound();

        $this->assertSame('payment_pending', $order->fresh()->status);
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_valid_paystack_webhook_settles_a_payment_once(): void
    {
        $this->configurePaystack();
        Http::preventStrayRequests();
        Http::fake([
            'https://api.paystack.co/transaction/initialize' => $this->initializeResponse(),
            'https://api.paystack.co/transaction/verify/*' => fn (HttpRequest $request) => $this->verificationResponse($request, 2000),
        ]);
        $product = Product::factory()->create(['stock_quantity' => 3]);
        $variant = $product->variants()->create([
            'sku' => 'PAYSTACK-WEBHOOK-001',
            'title' => 'Regular',
            'attributes' => ['size' => 'Regular'],
            'price_minor' => 1000,
            'is_active' => true,
        ]);
        $variant->inventory()->update(['quantity_on_hand' => 3]);
        $this->addProductToCart($product, 2, $variant->id);
        $this->post(route('checkout.store'), $this->checkoutData())->assertRedirect('https://checkout.paystack.com/test-authorization');
        $order = Order::query()->firstOrFail();
        $attempt = PaymentAttempt::query()->firstOrFail();
        $payload = json_encode([
            'event' => 'charge.success',
            'data' => ['reference' => $attempt->reference],
        ], JSON_THROW_ON_ERROR);
        $timestamp = now()->timestamp;
        $signature = hash_hmac('sha512', $timestamp.'.'.$payload, 'whsec_test_for_tests_only');
        $server = [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_PAYSTACK_SIGNATURE' => 't='.$timestamp.',v1=whk_test:'.$signature,
        ];

        $this->call('POST', route('payments.paystack.webhook'), [], [], [], $server, $payload)->assertOk();
        $this->call('POST', route('payments.paystack.webhook'), [], [], [], $server, $payload)->assertOk();

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame('paid', $order->payment->fresh()->status);
        $this->assertDatabaseHas('inventory', [
            'variant_id' => $variant->id,
            'quantity_on_hand' => 1,
            'reserved_quantity' => 0,
        ]);
        $this->assertDatabaseCount('order_status_histories', 1);
    }

    private function configurePaystack(): void
    {
        config([
            'services.paystack.secret_key' => 'sk_test_for_tests_only',
            'services.paystack.webhook_secret' => 'whsec_test_for_tests_only',
        ]);
    }

    private function initializeResponse(): callable
    {
        return function (HttpRequest $request) {
            return Http::response([
                'status' => true,
                'data' => [
                    'authorization_url' => 'https://checkout.paystack.com/test-authorization',
                    'access_code' => 'test-access-code',
                    'reference' => $request['reference'],
                ],
            ]);
        };
    }

    private function verificationResponse(HttpRequest $request, int $amount)
    {
        return Http::response([
            'status' => true,
            'data' => [
                'id' => 123456,
                'reference' => basename(parse_url($request->url(), PHP_URL_PATH) ?: ''),
                'status' => 'success',
                'amount' => $amount,
                'currency' => 'NGN',
            ],
        ]);
    }

    private function addProductToCart(Product $product, int $quantity = 1, ?int $variantId = null): void
    {
        $this->postJson(route('cart.items.store'), [
            'product_slug' => $product->slug,
            'variant_id' => $variantId,
            'quantity' => $quantity,
        ])->assertOk();

        $cart = Cart::query()->firstOrFail();
        $this->withCookie(config('session.cookie'), $cart->session_id);
    }

    /** @return array{idempotency_key: string, customer_name: string, customer_email: string, customer_phone: string, delivery_address: string} */
    private function checkoutData(): array
    {
        return [
            'idempotency_key' => (string) Str::uuid(),
            'customer_name' => 'Ada Okafor',
            'customer_email' => 'ada@example.test',
            'customer_phone' => '+2348000000000',
            'delivery_address' => '42 Flavor Street, Lagos',
        ];
    }
}
