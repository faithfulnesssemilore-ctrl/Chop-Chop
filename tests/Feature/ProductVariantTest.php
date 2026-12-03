<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductVariantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_published_product_page_exposes_active_variants_and_images(): void
    {
        $product = Product::factory()->create([
            'status' => 'active',
            'is_active' => true,
            'name' => 'Variant Pizza',
        ]);
        $variant = $product->variants()->create([
            'sku' => 'PIZ-MED-CLASSIC',
            'title' => 'Medium / Classic',
            'attributes' => ['size' => 'Medium', 'slices' => 8, 'crust' => 'Classic'],
            'price_minor' => 229900,
            'is_active' => true,
            'is_default' => true,
        ]);

        $this->get(route('products.show', ['slug' => $product->slug]))
            ->assertOk()
            ->assertSee('Variant Pizza')
            ->assertSee('Medium / Classic')
            ->assertSee((string) $variant->id, false);
    }

    public function test_product_detail_uses_the_default_variants_authoritative_price(): void
    {
        $product = Product::factory()->create([
            'price_cents' => 1499,
            'status' => 'active',
            'is_active' => true,
        ]);
        $product->variants()->create([
            'sku' => 'DETAIL-DEFAULT-PRICE',
            'title' => 'Large / Classic',
            'attributes' => ['size' => 'Large', 'crust' => 'Classic'],
            'price_minor' => 2599,
            'is_active' => true,
            'is_default' => true,
        ]);

        $this->get(route('products.show', ['slug' => $product->slug]))
            ->assertOk()
            ->assertSee('id="pdp-price">$25.99', false)
            ->assertSee('>$25.99</small>', false)
            ->assertSee('class="pdp-option variant-option active"', false);
    }

    public function test_archived_product_is_not_publicly_reachable(): void
    {
        $product = Product::factory()->create([
            'status' => 'archived',
            'is_active' => false,
        ]);

        $this->get(route('products.show', ['slug' => $product->slug]))
            ->assertNotFound();
    }

    public function test_admin_can_create_a_variant_with_authoritative_minor_unit_price(): void
    {
        $admin = $this->createConfirmedMfaAdmin();
        $product = Product::factory()->create(['status' => 'active', 'is_active' => true]);

        $this->actingAs($admin)
            ->post(route('admin.products.variants.store', $product), [
                'sku' => 'PIZ-LARGE-STUFFED',
                'title' => 'Large / Stuffed',
                'attributes' => ['size' => 'Large', 'slices' => 10, 'crust' => 'Stuffed'],
                'price_minor' => 304900,
                'compare_at_price_minor' => 315000,
                'is_active' => '1',
                'is_default' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('product_variants', [
            'product_id' => $product->id,
            'sku' => 'PIZ-LARGE-STUFFED',
            'price_minor' => 304900,
            'is_default' => 1,
        ]);
    }

    public function test_duplicate_variant_configuration_is_rejected(): void
    {
        $admin = $this->createConfirmedMfaAdmin();
        $product = Product::factory()->create(['status' => 'active', 'is_active' => true]);
        $product->variants()->create([
            'sku' => 'PIZ-MED-CLASSIC',
            'title' => 'Medium / Classic',
            'attributes' => ['size' => 'Medium', 'slices' => 8, 'crust' => 'Classic'],
            'price_minor' => 229900,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.products.variants.store', $product), [
                'sku' => 'PIZ-MED-CLASSIC-2',
                'title' => 'Duplicate Medium',
                'attributes' => ['crust' => 'Classic', 'size' => 'Medium', 'slices' => 8],
                'price_minor' => 229900,
            ])
            ->assertSessionHasErrors('attributes');
    }

    public function test_variant_media_must_belong_to_the_same_product(): void
    {
        Storage::fake('public');
        $admin = $this->createConfirmedMfaAdmin();
        $product = Product::factory()->create(['status' => 'active', 'is_active' => true]);
        $otherProduct = Product::factory()->create();
        $otherVariant = $otherProduct->variants()->create([
            'sku' => 'OTHER-LARGE',
            'title' => 'Other Large',
            'attributes' => ['size' => 'Large'],
            'price_minor' => 300000,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.products.images.store', $product), [
                'media_type' => 'image',
                'file' => UploadedFile::fake()->image('pizza.webp'),
                'variant_id' => $otherVariant->id,
                'alt_text' => 'Pizza',
            ])
            ->assertSessionHasErrors('variant_id');
    }

    private function createConfirmedMfaAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['two_factor_confirmed_at' => now()])->save();
        $admin->assignRole('admin');

        return $admin;
    }
}
