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
            ['classic-smash-burger', 'Suya Smash Burger', 'Burgers', 'Beef patty with suya spice, lettuce, tomato, onions and mild pepper mayo on a soft bun.', 'assets/images/menu/1.jpg', 649000],
            ['margherita-royale', 'Naija Garden Pizza', 'Pizza', 'Mozzarella, tomato, sweet peppers and red onion with a light yaji finish on a crisp base.', 'assets/images/menu/2.jpg', 520000],
            ['nashville-hot-chicken', 'Pepper Grilled Chicken', 'Chicken', 'Grilled chicken with a Nigerian pepper marinade, served with a bright, savoury finish.', 'assets/images/menu/3.jpg', 420000],
            ['loaded-fajita-wrap', 'Chicken Shawarma Wrap', 'Shawarma', 'Chicken, cabbage, tomato and pepper sauce wrapped in soft flatbread.', 'assets/images/menu/4.jpg', 380000],
            ['nutella-lava-cake', 'Chin Chin Chocolate Sundae', 'Desserts', 'Warm chocolate cake with crunchy chin chin pieces and vanilla ice cream.', 'assets/images/menu/5.jpg', 250000],
            ['truffle-mushroom-pasta', 'Jollof Spaghetti', 'Rice & Pasta', 'Spaghetti tossed in a tomato and pepper sauce with sweet peppers and herbs.', 'assets/images/menu/6.jpg', 480000],
            ['pounded-yam-egusi', 'Pounded Yam and Egusi Soup', 'Soups', 'Pounded yam served with melon seed soup, assorted meat and vegetables.', 'assets/images/menu/egusi.jpg', 350000],
            ['suya', 'Suya', 'Street Food', 'Spicy grilled beef skewers coated with traditional yaji spice.', 'assets/images/menu/suya.jpg', 280000],
            ['moi-moi', 'Moi Moi', 'Snacks', 'Steamed bean pudding with egg, fish or pepper garnish.', 'assets/images/menu/moi-moi.jpg', 120000],
            ['puff-puff', 'Puff-Puff', 'Desserts', 'Deep-fried sweet dough balls, soft and fluffy.', 'assets/images/menu/puff-puff.jpg', 100000],
            ['akara', 'Akara', 'Breakfast', 'Golden deep-fried bean cakes served with pap or bread.', 'assets/images/menu/akara.jpg', 150000],
        ];

        foreach ($products as [$slug, $name, $category, $description, $imagePath, $priceCents]) {
            Product::query()->updateOrCreate(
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
