<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subcategories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->json('specifications')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['category_id', 'name']);
            $table->unique(['category_id', 'slug']);
        });

        $now = now();

        DB::table('subcategories')->insert([
            ['id' => 101, 'category_id' => 1, 'name' => 'Mobile Phones', 'slug' => 'mobile-phones', 'specifications' => json_encode(['Brand', 'RAM', 'Storage', 'Camera', 'Processor', 'Battery', 'Display Size']), 'sort_order' => 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 102, 'category_id' => 1, 'name' => 'Computers', 'slug' => 'computers', 'specifications' => json_encode(['Brand', 'RAM', 'Storage', 'Processor', 'Graphics Card', 'Screen Size', 'Operating System']), 'sort_order' => 2, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 103, 'category_id' => 1, 'name' => 'Smart Home Devices', 'slug' => 'smart-home-devices', 'specifications' => json_encode(['Brand', 'Connectivity', 'Power Source', 'Compatibility', 'Voice Assistant Support']), 'sort_order' => 3, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 104, 'category_id' => 1, 'name' => 'Televisions', 'slug' => 'televisions', 'specifications' => json_encode(['Brand', 'Screen Size', 'Resolution', 'Smart TV', 'HDMI Ports']), 'sort_order' => 4, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 105, 'category_id' => 1, 'name' => 'Cameras', 'slug' => 'cameras', 'specifications' => json_encode(['Brand', 'Type', 'Resolution', 'Lens', 'Battery Life']), 'sort_order' => 5, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],

            ['id' => 201, 'category_id' => 2, 'name' => 'Clothes', 'slug' => 'clothes', 'specifications' => json_encode(['Gender', 'Size', 'Color', 'Material', 'Fit', 'Brand']), 'sort_order' => 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 202, 'category_id' => 2, 'name' => 'Shoes', 'slug' => 'shoes', 'specifications' => json_encode(['Gender', 'Size', 'Color', 'Material', 'Sole Type', 'Closure Type']), 'sort_order' => 2, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 203, 'category_id' => 2, 'name' => 'Accessories', 'slug' => 'accessories', 'specifications' => json_encode(['Type', 'Material', 'Color', 'Brand', 'Occasion']), 'sort_order' => 3, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 204, 'category_id' => 2, 'name' => 'Watches', 'slug' => 'watches', 'specifications' => json_encode(['Brand', 'Display Type', 'Strap Material', 'Water Resistance']), 'sort_order' => 4, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],

            ['id' => 301, 'category_id' => 3, 'name' => 'Fiction', 'slug' => 'fiction', 'specifications' => json_encode(['Author', 'Publisher', 'Language', 'Pages', 'Genre']), 'sort_order' => 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 302, 'category_id' => 3, 'name' => 'Non-fiction', 'slug' => 'non-fiction', 'specifications' => json_encode(['Author', 'Publisher', 'Language', 'Pages', 'Subject']), 'sort_order' => 2, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 303, 'category_id' => 3, 'name' => 'Educational', 'slug' => 'educational', 'specifications' => json_encode(['Subject', 'Grade Level', 'Author', 'Publisher']), 'sort_order' => 3, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],

            ['id' => 401, 'category_id' => 4, 'name' => 'Furniture', 'slug' => 'furniture', 'specifications' => json_encode(['Type', 'Material', 'Dimensions', 'Color', 'Assembly Required']), 'sort_order' => 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 402, 'category_id' => 4, 'name' => 'Kitchen Appliances', 'slug' => 'kitchen-appliances', 'specifications' => json_encode(['Brand', 'Power Consumption', 'Capacity', 'Material']), 'sort_order' => 2, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 403, 'category_id' => 4, 'name' => 'Home Decor', 'slug' => 'home-decor', 'specifications' => json_encode(['Type', 'Material', 'Color', 'Theme']), 'sort_order' => 3, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],

            ['id' => 501, 'category_id' => 5, 'name' => 'Skincare', 'slug' => 'skincare', 'specifications' => json_encode(['Skin Type', 'Ingredients', 'Form', 'Brand']), 'sort_order' => 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 502, 'category_id' => 5, 'name' => 'Haircare', 'slug' => 'haircare', 'specifications' => json_encode(['Hair Type', 'Ingredients', 'Form', 'Brand']), 'sort_order' => 2, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 503, 'category_id' => 5, 'name' => 'Makeup', 'slug' => 'makeup', 'specifications' => json_encode(['Type', 'Shade', 'Finish', 'Brand']), 'sort_order' => 3, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],

            ['id' => 601, 'category_id' => 6, 'name' => 'Fitness Equipment', 'slug' => 'fitness-equipment', 'specifications' => json_encode(['Type', 'Material', 'Weight Capacity', 'Brand']), 'sort_order' => 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 602, 'category_id' => 6, 'name' => 'Outdoor Gear', 'slug' => 'outdoor-gear', 'specifications' => json_encode(['Type', 'Material', 'Weight Capacity', 'Brand']), 'sort_order' => 2, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],

            ['id' => 701, 'category_id' => 7, 'name' => 'Educational Toys', 'slug' => 'educational-toys', 'specifications' => json_encode(['Type', 'Material', 'Age Group', 'Brand']), 'sort_order' => 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 702, 'category_id' => 7, 'name' => 'Board Games', 'slug' => 'board-games', 'specifications' => json_encode(['Number of Players', 'Age Group', 'Game Duration']), 'sort_order' => 2, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 703, 'category_id' => 7, 'name' => 'Action Figures', 'slug' => 'action-figures', 'specifications' => json_encode(['Character', 'Material', 'Height']), 'sort_order' => 3, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('subcategories');
    }
};
