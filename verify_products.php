<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Product;
use App\Models\Category;
use App\Models\Subcategory;

// Count products
$totalProducts = Product::count();
$productsWithCat = Product::whereNotNull('category_id')->count();
$productsWithSubcat = Product::whereNotNull('subcategory_id')->count();

echo "=== PRODUCT STATISTICS ===\n";
echo "Total Products: $totalProducts\n";
echo "Products with Categories: $productsWithCat\n";
echo "Products with Subcategories: $productsWithSubcat\n\n";

// Check for orphaned products
echo "=== CHECKING FOR ORPHANED PRODUCTS ===\n";
$orphanedCat = Product::whereHas('category', function($q) {
    $q->whereNull('id');
})->count();

$orphanedSubcat = Product::whereHas('subcategory', function($q) {
    $q->whereNull('id');
})->count();

echo "Orphaned Products (broken category link): $orphanedCat\n";
echo "Orphaned Products (broken subcategory link): $orphanedSubcat\n\n";

// Show category distribution
echo "=== PRODUCTS BY CATEGORY ===\n";
$categories = Category::withCount('products')->orderBy('products_count', 'desc')->get();
foreach ($categories as $cat) {
    echo "{$cat->name}: {$cat->products_count} products\n";
}

echo "\n=== SAMPLE PRODUCTS ===\n";
$samples = Product::with('category', 'subcategory')->limit(3)->get();
foreach ($samples as $product) {
    echo "\nProduct: {$product->name}\n";
    echo "  Category: " . ($product->category ? $product->category->name : 'MISSING') . "\n";
    echo "  Subcategory: " . ($product->subcategory ? $product->subcategory->name : 'MISSING') . "\n";
    echo "  Status: " . ($product->category && $product->subcategory ? '✓ OK' : '✗ ISSUE') . "\n";
}

echo "\n=== CONCLUSION ===\n";
if ($totalProducts > 0 && $productsWithCat == $totalProducts && $productsWithSubcat == $totalProducts && $orphanedCat == 0 && $orphanedSubcat == 0) {
    echo "✓ All products are properly linked to categories and subcategories.\n";
    echo "✓ No negative impact detected. Categories and subcategories can be safely managed.\n";
} else {
    echo "✗ Some issues detected. Check the products carefully.\n";
}
