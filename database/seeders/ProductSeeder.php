<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;
use Faker\Factory as Faker;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $faker = Faker::create();

        // Some categories & subcategories (you can adjust to match your DB)
        $categories = [
            1 => [1, 2],   // Category 1 -> Subcat 1,2
            2 => [3, 4],   // Category 2 -> Subcat 3,4
            3 => [5, 6],   // Category 3 -> Subcat 5,6
            4 => [7, 8],   // Category 4 -> Subcat 7,8
        ];

        // Sample image list (Unsplash / Picsum links)
        $images = [
            "https://images.unsplash.com/photo-1523381210434-271e8be1f52b",
            "https://images.unsplash.com/photo-1600185365220-9ff4f1a5a9f9",
            "https://images.unsplash.com/photo-1542291026-7eec264c27ff",
            "https://images.unsplash.com/photo-1511389026070-a14ae610a1be",
            "https://picsum.photos/400/400?random=1",
            "https://picsum.photos/400/400?random=2",
            "https://picsum.photos/400/400?random=3",
            "https://picsum.photos/400/400?random=4",
            "https://picsum.photos/400/400?random=5",
            "https://picsum.photos/400/400?random=6",
            "https://picsum.photos/400/400?random=7",
            "https://picsum.photos/400/400?random=8",
        ];

        for ($i = 1; $i <= 24; $i++) {
            // Pick random category & subcategory
            $categoryId = array_rand($categories);
            $subcategoryId = $faker->randomElement($categories[$categoryId]);

            Product::create([
                'name' => $faker->words(3, true), // e.g. "Modern Cotton Shirt"
                'image' => $faker->randomElement($images),
                'description' => $faker->sentence(15),
                'price' => $faker->randomFloat(2, 100, 5000), // between 100 - 5000
                'stock' => $faker->numberBetween(5, 100),
                'category_id' => $categoryId,
                'subcategory_id' => $subcategoryId,
                'specifications' => json_encode([
                    'Color' => $faker->safeColorName(),
                    'Size' => $faker->randomElement(['S', 'M', 'L', 'XL']),
                    'Material' => $faker->randomElement(['Cotton', 'Leather', 'Polyester']),
                ]),
                'rating' => $faker->randomFloat(2, 3.5, 5), // between 3.5 and 5
            ]);
        }
    }
}
