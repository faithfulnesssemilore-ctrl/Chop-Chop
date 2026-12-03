<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            ->assertSee('Our Delicious')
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
            ->assertSee('$25.98');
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

    public function test_checkout_decrements_stock_and_creates_pending_order_and_payment(): void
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

        $response = $this->post(route('checkout.store'), $this->checkoutData());

        $response->assertRedirect();
        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee('Payment processing is not configured.')
            ->assertSee($product->name);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 1]);
        $this->assertDatabaseHas('orders', ['total_cents' => 2598, 'status' => 'payment_pending']);
        $this->assertDatabaseHas('payments', ['amount_cents' => 2598, 'status' => 'pending']);
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseCount('cart_items', 0);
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
        $checkoutData = $this->checkoutData();

        $firstResponse = $this->post(route('checkout.store'), $checkoutData);
        $secondResponse = $this->post(route('checkout.store'), $checkoutData);

        $secondResponse->assertRedirect($firstResponse->headers->get('Location'));
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 2]);
    }

    public function test_checkout_keeps_cart_and_stock_when_inventory_is_no_longer_sufficient(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 3]);
        $this->postJson(route('cart.items.store'), [
            'product_slug' => $product->slug,
            'quantity' => 2,
        ])->assertOk();
        $this->withCookie(config('session.cookie'), Cart::query()->firstOrFail()->session_id);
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
            ->assertSee('Still Not Sure?')
            ->assertSee(route('cart.items.store'));
    }

    public function test_inactive_product_detail_page_returns_not_found(): void
    {
        $product = Product::factory()->create(['is_active' => false]);

        $this->get(route('products.show', $product))->assertNotFound();
    }

    public function test_product_variant_uses_server_resolved_price_and_label(): void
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
            'variant_label' => '14-inch Large • Stuffed Cheese Crust',
            'unit_price_cents' => 3049,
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

        $this->postJson(route('cart.items.store'), [
            'product_slug' => $product->slug,
            'variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertOk();
        $this->withCookie(config('session.cookie'), Cart::query()->firstOrFail()->session_id);
        $variant->update(['price_minor' => 3199]);

        $this->get(route('cart.show'))
            ->assertOk()
            ->assertSee('$31.99');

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

        $this->postJson(route('cart.items.store'), [
            'product_slug' => $product->slug,
            'variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertOk();
        $this->withCookie(config('session.cookie'), Cart::query()->firstOrFail()->session_id);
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
}
