<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    // Public product list
    public function index(Request $request)
{
    $query = Product::query();

    // Category filter
    if ($request->filled('category_id')) {
        $query->where('category_id', $request->category_id);
    }

    // Subcategory filter
    if ($request->filled('subcategory_id')) {
        $query->where('subcategory_id', $request->subcategory_id);
    }

    // Price range filter
    if ($request->filled('min_price') && $request->filled('max_price')) {
        $query->whereBetween('price', [$request->min_price, $request->max_price]);
    } elseif ($request->filled('min_price')) {
        $query->where('price', '>=', $request->min_price);
    } elseif ($request->filled('max_price')) {
        $query->where('price', '<=', $request->max_price);
    }

    // Rating filter
    if ($request->filled('rating')) {
        $query->where('rating', '>=', $request->rating);
    }

    // Search by name
    if ($request->filled('search')) {
        $query->where('name', 'LIKE', '%' . $request->search . '%');
    }

    $products = $query->orderBy('created_at', 'desc')->paginate(12);

    return response()->json($products);
}



    // Single product details
    public function show($id)
    {
        $product = Product::findOrFail($id);
        return response()->json($product);
    }
}
