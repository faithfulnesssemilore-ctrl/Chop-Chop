<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $products = [
            ['classic-smash-burger', 'Classic Smash Burger', 'Burgers', 'Double smashed patty, cheddar cheese, caramelized onions, house pickles and special sauce.', 'assets/images/menu/1.jpg', 1499],
            ['margherita-royale', 'Margherita Royale', 'Pizza', 'San Marzano tomatoes, buffalo mozzarella, basil and truffle oil on sourdough.', 'assets/images/menu/2.jpg', 1999],
            ['nashville-hot-chicken', 'Nashville Hot Chicken', 'Chicken', 'Crispy fried chicken in Nashville spice with honey drizzle and house pickles.', 'assets/images/menu/3.jpg', 1299],
            ['loaded-fajita-wrap', 'Loaded Fajita Wrap', 'Wraps', 'Grilled chicken, peppers, sour cream and guacamole in a warm tortilla.', 'assets/images/menu/4.jpg', 1099],
            ['nutella-lava-cake', 'Nutella Lava Cake', 'Desserts', 'Warm molten chocolate cake with Nutella center, vanilla ice cream and caramel.', 'assets/images/menu/5.jpg', 899],
            ['truffle-mushroom-pasta', 'Truffle Mushroom Pasta', 'Pasta', 'Tagliatelle with wild mushrooms, black truffle, parmesan, thyme and garlic butter.', 'assets/images/menu/6.jpg', 1699],
        ];

        foreach ($products as [$slug, $name, $category, $description, $imagePath, $priceCents]) {
            Product::query()->firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'category' => $category,
                    'description' => $description,
                    'image_path' => $imagePath,
                    'price_cents' => $priceCents,
                    'stock_quantity' => 25,
                    'is_active' => true,
                ],
            );
        }
    }
}
