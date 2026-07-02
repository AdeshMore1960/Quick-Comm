<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Subcategory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class ProductSeeder extends Seeder
{
    private array $subcategorySpecsCache = [];

    public function run(): void
    {
        $sellerIds = User::where('role', 'seller')->pluck('id')->all();
        if (empty($sellerIds)) {
            $sellerIds = User::pluck('id')->all();
        }

        // Only truncate products if there are no approved product requests to preserve
        // previously approved seller products (avoid breaking seller request -> product links)
        $hasApprovedRequests = \App\Models\ProductRequest::where('status', 'approved')->exists();

        if (!$hasApprovedRequests) {
            Schema::disableForeignKeyConstraints();
            Product::truncate();
            Schema::enableForeignKeyConstraints();
        }

        $products = $this->fetchProjectAlignedProductsFromDummyJson();
        if (empty($products)) {
            $products = $this->fetchProductsFromFakeStore();
        }

        $products = array_merge($products, $this->curatedProducts());
        $products = $this->dedupeByTitle($products);

        foreach ($products as $item) {
            if (!$this->isSeedItemValid($item)) {
                continue;
            }

            $gallery = $this->extractGalleryImages($item);
            if (empty($gallery)) {
                continue;
            }

            [$categoryId, $subcategoryId] = $this->mapCategoryToLocalIds(
                (string) ($item['category_key'] ?? $item['category'] ?? ''),
                (string) ($item['title'] ?? ''),
                (string) ($item['description'] ?? '')
            );

            if (!$categoryId || !$subcategoryId) {
                continue;
            }

            $expectedSpecs = $this->getExpectedSpecsForSubcategory((int) $subcategoryId);

            Product::create([
                'name' => (string) ($item['title'] ?? 'Product'),
                'image' => $gallery[0],
                'description' => (string) ($item['description'] ?? 'No description available.'),
                'price' => $this->normalizePrice($item['price'] ?? 0),
                'stock' => max(1, (int) ($item['stock'] ?? 10)),
                'seller_id' => empty($sellerIds) ? null : $sellerIds[array_rand($sellerIds)],
                'category_id' => $categoryId,
                'subcategory_id' => $subcategoryId,
                'specifications' => $this->buildSpecificationsFromApi($item, $gallery, $expectedSpecs),
                'rating' => $this->normalizeRating($item['rating'] ?? 0),
                'status' => 'active',
                'source' => 'seller',
            ]);
        }
    }

    private function fetchProjectAlignedProductsFromDummyJson(): array
    {
        $feeds = [
            ['slug' => 'smartphones', 'category_key' => 'smartphones'],
            ['slug' => 'laptops', 'category_key' => 'laptops'],
            ['slug' => 'beauty', 'category_key' => 'beauty'],
            ['slug' => 'fragrances', 'category_key' => 'fragrances'],
            ['slug' => 'skin-care', 'category_key' => 'skincare'],
            ['slug' => 'groceries', 'category_key' => 'groceries'],
            ['slug' => 'home-decoration', 'category_key' => 'home-decoration'],
            ['slug' => 'kitchen-accessories', 'category_key' => 'home-decoration'],
            ['slug' => 'furniture', 'category_key' => 'furniture'],
            ['slug' => 'mens-shirts', 'category_key' => 'mens-shirts'],
            ['slug' => 'womens-dresses', 'category_key' => 'womens-dresses'],
            ['slug' => 'mens-shoes', 'category_key' => 'mens-shoes'],
            ['slug' => 'womens-shoes', 'category_key' => 'womens-shoes'],
            ['slug' => 'sunglasses', 'category_key' => 'sunglasses'],
            ['slug' => 'sports-accessories', 'category_key' => 'sports-equipment'],
            ['slug' => 'motorcycle', 'category_key' => 'motorcycle'],
            ['slug' => 'vehicle', 'category_key' => 'automotive'],
        ];

        $result = [];
        foreach ($feeds as $feed) {
            $response = Http::timeout(20)
                ->retry(2, 500)
                ->acceptJson()
                ->get('https://dummyjson.com/products/category/' . urlencode($feed['slug']), [
                    'limit' => 40,
                    'skip' => 0,
                ]);

            if (!$response->ok()) {
                continue;
            }

            $items = $response->json('products');
            if (!is_array($items)) {
                continue;
            }

            foreach ($items as $item) {
                if (!is_array($item)) {
                    continue;
                }

                $item['category_key'] = $feed['category_key'];
                $result[] = $item;
            }
        }

        if (!empty($result)) {
            return $result;
        }

        $fallback = Http::timeout(20)
            ->retry(2, 500)
            ->acceptJson()
            ->get('https://dummyjson.com/products', [
                'limit' => 120,
                'skip' => 0,
            ]);

        if (!$fallback->ok()) {
            return [];
        }

        $items = $fallback->json('products');
        return is_array($items) ? $items : [];
    }

    private function fetchProductsFromFakeStore(): array
    {
        $response = Http::timeout(20)
            ->retry(2, 500)
            ->acceptJson()
            ->get('https://fakestoreapi.com/products');

        if (!$response->ok()) {
            return [];
        }

        $items = $response->json();
        if (!is_array($items)) {
            return [];
        }

        return array_map(function ($item) {
            if (!is_array($item)) {
                return [];
            }

            $categoryLabel = strtolower((string) ($item['category'] ?? ''));
            $categoryKey = match ($categoryLabel) {
                "men's clothing" => 'mens-shirts',
                "women's clothing" => 'womens-dresses',
                'electronics' => 'electronics',
                'jewelery' => 'sunglasses',
                default => $categoryLabel,
            };

            return [
                'title' => $item['title'] ?? 'Product',
                'description' => $item['description'] ?? 'No description available.',
                'price' => $item['price'] ?? 0,
                'stock' => rand(5, 50),
                'rating' => $item['rating']['rate'] ?? 4,
                'category' => $item['category'] ?? 'electronics',
                'category_key' => $categoryKey,
                'brand' => 'Generic',
                'images' => isset($item['image']) ? [(string) $item['image']] : [],
                'thumbnail' => $item['image'] ?? null,
            ];
        }, $items);
    }

    private function mapCategoryToLocalIds(string $remoteCategory, string $title = '', string $description = ''): array
    {
        $key = strtolower(trim($remoteCategory));
        if ($key === '') {
            $key = $this->inferCategoryKeyFromText($title, $description);
        }

        $map = [
            'smartphones' => ['Electronics', 'Mobile Phones'],
            'laptops' => ['Electronics', 'Laptops & Computers'],
            'electronics' => ['Electronics', 'Laptops & Computers'],
            'mens-shirts' => ['Fashion', "Men's Clothing"],
            'womens-dresses' => ['Fashion', "Women's Clothing"],
            'tops' => ['Fashion', "Women's Clothing"],
            'mens-shoes' => ['Fashion', 'Footwear'],
            'womens-shoes' => ['Fashion', 'Footwear'],
            'mens-watches' => ['Fashion', 'Accessories'],
            'womens-watches' => ['Fashion', 'Accessories'],
            'sunglasses' => ['Fashion', 'Accessories'],
            'fragrances' => ['Beauty & Personal Care', 'Fragrances'],
            'skincare' => ['Beauty & Personal Care', 'Skincare'],
            'beauty' => ['Beauty & Personal Care', 'Makeup'],
            'groceries' => ['Grocery', 'Snacks & Packaged Foods'],
            'home-decoration' => ['Home & Kitchen', 'Home Decor'],
            'furniture' => ['Home & Kitchen', 'Furniture'],
            'lighting' => ['Home & Kitchen', 'Lighting'],
            'automotive' => ['Automotive', 'Car Accessories'],
            'motorcycle' => ['Automotive', 'Bike Accessories'],
            'jewelery' => ['Fashion', 'Accessories'],
            "men's clothing" => ['Fashion', "Men's Clothing"],
            "women's clothing" => ['Fashion', "Women's Clothing"],
            'books-fiction' => ['Books & Media', 'Fiction'],
            'books-educational' => ['Books & Media', 'Educational'],
            'books-comics' => ['Books & Media', 'Comics & Graphic Novels'],
            'toys-board-games' => ['Toys & Games', 'Board Games'],
            'toys-educational' => ['Toys & Games', 'Educational Toys'],
            'toys-action-figures' => ['Toys & Games', 'Action Figures'],
            'automotive-tools' => ['Automotive', 'Tools & Equipment'],
            'health-supplements' => ['Health & Wellness', 'Supplements'],
            'health-devices' => ['Health & Wellness', 'Health Devices'],
            'sports-equipment' => ['Sports & Outdoors', 'Sports Equipment'],
            'sports-cycling' => ['Sports & Outdoors', 'Cycling'],
            'grocery-fresh' => ['Grocery', 'Fresh Produce'],
        ];

        if (!isset($map[$key])) {
            $key = $this->inferCategoryKeyFromText($title, $description, $key);
        }

        [$categoryName, $subcategoryName] = $map[$key] ?? ['Electronics', 'Laptops & Computers'];

        $category = Category::query()
            ->whereRaw('LOWER(name) = ?', [strtolower($categoryName)])
            ->first();

        if (!$category) {
            $fallbackCategory = Category::query()
                ->whereRaw('LOWER(name) = ?', ['electronics'])
                ->first();

            $category = $fallbackCategory ?: Category::query()->orderBy('id')->first();
        }

        if (!$category) {
            return [null, null];
        }

        $subcategory = Subcategory::query()
            ->where('category_id', $category->id)
            ->whereRaw('LOWER(name) = ?', [strtolower($subcategoryName)])
            ->first();

        if (!$subcategory) {
            $subcategory = Subcategory::query()
                ->where('category_id', $category->id)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->first();
        }

        return [$category->id, $subcategory?->id];
    }

    private function inferCategoryKeyFromText(string $title, string $description, string $fallback = 'electronics'): string
    {
        $text = strtolower(trim($title . ' ' . $description));
        if ($text === '') {
            return $fallback;
        }

        $rules = [
            'books-fiction' => ['novel', 'paperback', 'hardcover', 'book', 'author'],
            'books-educational' => ['guide', 'textbook', 'syllabus', 'exam', 'educational'],
            'books-comics' => ['comic', 'graphic novel', 'manga'],
            'toys-board-games' => ['board game', 'chess', 'puzzle', 'strategy game'],
            'toys-action-figures' => ['action figure', 'collectible figure'],
            'toys-educational' => ['stem', 'learning kit', 'educational toy'],
            'health-supplements' => ['protein', 'supplement', 'vitamin', 'omega'],
            'health-devices' => ['blood pressure', 'glucometer', 'monitor', 'thermometer'],
            'sports-cycling' => ['bicycle', 'cycle', 'helmet'],
            'sports-equipment' => ['cricket', 'football', 'basketball', 'sport'],
            'automotive-tools' => ['wrench', 'tool kit', 'socket set', 'automotive'],
            'grocery-fresh' => ['fresh', 'fruit', 'vegetable', 'organic'],
            'beauty' => ['lipstick', 'makeup', 'eyeshadow', 'blush'],
            'skincare' => ['serum', 'cleanser', 'moisturizer', 'skin'],
            'fragrances' => ['perfume', 'fragrance', 'eau de'],
        ];

        foreach ($rules as $key => $needles) {
            foreach ($needles as $needle) {
                if (str_contains($text, $needle)) {
                    return $key;
                }
            }
        }

        return $fallback;
    }

    private function curatedProducts(): array
    {
        $items = [
            ['title' => 'The Midnight Library Paperback', 'description' => 'A bestselling contemporary fiction novel in paperback edition.', 'price' => 12.99, 'stock' => 30, 'rating' => 4.6, 'category_key' => 'books-fiction', 'brand' => 'Penguin Reads'],
            ['title' => 'Class 10 Science Guide 2026 Edition', 'description' => 'Curriculum-aligned educational guide with solved examples and practice tests.', 'price' => 9.49, 'stock' => 45, 'rating' => 4.4, 'category_key' => 'books-educational', 'brand' => 'EduPress'],
            ['title' => 'Galactic Heroes Comic Volume 1', 'description' => 'Illustrated comic with premium print quality and collector cover.', 'price' => 7.99, 'stock' => 25, 'rating' => 4.5, 'category_key' => 'books-comics', 'brand' => 'ComicHub'],
            ['title' => 'Strategy Chess Master Board Game', 'description' => 'Tournament-size chess set with weighted pieces and foldable board.', 'price' => 19.99, 'stock' => 20, 'rating' => 4.7, 'category_key' => 'toys-board-games', 'brand' => 'PlaySphere'],
            ['title' => 'STEM Circuit Builder Kit', 'description' => 'Hands-on educational toy with 120+ experiments for young learners.', 'price' => 24.50, 'stock' => 18, 'rating' => 4.8, 'category_key' => 'toys-educational', 'brand' => 'BrainBolt'],
            ['title' => 'Titan Defender Action Figure', 'description' => 'Highly articulated action figure with accessories and display stand.', 'price' => 16.00, 'stock' => 26, 'rating' => 4.3, 'category_key' => 'toys-action-figures', 'brand' => 'HeroForge'],
            ['title' => 'Professional Torque Wrench Set', 'description' => 'Automotive tool set with precise torque settings and hard case.', 'price' => 39.99, 'stock' => 15, 'rating' => 4.6, 'category_key' => 'automotive-tools', 'brand' => 'DrivePro'],
            ['title' => 'Whey Protein Isolate 1kg', 'description' => 'High-protein supplement powder with low sugar and rapid absorption.', 'price' => 34.75, 'stock' => 32, 'rating' => 4.5, 'category_key' => 'health-supplements', 'brand' => 'NutriMax'],
            ['title' => 'Digital Blood Pressure Monitor', 'description' => 'Clinically validated blood pressure monitor with memory profiles.', 'price' => 28.90, 'stock' => 22, 'rating' => 4.4, 'category_key' => 'health-devices', 'brand' => 'MediTrack'],
            ['title' => 'Composite Cricket Bat Match Edition', 'description' => 'Lightweight cricket bat designed for balanced stroke play.', 'price' => 31.25, 'stock' => 17, 'rating' => 4.2, 'category_key' => 'sports-equipment', 'brand' => 'SportX'],
            ['title' => '21 Speed Hybrid Bicycle', 'description' => 'Aluminum-frame hybrid bike with front suspension and dual disc brakes.', 'price' => 189.00, 'stock' => 8, 'rating' => 4.6, 'category_key' => 'sports-cycling', 'brand' => 'RoadPeak'],
            ['title' => 'Organic Farm Fresh Bananas 1kg', 'description' => 'Naturally ripened bananas sourced from local certified farms.', 'price' => 2.50, 'stock' => 60, 'rating' => 4.1, 'category_key' => 'grocery-fresh', 'brand' => 'FreshBasket'],
        ];

        return array_map(function ($item) {
            $item['images'] = $this->placeholderImages($item['title']);
            $item['thumbnail'] = $item['images'][0];
            $item['api_source'] = 'curated';
            return $item;
        }, $items);
    }

    private function placeholderImages(string $title): array
    {
        $label = rawurlencode(substr($title, 0, 36));
        return [
            "https://dummyjson.com/image/900x900/0f172a/ffffff?text={$label}",
            "https://dummyjson.com/image/900x900/1e293b/f8fafc?text={$label}",
        ];
    }

    private function isSeedItemValid(array $item): bool
    {
        $title = trim((string) ($item['title'] ?? ''));
        $description = trim((string) ($item['description'] ?? ''));

        if ($title === '' || mb_strlen($title) < 3) {
            return false;
        }

        if ($description === '' || mb_strlen($description) < 12) {
            return false;
        }

        return true;
    }

    private function dedupeByTitle(array $products): array
    {
        $seen = [];
        $result = [];

        foreach ($products as $item) {
            if (!is_array($item)) {
                continue;
            }

            $titleKey = strtolower(trim((string) ($item['title'] ?? '')));
            if ($titleKey === '' || isset($seen[$titleKey])) {
                continue;
            }

            $seen[$titleKey] = true;
            $result[] = $item;
        }

        return $result;
    }

    private function extractGalleryImages(array $item): array
    {
        $images = [];

        if (!empty($item['images']) && is_array($item['images'])) {
            $images = $item['images'];
        }

        if (!empty($item['thumbnail'])) {
            $images[] = $item['thumbnail'];
        }

        $images = array_values(array_unique(array_filter(array_map('strval', $images))));
        if (empty($images)) {
            return [];
        }

        return array_slice($images, 0, 6);
    }

    private function buildSpecificationsFromApi(array $item, array $gallery, array $expected = []): array
    {
        $specs = [
            'Brand' => (string) ($item['brand'] ?? 'Generic'),
            'Category' => (string) ($item['category_key'] ?? $item['category'] ?? 'General'),
            'gallery_images' => $gallery,
            'api_source' => (string) ($item['api_source'] ?? (isset($item['sku']) ? 'dummyjson' : 'fakestoreapi')),
        ];

        if (isset($item['discountPercentage'])) {
            $specs['Discount'] = round((float) $item['discountPercentage'], 2) . '%';
        }

        if (isset($item['sku'])) {
            $specs['SKU'] = (string) $item['sku'];
        }

        if (isset($item['warrantyInformation'])) {
            $specs['Warranty'] = (string) $item['warrantyInformation'];
        }

        if (isset($item['shippingInformation'])) {
            $specs['Shipping'] = (string) $item['shippingInformation'];
        }

        if (isset($item['returnPolicy'])) {
            $specs['Return Policy'] = (string) $item['returnPolicy'];
        }

        foreach ($expected as $label) {
            if (!is_string($label) || trim($label) === '' || isset($specs[$label])) {
                continue;
            }

            $specs[$label] = $this->defaultSpecValue($label, $item);
        }

        return $specs;
    }

    private function getExpectedSpecsForSubcategory(int $subcategoryId): array
    {
        if ($subcategoryId <= 0) {
            return [];
        }

        if (array_key_exists($subcategoryId, $this->subcategorySpecsCache)) {
            return $this->subcategorySpecsCache[$subcategoryId];
        }

        $subcategory = Subcategory::query()->find($subcategoryId);
        $specs = is_array($subcategory?->specifications) ? $subcategory->specifications : [];

        $this->subcategorySpecsCache[$subcategoryId] = $specs;

        return $specs;
    }

    private function defaultSpecValue(string $label, array $item): string
    {
        $normalized = strtolower(trim($label));
        $title = strtolower((string) ($item['title'] ?? ''));

        if ($normalized === 'brand') {
            return (string) ($item['brand'] ?? 'Generic');
        }

        if ($normalized === 'color') {
            foreach (['black', 'white', 'red', 'blue', 'green', 'silver', 'gold'] as $color) {
                if (str_contains($title, $color)) {
                    return ucfirst($color);
                }
            }
            return 'Mixed';
        }

        if ($normalized === 'material') {
            if (str_contains($title, 'leather')) return 'Leather';
            if (str_contains($title, 'cotton')) return 'Cotton';
            if (str_contains($title, 'metal')) return 'Metal';
            if (str_contains($title, 'wood')) return 'Wood';
            return 'Mixed Material';
        }

        return 'Standard';
    }

    private function normalizePrice($price): float
    {
        $value = (float) $price;
        if ($value <= 0) {
            return 499.00;
        }

        // Keep pricing in a realistic INR range while using remote API products.
        $inr = max(99, $value * 83);
        return round(min($inr, 999999.99), 2);
    }

    private function normalizeRating($rating): float
    {
        $value = (float) $rating;
        $value = max(0, min(5, $value));
        return round($value, 2);
    }
}
