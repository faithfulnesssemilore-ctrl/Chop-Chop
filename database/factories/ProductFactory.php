<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slug' => fake()->unique()->slug(),
            'name' => fake()->words(3, true),
            'category' => fake()->word(),
            'description' => fake()->sentence(),
            'image_path' => null,
            'price_cents' => fake()->numberBetween(100, 10000),
            'stock_quantity' => 5,
            'is_active' => true,
        ];
    }
}
