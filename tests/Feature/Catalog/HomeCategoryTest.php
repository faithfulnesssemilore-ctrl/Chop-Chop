<?php

namespace Tests\Feature\Catalog;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_filters_reflect_active_product_categories(): void
    {
        Product::factory()->create([
            'name' => 'Suya Skewers',
            'category' => 'Street Food',
            'status' => 'active',
            'is_active' => true,
        ]);
        Product::factory()->create([
            'name' => 'Morning Akara',
            'category' => 'Breakfast',
            'status' => 'active',
            'is_active' => true,
        ]);
        Product::factory()->create([
            'name' => 'Hidden Dish',
            'category' => 'Hidden Category',
            'status' => 'draft',
            'is_active' => false,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Street Food')
            ->assertSee('Breakfast')
            ->assertSee('data-filter="street-food"', false)
            ->assertSee('data-f="breakfast"', false)
            ->assertDontSee('Hidden Category')
            ->assertDontSee('data-f="hidden-category"', false);
    }

    public function test_homepage_uses_a_fallback_when_a_product_image_is_missing(): void
    {
        Product::factory()->create([
            'image_path' => 'assets/images/menu/egusi.jpg',
            'status' => 'active',
            'is_active' => true,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('src="'.asset('assets/images/menu/1.jpg').'"', false)
            ->assertDontSee('src="'.asset('assets/images/menu/egusi.jpg').'"', false);
    }

    public function test_homepage_shows_a_clearly_labeled_feedback_template(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('A space for')
            ->assertSee('Sample layout only.')
            ->assertSee('Sample template')
            ->assertSee('[Customer name]')
            ->assertSee('Share your feedback')
            ->assertSee('contact-section', false);
    }
}
