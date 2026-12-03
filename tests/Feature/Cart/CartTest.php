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

    private function createVariant(Product $product, string $sku, string $size, int $price): ProductVariant
    {
        return $product->variants()->create([
            'sku' => $sku,
            'title' => $size,
            'attributes' => ['size' => $size],
            'price_minor' => $price,
            'is_active' => true,
        ]);
    }
}
