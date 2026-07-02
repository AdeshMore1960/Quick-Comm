<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\Ad;

class ProductController extends Controller
{
    /**
     * Public product list with ads integration
     */
    public function index(Request $request)
    {
        $query = Product::where('status', 'active') // Only show active products
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->whereHas('subcategory', fn ($q) => $q->where('is_active', true));

        // Filters
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->filled('subcategory_id')) {
            $query->where('subcategory_id', $request->subcategory_id);
        }
        if ($request->filled('min_price') && $request->filled('max_price')) {
            $query->whereBetween('price', [$request->min_price, $request->max_price]);
        } elseif ($request->filled('min_price')) {
            $query->where('price', '>=', $request->min_price);
        } elseif ($request->filled('max_price')) {
            $query->where('price', '<=', $request->max_price);
        }
        if ($request->filled('rating')) {
            $query->where('rating', '>=', $request->rating);
        }
        if ($request->filled('search')) {
            $query->where('name', 'LIKE', '%' . $request->search . '%');
        }

        // Optional: filter by stock availability (in_stock=1 to hide out-of-stock items)
        if ($request->boolean('in_stock')) {
            $query->where('stock', '>', 0);
        }

        // Subquery: aggregate active ads per product
        // We try to use scopes if available, but fall back to explicit conditions so code doesn't break.
        $now = Carbon::now()->toDateTimeString();
        $adAgg = Ad::query()
            ->selectRaw('product_id, MAX(priority) as max_priority, MAX(bid) as max_bid')
            ->where('type', 'product')
            ->where('is_active', true)
            ->where(function ($q) use ($now) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            })
            ->groupBy('product_id');

        // leftJoinSub to get aggregated ad info per product
        $query->leftJoinSub($adAgg, 'ad_agg', function ($join) {
            $join->on('ad_agg.product_id', '=', 'products.id');
        });

        // Select product fields and ad aggregates
        $query->select('products.*', 'ad_agg.max_priority', 'ad_agg.max_bid', 'ad_agg.product_id as ad_product_id');

        // Order: sponsored first, then by priority/bid, then newest products
        $query->orderByRaw('CASE WHEN ad_agg.product_id IS NULL THEN 0 ELSE 1 END DESC')
              ->orderByDesc('ad_agg.max_priority')
              ->orderByDesc('ad_agg.max_bid')
              ->orderByDesc('products.created_at');

        // Eager-load active ads relation (if you have an 'activeAd' or 'ads' relation).
        // We'll attempt to load 'ads' relation and pick the top ad in PHP to be safe.
        // Make sure Product model has an 'ads' relation (hasMany).
        $products = $query->with([
            'ads' => function ($q) use ($now) {
                $q->where('type', 'product')
                  ->where('is_active', true)
                  ->where(function ($qq) use ($now) {
                      $qq->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
                  })
                  ->where(function ($qq) use ($now) {
                      $qq->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
                  })
                  ->orderByDesc('priority')
                  ->orderByDesc('bid');
            },
            'seller:id,name,email,phone',
            'seller.sellerProfile'
        ])->distinct()->paginate(12);

        // Attach is_sponsored and chosen ad into API payload
        $products->getCollection()->transform(function ($p) {
            $topAd = null;
            if (isset($p->ads) && $p->ads->count()) {
                // pick the highest priority, then highest bid
                $topAd = $p->ads->sortByDesc('priority')->sortByDesc('bid')->first();
            }
            $p->is_sponsored = (bool) $topAd;
            $p->ad = $topAd ? $topAd : null;

            // Remove ads relationship from final payload to avoid duplication
            unset($p->ads);

            return $p;
        });

        return response()->json($products);
    }

    // Single product details
    public function show($id)
    {
        $product = Product::where('status', 'active') // Only show active products
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->whereHas('subcategory', fn ($q) => $q->where('is_active', true))
            ->with([
                'seller:id,name,email,phone',
                'seller.sellerProfile'
            ])->findOrFail($id);

        return response()->json($product);
    }

    // Banner ads for home page - redirects to AdController::banners or use shared logic
    public function banners()
    {
        // keep this lightweight — forward to the Ad model query (return JSON)
        $now = Carbon::now()->toDateTimeString();

        $ads = Ad::where('type', 'banner')
            ->where('is_active', true)
            ->where(function ($q) use ($now) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            })
            ->orderByDesc('priority')
            ->orderByDesc('bid')
            ->limit(10)
            ->get();

        return response()->json($ads);
    }

    // Promoted products for home or search (kept for backward compatibility)
    public function promotedForHome(Request $request)
    {
        $search = $request->query('search');
        $now = Carbon::now()->toDateTimeString();

        $ads = Ad::query()
            ->where('type', 'product')
            ->where('is_active', true)
            ->where(function ($q) use ($now) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            });

        if ($search) {
            $productIds = Product::where('status', 'active') // Only show active products
                ->whereHas('category', fn ($q) => $q->where('is_active', true))
                ->whereHas('subcategory', fn ($q) => $q->where('is_active', true))
                ->where('name', 'like', "%{$search}%")
                ->pluck('id');
            if ($productIds->isEmpty()) {
                return response()->json([], 200);
            }
            $ads->whereIn('product_id', $productIds);
        }

        $ads = $ads->orderByDesc('priority')
                   ->orderByDesc('bid')
                   ->with('product')
                   ->limit(10)
                   ->get();

        return response()->json($ads);
    }
}
