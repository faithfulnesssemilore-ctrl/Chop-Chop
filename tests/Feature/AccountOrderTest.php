<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class AccountOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_authenticated_checkout_assigns_order_to_the_customer(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');
        $product = Product::factory()->create(['stock_quantity' => 3, 'price_cents' => 1299]);

        $sessionId = (string) Str::uuid();
        $cart = Cart::query()->create([
            'session_id' => $sessionId,
            'user_id' => $customer->id,
        ]);
        CartItem::query()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);
        $this->withCookie(config('session.cookie'), $sessionId);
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

        $this->actingAs($customer)
            ->post(route('checkout.store'), [
                'idempotency_key' => (string) Str::uuid(),
                'customer_name' => $customer->name,
                'customer_email' => $customer->email,
                'customer_phone' => '+2348000000000',
                'delivery_address' => '42 Flavor Street',
            ])
            ->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertTrue($order->user()->whereKey($customer->id)->exists());
        $this->assertSame($customer->id, $order->user_id);
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('customer');
        $otherCustomer = User::factory()->create();
        $otherCustomer->assignRole('customer');

        $order = Order::query()->create([
            'uuid' => (string) Str::uuid(),
            'idempotency_key' => (string) Str::uuid(),
            'cart_session_id' => 'other-session',
            'customer_name' => $owner->name,
            'customer_email' => $owner->email,
            'customer_phone' => '+2348000000000',
            'delivery_address' => '42 Flavor Street',
            'status' => 'payment_pending',
            'total_cents' => 1299,
            'user_id' => $owner->id,
        ]);

        $this->actingAs($otherCustomer)
            ->get(route('orders.show', $order))
            ->assertNotFound();
    }

    public function test_customer_order_history_lists_only_owned_orders(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');
        $otherCustomer = User::factory()->create();
        $otherCustomer->assignRole('customer');

        Order::query()->create([
            'uuid' => (string) Str::uuid(),
            'idempotency_key' => (string) Str::uuid(),
            'cart_session_id' => 'owned-session',
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => '+2348000000000',
            'delivery_address' => '42 Owned Street',
            'status' => 'paid',
            'total_cents' => 2500,
            'user_id' => $customer->id,
        ]);

        Order::query()->create([
            'uuid' => (string) Str::uuid(),
            'idempotency_key' => (string) Str::uuid(),
            'cart_session_id' => 'other-session',
            'customer_name' => $otherCustomer->name,
            'customer_email' => $otherCustomer->email,
            'customer_phone' => '+2348000000001',
            'delivery_address' => '42 Other Street',
            'status' => 'paid',
            'total_cents' => 9999,
            'user_id' => $otherCustomer->id,
        ]);

        $this->actingAs($customer)
            ->get(route('account.orders.index'))
            ->assertOk()
            ->assertSee('#'.$customer->orders()->firstOrFail()->id)
            ->assertSee('₦25.00')
            ->assertDontSee('#'.$otherCustomer->orders()->firstOrFail()->id);
    }
}
