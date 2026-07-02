<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Support\Facades\Schema;

class TaxonomyController extends Controller
{
    public function categories()
    {
        if (!Schema::hasTable('categories')) {
            return response()->json([]);
        }

        $categories = Category::query()
            ->where('is_active', true)
            ->whereHas('products', function ($query) {
                $query->where('status', 'active');
            })
            ->with(['subcategories' => function ($query) {
                if (!Schema::hasTable('subcategories')) {
                    // Return no subcategories when the table is not yet migrated.
                    $query->whereRaw('1 = 0');
                    return;
                }

                $query->where('is_active', true)
                    ->whereHas('products', function ($subQuery) {
                        $subQuery->where('status', 'active');
                    })
                    ->orderBy('sort_order')
                    ->orderBy('name');
            }])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return response()->json($categories);
    }
}
