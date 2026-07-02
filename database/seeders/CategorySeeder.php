<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Subcategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Electronics',
                'subcategories' => [
                    ['name' => 'Mobile Phones', 'specs' => ['Brand', 'RAM', 'Storage', 'Display Size', 'Processor', 'Camera', 'Battery']],
                    ['name' => 'Laptops & Computers', 'specs' => ['Brand', 'Processor', 'RAM', 'Storage', 'Display Size', 'Graphics Card', 'Operating System']],
                    ['name' => 'Tablets', 'specs' => ['Brand', 'Screen Size', 'RAM', 'Storage', 'Operating System', 'Processor']],
                    ['name' => 'Cameras', 'specs' => ['Brand', 'Type', 'Megapixels', 'Sensor Size', 'Lens', 'Video Quality']],
                    ['name' => 'Headphones & Audio', 'specs' => ['Brand', 'Type', 'Driver Size', 'Frequency Response', 'Impedance', 'Connectivity']],
                    ['name' => 'Smart Home Devices', 'specs' => ['Brand', 'Type', 'Connectivity', 'Compatibility', 'Features']],
                    ['name' => 'Gaming Devices', 'specs' => ['Brand', 'Console Type', 'Storage', 'Resolution', 'Features']],
                ]
            ],
            [
                'name' => 'Fashion',
                'subcategories' => [
                    ['name' => "Men's Clothing", 'specs' => ['Brand', 'Size', 'Color', 'Material', 'Fit Type', 'Occasion']],
                    ['name' => "Women's Clothing", 'specs' => ['Brand', 'Size', 'Color', 'Material', 'Fit Type', 'Style', 'Occasion']],
                    ['name' => 'Footwear', 'specs' => ['Brand', 'Type', 'Size', 'Color', 'Material', 'Sole Type', 'Closure Type']],
                    ['name' => 'Accessories', 'specs' => ['Brand', 'Type', 'Material', 'Color', 'Size']],
                    ['name' => 'Ethnic Wear', 'specs' => ['Brand', 'Type', 'Size', 'Color', 'Material', 'Pattern']],
                    ['name' => 'Sports Wear', 'specs' => ['Brand', 'Type', 'Size', 'Material', 'Activity Type']],
                ]
            ],
            [
                'name' => 'Home & Kitchen',
                'subcategories' => [
                    ['name' => 'Furniture', 'specs' => ['Brand', 'Type', 'Material', 'Color', 'Dimensions', 'Weight Capacity']],
                    ['name' => 'Kitchenware', 'specs' => ['Brand', 'Material', 'Capacity', 'Type', 'Color', 'Induction Compatible']],
                    ['name' => 'Bedding', 'specs' => ['Brand', 'Material', 'Size', 'Color', 'Thread Count', 'Pattern']],
                    ['name' => 'Home Decor', 'specs' => ['Brand', 'Type', 'Material', 'Color', 'Dimensions', 'Theme']],
                    ['name' => 'Cleaning Supplies', 'specs' => ['Brand', 'Type', 'Volume', 'Fragrance', 'Eco-Friendly']],
                    ['name' => 'Lighting', 'specs' => ['Brand', 'Type', 'Wattage', 'Color Temperature', 'Dimmable', 'Smart Compatible']],
                ]
            ],
            [
                'name' => 'Beauty & Personal Care',
                'subcategories' => [
                    ['name' => 'Skincare', 'specs' => ['Brand', 'Type', 'Skin Type', 'Ingredients', 'Size', 'SPF']],
                    ['name' => 'Haircare', 'specs' => ['Brand', 'Type', 'Hair Type', 'Volume', 'Ingredients', 'Benefits']],
                    ['name' => 'Makeup', 'specs' => ['Brand', 'Type', 'Shade', 'Formula', 'Skin Tone', 'Finish']],
                    ['name' => 'Fragrances', 'specs' => ['Brand', 'Type', 'Volume', 'Gender', 'Fragrance Notes']],
                    ['name' => 'Personal Care', 'specs' => ['Brand', 'Type', 'Scent', 'Size', 'Ingredients']],
                ]
            ],
            [
                'name' => 'Books & Media',
                'subcategories' => [
                    ['name' => 'Fiction', 'specs' => ['Author', 'Genre', 'Language', 'Edition', 'Pages', 'ISBN']],
                    ['name' => 'Non-Fiction', 'specs' => ['Author', 'Category', 'Language', 'Edition', 'Pages']],
                    ['name' => 'Educational', 'specs' => ['Subject', 'Grade Level', 'Author', 'Language', 'Edition']],
                    ['name' => 'Comics & Graphic Novels', 'specs' => ['Author', 'Series', 'Language', 'Pages', 'Format']],
                    ['name' => 'E-Books', 'specs' => ['Author', 'Genre', 'Language', 'Format']],
                ]
            ],
            [
                'name' => 'Sports & Outdoors',
                'subcategories' => [
                    ['name' => 'Sports Equipment', 'specs' => ['Brand', 'Sport Type', 'Material', 'Size', 'Level', 'Color']],
                    ['name' => 'Outdoor Gear', 'specs' => ['Brand', 'Type', 'Material', 'Capacity', 'Weight', 'Waterproof']],
                    ['name' => 'Fitness Equipment', 'specs' => ['Brand', 'Type', 'Weight Capacity', 'Resistance Level', 'Dimensions', 'Material']],
                    ['name' => 'Sports Apparel', 'specs' => ['Brand', 'Type', 'Size', 'Material', 'Activity', 'Season']],
                    ['name' => 'Cycling', 'specs' => ['Brand', 'Type', 'Frame Size', 'Material', 'Gears', 'Wheel Size']],
                ]
            ],
            [
                'name' => 'Toys & Games',
                'subcategories' => [
                    ['name' => 'Action Figures', 'specs' => ['Brand', 'Character', 'Scale', 'Material', 'Age Group', 'Series']],
                    ['name' => 'Board Games', 'specs' => ['Brand', 'Genre', 'Players', 'Age Group', 'Duration', 'Complexity']],
                    ['name' => 'Educational Toys', 'specs' => ['Brand', 'Age Group', 'Learning Focus', 'Material', 'Complexity']],
                    ['name' => 'Dolls & Accessories', 'specs' => ['Brand', 'Type', 'Size', 'Hair Color', 'Age Group', 'Features']],
                    ['name' => 'Building Blocks', 'specs' => ['Brand', 'Piece Count', 'Age Group', 'Theme', 'Material']],
                    ['name' => 'Video Games', 'specs' => ['Brand', 'Console', 'Genre', 'Rating', 'Multiplayer']],
                ]
            ],
            [
                'name' => 'Automotive',
                'subcategories' => [
                    ['name' => 'Car Accessories', 'specs' => ['Brand', 'Type', 'Compatibility', 'Material', 'Color', 'Installation Type']],
                    ['name' => 'Bike Accessories', 'specs' => ['Brand', 'Type', 'Bike Type', 'Material', 'Color', 'Size']],
                    ['name' => 'Tools & Equipment', 'specs' => ['Brand', 'Type', 'Material', 'Durability', 'Set Size']],
                    ['name' => 'Car Care Products', 'specs' => ['Brand', 'Type', 'Volume', 'Vehicle Type', 'Application']],
                ]
            ],
            [
                'name' => 'Health & Wellness',
                'subcategories' => [
                    ['name' => 'Supplements', 'specs' => ['Brand', 'Type', 'Form', 'Serving Size', 'Count', 'Ingredient']],
                    ['name' => 'Fitness Equipment', 'specs' => ['Brand', 'Type', 'Weight Capacity', 'Resistance', 'Dimensions']],
                    ['name' => 'Health Devices', 'specs' => ['Brand', 'Type', 'Features', 'Accuracy', 'Connectivity', 'Battery Life']],
                    ['name' => 'Yoga & Meditation', 'specs' => ['Brand', 'Type', 'Material', 'Size', 'Thickness', 'Color']],
                ]
            ],
            [
                'name' => 'Grocery',
                'subcategories' => [
                    ['name' => 'Fresh Produce', 'specs' => ['Type', 'Origin', 'Organic', 'Freshness', 'Quantity']],
                    ['name' => 'Dairy & Eggs', 'specs' => ['Brand', 'Type', 'Volume', 'Fat Content', 'Freshness']],
                    ['name' => 'Snacks & Packaged Foods', 'specs' => ['Brand', 'Type', 'Flavor', 'Weight', 'Ingredients']],
                    ['name' => 'Beverages', 'specs' => ['Brand', 'Type', 'Volume', 'Flavor', 'Ingredients', 'Dietary Info']],
                    ['name' => 'Cooking Essentials', 'specs' => ['Brand', 'Type', 'Volume', 'Ingredients', 'Origin']],
                ]
            ],
        ];

        foreach ($categories as $catData) {
            $category = Category::updateOrCreate(
                ['name' => $catData['name']],
                [
                    'slug' => Str::slug($catData['name']),
                    'sort_order' => 0,
                    'is_active' => true,
                ]
            );

            $sortOrder = 0;
            foreach ($catData['subcategories'] as $subData) {
                Subcategory::updateOrCreate(
                    ['category_id' => $category->id, 'name' => $subData['name']],
                    [
                        'slug' => Str::slug($subData['name']),
                        'specifications' => $subData['specs'],
                        'sort_order' => $sortOrder++,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
