<?php

namespace Tests\Feature\Catalog;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_menu_route_redirects_to_the_product_catalog(): void
    {
        $this->get(route('menu'))
            ->assertRedirect(route('products.index'));
    }

    public function test_search_returns_only_published_products(): void
    {
        Product::factory()->create([
            'name' => 'Pepperoni Supreme',
            'status' => 'active',
            'is_active' => true,
        ]);
        Product::factory()->create([
            'name' => 'Draft Pepperoni',
            'status' => 'draft',
            'is_active' => false,
        ]);

        $this->get(route('products.index', ['q' => 'Pepperoni']))
            ->assertOk()
            ->assertSee('Pepperoni Supreme')
            ->assertDontSee('Draft Pepperoni');
    }

    public function test_category_and_variant_price_filters_apply_to_active_variants(): void
    {
        $category = Category::query()->create([
            'name' => 'Pizza',
            'slug' => 'pizza',
            'is_active' => true,
        ]);

        $matching = Product::factory()->create([
            'name' => 'Truffle Pizza',
            'status' => 'active',
            'is_active' => true,
            'category' => 'Pizza',
        ]);
        $matching->categories()->attach($category);
        $matching->variants()->create([
            'sku' => 'TRUF-MEDIUM',
            'title' => 'Medium',
            'attributes' => ['size' => 'Medium'],
            'price_minor' => 2500,
            'is_active' => true,
        ]);

        $tooExpensive = Product::factory()->create([
            'name' => 'Luxury Pizza',
            'status' => 'active',
            'is_active' => true,
            'category' => 'Pizza',
        ]);
        $tooExpensive->categories()->attach($category);
        $tooExpensive->variants()->create([
            'sku' => 'LUX-LARGE',
            'title' => 'Large',
            'attributes' => ['size' => 'Large'],
            'price_minor' => 9000,
            'is_active' => true,
        ]);

        $this->get(route('products.index', [
            'category' => 'pizza',
            'min_price_minor' => 2000,
            'max_price_minor' => 3000,
        ]))
            ->assertOk()
            ->assertSee('Truffle Pizza')
            ->assertDontSee('Luxury Pizza');
    }

    public function test_invalid_sort_and_page_size_are_rejected(): void
    {
        $this->get(route('products.index', ['sort' => 'random']))
            ->assertSessionHasErrors('sort');

        $this->get(route('products.index', ['per_page' => 49]))
            ->assertSessionHasErrors('per_page');
    }

    public function test_supported_sort_orders_are_deterministic_and_page_size_is_bounded(): void
    {
        $low = Product::factory()->create([
            'name' => 'Low Price',
            'status' => 'active',
            'is_active' => true,
            'average_rating' => 3,
        ]);
        $low->variants()->create([
            'sku' => 'LOW-VARIANT',
            'title' => 'Low',
            'attributes' => ['size' => 'Small'],
            'price_minor' => 1000,
            'is_active' => true,
        ]);

        $high = Product::factory()->create([
            'name' => 'High Price',
            'status' => 'active',
            'is_active' => true,
            'average_rating' => 5,
        ]);
        $high->variants()->create([
            'sku' => 'HIGH-VARIANT',
            'title' => 'High',
            'attributes' => ['size' => 'Large'],
            'price_minor' => 3000,
            'is_active' => true,
        ]);

        $this->get(route('products.index', ['sort' => 'price_asc']))
            ->assertOk()
            ->assertSeeInOrder(['Low Price', 'High Price']);

        $this->get(route('products.index', ['sort' => 'rating']))
            ->assertOk()
            ->assertSeeInOrder(['High Price', 'Low Price']);

        $this->get(route('products.index', ['per_page' => 1]))
            ->assertOk()
            ->assertSee('page=2')
            ->assertSee('catalog-search')
            ->assertSee('catalog-category')
            ->assertSee('catalog-sort');
    }
}
