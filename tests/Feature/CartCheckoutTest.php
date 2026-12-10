<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class CartCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_guest_can_add_product_to_database_cart(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 3]);

        $response = $this->postJson(route('cart.items.store'), [
            'product_slug' => $product->slug,
            'quantity' => 2,
        ]);

        $response->assertOk()->assertJsonPath('count', 2);
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => Cart::query()->firstOrFail()->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);
    }

    public function test_account_pages_show_the_authenticated_users_cart_quantity(): void
    {
        $customer = User::factory()->create(['email_verified_at' => now()]);
        $customer->assignRole('customer');
        $product = Product::factory()->create(['stock_quantity' => 5]);

        $this->actingAs($customer)
            ->postJson(route('cart.items.store'), [
                'product_slug' => $product->slug,
                'quantity' => 2,
            ])
            ->assertOk()
            ->assertJsonPath('count', 2);

        $this->get(route('account.addresses.index'))
            ->assertOk()
            ->assertSee('>2<', false);

        $this->get(route('account.orders.index'))
            ->assertOk()
            ->assertSee('>2<', false);
    }

    public function test_homepage_renders_active_products_from_the_database(): void
    {
        Product::factory()->create(['name' => 'Database Special']);
        Product::factory()->create(['name' => 'Hidden Special', 'is_active' => false]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Database Special')
            ->assertDontSee('Hidden Special');
    }

    public function test_homepage_search_filters_products_by_name_category_and_description(): void
    {
        Product::factory()->create(['name' => 'Spicy Garden Burger']);
        Product::factory()->create(['name' => 'Mango Smoothie']);

        $this->get(route('home', ['search' => 'burger']))
            ->assertOk()
            ->assertSee('Spicy Garden Burger')
            ->assertDontSee('Mango Smoothie');
    }

    public function test_homepage_exposes_search_menu_and_active_products(): void
    {
        Product::factory()->create(['name' => 'Marketplace Special', 'category' => 'Meals']);
        Product::factory()->create(['name' => 'Hidden Marketplace Item', 'is_active' => false]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('navSearchBtn', false)
            ->assertSee('Pick your next plate.')
            ->assertSee('Marketplace Special')
            ->assertDontSee('Hidden Marketplace Item')
            ->assertSee(route('cart.show'));
    }

    public function test_cart_page_renders_items_and_total(): void
    {
        $product = Product::factory()->create(['price_cents' => 1299, 'stock_quantity' => 3]);
        $this->postJson(route('cart.items.store'), [
            'product_slug' => $product->slug,
            'quantity' => 2,
        ])->assertOk();
        $this->withCookie(config('session.cookie'), Cart::query()->firstOrFail()->session_id);

        $this->get(route('cart.show'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('₦25.98');
    }

    public function test_add_to_cart_rejects_quantity_above_current_stock(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 1]);

        $this->postJson(route('cart.items.store'), [
            'product_slug' => $product->slug,
            'quantity' => 2,
        ])->assertUnprocessable()->assertJsonValidationErrors('quantity');

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_checkout_applies_fixed_promotion_to_server_total_and_payment(): void
    {
        $promotion = Promotion::query()->create([
            'code' => 'SAVE500',
            'name' => 'Save 500',
            'type' => 'fixed',
            'value' => 500,
            'minimum_order_cents' => 1000,
            'is_active' => true,
        ]);
        $product = Product::factory()->create(['price_cents' => 1299, 'stock_quantity' => 3]);
        $this->postJson(route('cart.items.store'), [
            'product_slug' => $product->slug,
            'quantity' => 1,
        ])->assertOk();
        $this->withCookie(config('session.cookie'), Cart::query()->firstOrFail()->session_id);
        $this->enablePaystack();

        $this->post(route('checkout.store'), $this->checkoutData() + [
            'promotion_code' => 'SAVE500',
        ])->assertRedirect('https://checkout.paystack.com/test-authorization');

        $this->assertDatabaseHas('orders', [
            'promotion_id' => $promotion->id,
            'promotion_code' => 'SAVE500',
            'subtotal_cents' => 1299,
            'discount_cents' => 500,
            'total_cents' => 799,
        ]);
        $this->assertDatabaseHas('payments', ['amount_cents' => 799]);
        $this->assertDatabaseHas('promotion_redemptions', [
            'promotion_id' => $promotion->id,
            'discount_cents' => 500,
        ]);
        $this->assertSame(1, $promotion->fresh()->used_count);
    }

    public function test_guest_can_apply_and_remove_a_promotion_from_the_cart(): void
    {
        Promotion::query()->create([
            'code' => 'CARTSAVE',
            'name' => 'Cart discount',
            'type' => 'fixed',
            'value' => 500,
            'minimum_order_cents' => 0,
            'is_active' => true,
        ]);
        $product = Product::factory()->create(['price_cents' => 2500, 'stock_quantity' => 3]);

        $this->postJson(route('cart.items.store'), [
            'product_slug' => $product->slug,
            'quantity' => 1,
        ])->assertOk();
        $this->withCookie(config('session.cookie'), Cart::query()->firstOrFail()->session_id);

        $this->post(route('cart.promotion.apply'), ['promotion_code' => 'CARTSAVE'])
            ->assertRedirect(route('cart.show'));

        $this->get(route('cart.show'))
            ->assertOk()
            ->assertSee('CARTSAVE')
            ->assertSee('₦20.00');

        $this->delete(route('cart.promotion.remove'))
            ->assertRedirect(route('cart.show'));

        $this->get(route('cart.show'))
            ->assertOk()
            ->assertDontSee('CARTSAVE');
    }

    public function test_percentage_promotion_applies_maximum_discount_cap(): void
    {
        Promotion::query()->create([
            'code' => 'SALE20',
            'name' => 'Twenty percent',
            'type' => 'percentage',
            'value' => 20,
            'maximum_discount_cents' => 200,
            'is_active' => true,
        ]);
        $product = Product::factory()->create(['price_cents' => 1299, 'stock_quantity' => 3]);
        $this->postJson(route('cart.items.store'), [
            'product_slug' => $product->slug,
            'quantity' => 1,
        ])->assertOk();
        $this->withCookie(config('session.cookie'), Cart::query()->firstOrFail()->session_id);
        $this->enablePaystack();

        $this->post(route('checkout.store'), $this->checkoutData() + [
            'promotion_code' => 'SALE20',
        ])->assertRedirect('https://checkout.paystack.com/test-authorization');

        $this->assertDatabaseHas('orders', [
            'subtotal_cents' => 1299,
            'discount_cents' => 200,
            'total_cents' => 1099,
        ]);
    }

    public function test_checkout_rejects_invalid_promotion_without_changing_cart_or_stock(): void
    {
        $product = Product::factory()->create(['price_cents' => 1299, 'stock_quantity' => 3]);
        $this->postJson(route('cart.items.store'), [
            'product_slug' => $product->slug,
            'quantity' => 1,
        ])->assertOk();
        $this->withCookie(config('session.cookie'), Cart::query()->firstOrFail()->session_id);
        $this->enablePaystack();

        $this->post(route('checkout.store'), $this->checkoutData() + [
            'promotion_code' => 'NOTREAL',
        ])->assertSessionHasErrors('promotion_code');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('cart_items', 1);
        $this->assertSame(3, $product->fresh()->stock_quantity);
    }

    public function test_checkout_keeps_on_hand_stock_unchanged_before_payment_confirmation(): void
    {
        $product = Product::factory()->create([
            'price_cents' => 1299,
            'stock_quantity' => 3,
        ]);
        $this->postJson(route('cart.items.store'), [
            'product_slug' => $product->slug,
            'quantity' => 2,
        ])->assertOk();
        $this->withCookie(config('session.cookie'), Cart::query()->firstOrFail()->session_id);
        $this->enablePaystack();

        $response = $this->post(route('checkout.store'), $this->checkoutData());

        $response->assertRedirect('https://checkout.paystack.com/test-authorization');
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 3]);
        $this->assertDatabaseHas('orders', ['total_cents' => 2598, 'status' => 'payment_pending']);
        $this->assertDatabaseHas('payments', ['amount_cents' => 2598, 'status' => 'pending']);
        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'stock_deducted' => false,
        ]);
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_pending_legacy_order_holds_checkout_capacity_without_decrementing_stock(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 3]);
        $this->postJson(route('cart.items.store'), [
            'product_slug' => $product->slug,
            'quantity' => 2,
        ])->assertOk();
        $this->withCookie(config('session.cookie'), Cart::query()->firstOrFail()->session_id);
        $this->enablePaystack();

        $this->post(route('checkout.store'), $this->checkoutData())->assertRedirect();

        $this->postJson(route('cart.items.store'), [
            'product_slug' => $product->slug,
            'quantity' => 2,
        ])->assertOk();

        $this->from(route('cart.show'))
            ->post(route('checkout.store'), $this->checkoutData())
            ->assertRedirect(route('cart.show'))
            ->assertSessionHasErrors('cart');

        $this->assertSame(3, $product->fresh()->stock_quantity);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_guest_can_reopen_order_reference_without_exposing_contact_details(): void
    {
        $order = Order::query()->create([
            'uuid' => (string) Str::uuid(),
            'idempotency_key' => (string) Str::uuid(),
            'cart_session_id' => (string) Str::uuid(),
            'customer_name' => 'Private Guest Name',
            'customer_email' => 'private@example.test',
            'customer_phone' => '+2348000000000',
            'delivery_address' => 'Private Delivery Address',
            'status' => 'payment_pending',
            'total_cents' => 1299,
        ]);
        $order->payment()->create([
            'idempotency_key' => (string) Str::uuid(),
            'amount_cents' => 1299,
            'status' => 'pending',
        ]);

        $this->get(route('orders.show', ['order' => $order->uuid]))
            ->assertOk()
            ->assertSee('Order received')
            ->assertDontSee('Private Guest Name')
            ->assertDontSee('private@example.test')
            ->assertDontSee('Private Delivery Address');
    }

    public function test_checkout_uses_saved_address_and_preserves_cart_instructions(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');
        $address = $customer->addresses()->create([
            'recipient_name' => 'Ada Okafor',
            'phone' => '+2348111111111',
            'address_line_1' => '42 Verified Street',
            'address_line_2' => 'Suite 5',
            'city' => 'Lagos',
            'state' => 'Lagos',
            'postal_code' => '100001',
            'delivery_instructions' => 'Call at the gate',
            'is_default' => true,
        ]);
        $product = Product::factory()->create(['stock_quantity' => 3]);

        $this->actingAs($customer)
            ->postJson(route('cart.items.store'), [
                'product_slug' => $product->slug,
                'quantity' => 1,
                'special_instructions' => '  Pack separately  ',
            ])
            ->assertOk();

        $this->enablePaystack();
        $this->post(route('checkout.store'), $this->checkoutData() + [
            'address_id' => $address->id,
            'customer_name' => 'Forged Recipient',
            'customer_phone' => '+10000000000',
            'delivery_address' => 'Attacker-supplied address',
        ])->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'customer_name' => 'Ada Okafor',
            'customer_phone' => '+2348111111111',
            'delivery_address' => '42 Verified Street, Suite 5, Lagos, Lagos, 100001, Call at the gate',
        ]);
        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'special_instructions' => 'Pack separately',
        ]);
    }

    public function test_customer_cannot_checkout_with_another_customers_saved_address(): void
    {
        $owner = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $product = Product::factory()->create(['stock_quantity' => 3]);
        $address = $otherCustomer->addresses()->create([
            'recipient_name' => 'Private Recipient',
            'phone' => '+2348222222222',
            'address_line_1' => 'Private Street',
            'city' => 'Lagos',
            'state' => 'Lagos',
            'is_default' => true,
        ]);

        $this->actingAs($owner)
            ->postJson(route('cart.items.store'), [
                'product_slug' => $product->slug,
                'quantity' => 1,
            ])
            ->assertOk();

        $this->enablePaystack();
        $this->post(route('checkout.store'), $this->checkoutData() + [
            'address_id' => $address->id,
        ])->assertNotFound();

        $this->assertSame(3, $product->fresh()->stock_quantity);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_repeated_checkout_with_same_idempotency_key_returns_one_order(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 3]);
        $this->postJson(route('cart.items.store'), [
            'product_slug' => $product->slug,
            'quantity' => 1,
        ])->assertOk();
        $this->withCookie(config('session.cookie'), Cart::query()->firstOrFail()->session_id);
        $this->enablePaystack();
        $checkoutData = $this->checkoutData();

        $firstResponse = $this->post(route('checkout.store'), $checkoutData);
        $secondResponse = $this->post(route('checkout.store'), $checkoutData);

        $secondResponse->assertRedirect($firstResponse->headers->get('Location'));
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 3]);
    }

    public function test_checkout_keeps_cart_and_stock_when_inventory_is_no_longer_sufficient(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 3]);
        $this->postJson(route('cart.items.store'), [
            'product_slug' => $product->slug,
            'quantity' => 2,
        ])->assertOk();
        $this->withCookie(config('session.cookie'), Cart::query()->firstOrFail()->session_id);
        $this->enablePaystack();
        $product->update(['stock_quantity' => 1]);

        $this->from(route('cart.show'))
            ->post(route('checkout.store'), $this->checkoutData())
            ->assertRedirect(route('cart.show'))
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 1]);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('cart_items', 1);
    }

    public function test_active_product_renders_product_detail_page(): void
    {
        $product = Product::factory()->create([
            'name' => 'Truffle Pepperoni Pizza',
            'category' => 'Pizza',
            'is_active' => true,
        ]);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Truffle Pepperoni Pizza')
            ->assertSee('ABOUT THIS DISH')
            ->assertSee('Add to Order')
            ->assertSee(route('cart.items.store'));
    }

    public function test_inactive_product_detail_page_returns_not_found(): void
    {
        $product = Product::factory()->create(['is_active' => false]);

        $this->get(route('products.show', $product))->assertNotFound();
    }

    public function test_unconfigured_size_and_crust_inputs_do_not_change_product_price(): void
    {
        $product = Product::factory()->create(['price_cents' => 2299, 'stock_quantity' => 3]);

        $this->postJson(route('cart.items.store'), [
            'product_slug' => $product->slug,
            'quantity' => 1,
            'size' => 'large',
            'crust' => 'stuffed-cheese',
        ])
            ->assertOk()
            ->assertJsonPath('count', 1);

        $this->assertDatabaseHas('cart_items', [
            'product_id' => $product->id,
            'variant_id' => null,
            'variant_label' => null,
            'unit_price_cents' => 2299,
            'quantity' => 1,
        ]);
    }

    public function test_checkout_reloads_authoritative_variant_price(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 3]);
        $variant = $product->variants()->create([
            'sku' => 'PRICE-RELOAD-001',
            'title' => 'Medium / Classic',
            'attributes' => ['size' => 'Medium', 'crust' => 'Classic'],
            'price_minor' => 2299,
            'is_active' => true,
            'is_default' => true,
        ]);
        $variant->inventory()->update(['quantity_on_hand' => 3]);

        $this->postJson(route('cart.items.store'), [
            'product_slug' => $product->slug,
            'variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertOk();
        $this->withCookie(config('session.cookie'), Cart::query()->firstOrFail()->session_id);
        $variant->update(['price_minor' => 3199]);

        $this->get(route('cart.show'))
            ->assertOk()
            ->assertSee('₦31.99');

        $this->enablePaystack();
        $this->post(route('checkout.store'), $this->checkoutData())->assertRedirect();

        $this->assertDatabaseHas('orders', ['total_cents' => 3199]);
        $this->assertDatabaseHas('order_items', [
            'variant_id' => $variant->id,
            'unit_price_cents' => 3199,
            'line_total_cents' => 3199,
        ]);
    }

    public function test_checkout_rejects_variant_disabled_after_adding_to_cart(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 3]);
        $variant = $product->variants()->create([
            'sku' => 'DISABLED-CHECKOUT-001',
            'title' => 'Medium / Classic',
            'attributes' => ['size' => 'Medium', 'crust' => 'Classic'],
            'price_minor' => 2299,
            'is_active' => true,
            'is_default' => true,
        ]);
        $variant->inventory()->update(['quantity_on_hand' => 3]);

        $this->postJson(route('cart.items.store'), [
            'product_slug' => $product->slug,
            'variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertOk();
        $this->withCookie(config('session.cookie'), Cart::query()->firstOrFail()->session_id);
        $this->enablePaystack();
        $variant->update(['is_active' => false]);

        $this->from(route('cart.show'))
            ->post(route('checkout.store'), $this->checkoutData())
            ->assertRedirect(route('cart.show'))
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('cart_items', 1);
    }

    /** @return array{idempotency_key: string, customer_name: string, customer_email: string, customer_phone: string, delivery_address: string} */
    private function checkoutData(): array
    {
        return [
            'idempotency_key' => (string) Str::uuid(),
            'customer_name' => 'Ada Okafor',
            'customer_email' => 'ada@example.com',
            'customer_phone' => '+2348000000000',
            'delivery_address' => '42 Flavor Street, New York',
        ];
    }

    private function enablePaystack(): void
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
    }
}
