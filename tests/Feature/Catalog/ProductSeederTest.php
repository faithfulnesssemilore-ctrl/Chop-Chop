<?php

namespace Tests\Feature\Catalog;

use App\Models\Product;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_products_and_images_are_seeded_without_duplicates(): void
    {
        $menuSlugs = [
            'suya', 'kilishi', 'asun', 'peppered-snail', 'gizdodo', 'nkwobi', 'isi-ewu',
            'loaded-fajita-wrap', 'bole-and-fish', 'akara-bread', 'abacha', 'masa',
            'puff-puff', 'nigerian-meat-pie', 'samosa-spring-roll', 'buns', 'chin-chin',
            'plantain-chips', 'smoky-party-jollof-rice', 'nigerian-fried-rice',
            'ofada-rice-ayamase', 'pepper-soup',
        ];

        $this->seed(ProductSeeder::class);
        $this->seed(ProductSeeder::class);

        $this->assertSame(22, Product::query()->whereIn('slug', $menuSlugs)->where('is_active', true)->count());
        $this->assertDatabaseCount('products', 30);
        $this->assertDatabaseHas('products', [
            'slug' => 'asun',
            'image_path' => 'assets/images/menu/asun.jpg',
            'price_cents' => 450000,
        ]);
    }
}
