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
            ['loaded-fajita-wrap', 'Nigerian-Style Shawarma', 'Street Food', 'Spiced chicken, cabbage, carrots, garlic mayonnaise and chili sauce wrapped with a grilled sausage in soft flatbread.', 'assets/images/menu/shawarma.jpg', 450000],
            ['nutella-lava-cake', 'Chin Chin Chocolate Sundae', 'Desserts', 'Warm chocolate cake with crunchy chin chin pieces and vanilla ice cream.', 'assets/images/menu/5.jpg', 250000],
            ['truffle-mushroom-pasta', 'Jollof Spaghetti', 'Rice & Pasta', 'Spaghetti tossed in a tomato and pepper sauce with sweet peppers and herbs.', 'assets/images/menu/6.jpg', 480000],
            ['pounded-yam-egusi', 'Pounded Yam and Egusi Soup', 'Soups', 'Pounded yam served with melon seed soup, assorted meat and vegetables.', 'assets/images/menu/egusi.jpg', 350000],
            ['suya', 'Beef or Chicken Suya', 'Street Food', 'Thinly sliced beef or chicken grilled on skewers with yaji, served with sliced onions, tomatoes and extra pepper.', 'assets/images/menu/suya.jpg', 350000],
            ['moi-moi', 'Moi Moi', 'Snacks', 'Steamed bean pudding with egg, fish or pepper garnish.', 'assets/images/menu/moi-moi.jpg', 120000],
            ['puff-puff', 'Puff-Puff', 'Small Chops', 'Sweet golden dough balls, crisp outside and soft inside with a hint of nutmeg.', 'assets/images/menu/puff-puff.jpg', 100000],
            ['akara', 'Akara', 'Breakfast', 'Golden deep-fried bean cakes served with pap or bread.', 'assets/images/menu/akara.jpg', 150000],
            ['kilishi', 'Kilishi', 'Street Food', 'Paper-thin dried beef seasoned with suya spice and groundnut paste.', 'assets/images/menu/kilishi.jpg', 280000],
            ['asun', 'Asun', 'Street Food', 'Smoky grilled goat meat tossed with hot pepper, onions and sweet peppers.', 'assets/images/menu/asun.jpg', 450000],
            ['peppered-snail', 'Peppered Snail', 'Small Chops', 'Tender giant land snails sauteed in fiery pepper sauce with onions.', 'assets/images/menu/peppered-snail.jpg', 420000],
            ['gizdodo', 'Peppered Gizzard (Gizdodo)', 'Small Chops', 'Chicken gizzards tossed in spicy pepper sauce with sweet fried plantain.', 'assets/images/menu/gizdodo.jpg', 310000],
            ['nkwobi', 'Nkwobi', 'Nigerian Classics', 'Cow foot in a rich, spicy palm oil sauce with utazi leaves and onion.', 'assets/images/menu/nkwobi.jpg', 500000],
            ['isi-ewu', 'Isi Ewu', 'Nigerian Classics', 'Goat head in a traditional spicy palm oil sauce, garnished with utazi and onions.', 'assets/images/menu/isi-ewu.jpg', 700000],
            ['bole-and-fish', 'Bole and Fish', 'Street Food', 'Roasted ripe plantain served with spicy grilled fish and pepper sauce.', 'assets/images/menu/bole-and-fish.jpg', 550000],
            ['akara-bread', 'Akara and Agege Bread', 'Breakfast', 'Crispy bean fritters tucked into soft, sweet Agege bread.', 'assets/images/menu/akara-bread.jpg', 180000],
            ['abacha', 'Abacha (African Salad)', 'Nigerian Classics', 'Shredded cassava in spiced palm oil with ugba, garden egg, kpomo and fish.', 'assets/images/menu/abacha.jpg', 350000],
            ['masa', 'Masa', 'Small Chops', 'Soft fermented rice cakes with crisp edges, served with pepper sauce.', 'assets/images/menu/masa.jpg', 150000],
            ['nigerian-meat-pie', 'Nigerian Meat Pie', 'Small Chops', 'Flaky pastry filled with seasoned minced beef, potatoes and carrots.', 'assets/images/menu/meat-pie.jpg', 150000],
            ['samosa-spring-roll', 'Samosas and Spring Rolls', 'Small Chops', 'Crispy pastry parcels filled with curried meat and spiced vegetables.', 'assets/images/menu/samosa-spring-roll.jpg', 240000],
            ['buns', 'Buns', 'Small Chops', 'Dense, lightly sweet fried dough with a crunchy outside and soft centre.', 'assets/images/menu/buns.jpg', 100000],
            ['chin-chin', 'Chin Chin', 'Small Chops', 'Crunchy bite-sized fried pastry lightly sweetened and flavoured with nutmeg.', 'assets/images/menu/chin-chin.jpg', 120000],
            ['plantain-chips', 'Plantain Chips (Ipekere)', 'Small Chops', 'Thinly sliced plantain fried crisp and lightly salted.', 'assets/images/menu/plantain-chips.jpg', 120000],
            ['smoky-party-jollof-rice', 'Smoky Party Jollof Rice', 'Rice & Meals', 'Long-grain rice simmered in a smoky tomato and pepper base, served with fried plantain and grilled chicken.', 'assets/images/menu/jollof-rice.jpg', 350000],
            ['nigerian-fried-rice', 'Nigerian Fried Rice', 'Rice & Meals', 'Savoury rice with liver, shrimp, sweet corn, peas, carrots and green beans.', 'assets/images/menu/fried-rice.jpg', 400000],
            ['ofada-rice-ayamase', 'Ofada Rice and Ayamase', 'Rice & Meals', 'Aromatic Ofada rice with smoky green pepper ayamase, assorted meat and boiled egg.', 'assets/images/menu/ofada-rice.jpg', 550000],
            ['pepper-soup', 'Pepper Soup', 'Soups', 'A light, aromatic catfish broth infused with traditional Nigerian herbs and spices.', 'assets/images/menu/pepper-soup.jpg', 450000],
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
