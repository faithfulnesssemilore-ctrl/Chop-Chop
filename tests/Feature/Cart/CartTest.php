<?php

namespace Tests\Feature\Cart;

use App\Models\Cart;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_cart_stores_multiple_variants_for_the_same_product(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 5]);
        $firstVariant = $this->createVariant($product, 'CART-MEDIUM', 'Medium', 1200);
        $secondVariant = $this->createVariant($product, 'CART-LARGE', 'Large', 1800);

        foreach ([$firstVariant, $secondVariant] as $variant) {
            $this->postJson(route('cart.items.store'), [
                'product_slug' => $product->slug,
                'variant_id' => $variant->id,
                'quantity' => 1,
                'special_instructions' => 'Pack separately',
            ])->assertOk();
        }

        $this->assertDatabaseCount('cart_items', 2);
        $this->assertDatabaseHas('cart_items', [
            'variant_id' => $firstVariant->id,
            'special_instructions' => 'Pack separately',
        ]);
        $this->assertDatabaseHas('cart_items', [
            'variant_id' => $secondVariant->id,
            'special_instructions' => 'Pack separately',
        ]);
    }

    public function test_customer_cannot_update_another_customers_cart_item(): void
    {
        $owner = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $product = Product::factory()->create();
        $cart = Cart::query()->create([
            'session_id' => 'owner-session',
            'user_id' => $owner->id,
        ]);
        $item = $cart->items()->create([
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $this->actingAs($otherCustomer)
            ->patch(route('cart.items.update', $product), ['quantity' => 2])
            ->assertNotFound();

        $this->assertSame(1, $item->fresh()->quantity);
    }

    public function test_guest_cart_is_preserved_when_the_guest_registers(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 5]);

        $this->postJson(route('cart.items.store'), [
            'product_slug' => $product->slug,
            'quantity' => 2,
        ])->assertOk();

        $this->withCookie(config('session.cookie'), Cart::query()->firstOrFail()->session_id);

        $this->post(route('register'), [
            'name' => 'New Cart Customer',
            'email' => 'cart-customer@example.test',
            'password' => 'strong-password-123',
            'password_confirmation' => 'strong-password-123',
        ])->assertRedirect();

        $customer = User::query()->where('email', 'cart-customer@example.test')->firstOrFail();
        $this->assertDatabaseHas('carts', ['user_id' => $customer->id]);

        $this->get(route('cart.show'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('2');
    }

    public function test_guest_cart_is_merged_when_an_existing_customer_logs_in(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 5]);
        $customer = User::factory()->create([
            'email' => 'returning-customer@example.test',
            'password' => 'strong-password-123',
        ]);
        $customer->assignRole('customer');
        $customerCart = Cart::query()->create([
            'session_id' => 'returning-customer-session',
            'user_id' => $customer->id,
        ]);
        $customerCart->items()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'special_instructions' => 'No pepper',
        ]);

        $this->postJson(route('cart.items.store'), [
            'product_slug' => $product->slug,
            'quantity' => 2,
            'special_instructions' => 'Pack separately',
        ])->assertOk();
        $guestCart = Cart::query()->whereNull('user_id')->firstOrFail();

        $this->withCookie(config('session.cookie'), $guestCart->session_id)
            ->post(route('login'), [
                'email' => 'returning-customer@example.test',
                'password' => 'strong-password-123',
            ])
            ->assertRedirect();

        $this->get(route('home'))->assertSee('Shopping cart, 3 items');

        $this->get(route('cart.show'))
            ->assertOk()
            ->assertSee('No pepper')
            ->assertSee('Pack separately');

        $this->assertDatabaseCount('cart_items', 1);
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $customerCart->id,
            'product_id' => $product->id,
            'quantity' => 3,
            'special_instructions' => "No pepper\nPack separately",
        ]);
        $this->assertDatabaseMissing('carts', ['id' => $guestCart->id]);
    }

    private function createVariant(Product $product, string $sku, string $size, int $price): ProductVariant
    {
        $variant = $product->variants()->create([
            'sku' => $sku,
            'title' => $size,
            'attributes' => ['size' => $size],
            'price_minor' => $price,
            'is_active' => true,
        ]);
        $variant->inventory()->update(['quantity_on_hand' => 5]);

        return $variant;
    }
}
