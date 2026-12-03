<?php

namespace Tests\Feature\Customer;

use App\Models\Product;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WishlistTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_customer_can_save_and_remove_a_product_from_their_wishlist(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');
        $product = Product::factory()->create(['name' => 'Saved Pizza']);

        $this->actingAs($customer)
            ->post('/account/wishlist', ['product_id' => $product->id])
            ->assertRedirect();

        $this->get('/account/wishlist')
            ->assertOk()
            ->assertSee('Saved Pizza');

        $this->delete(route('account.wishlist.destroy', $product))
            ->assertRedirect();

        $this->assertDatabaseMissing('wishlist_items', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
        ]);
    }

    public function test_wishlist_is_private_to_each_customer(): void
    {
        $owner = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $owner->assignRole('customer');
        $otherCustomer->assignRole('customer');
        $product = Product::factory()->create(['name' => 'Private Wishlist Pizza']);

        $this->actingAs($owner)->post('/account/wishlist', ['product_id' => $product->id]);

        $this->actingAs($otherCustomer)
            ->get('/account/wishlist')
            ->assertOk()
            ->assertDontSee('Private Wishlist Pizza');

        $this->actingAs($otherCustomer)
            ->delete(route('account.wishlist.destroy', $product))
            ->assertRedirect();

        $this->assertDatabaseHas('wishlist_items', [
            'user_id' => $owner->id,
            'product_id' => $product->id,
        ]);
    }
}
