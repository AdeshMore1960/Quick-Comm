<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Product;
use App\Models\Review;

class ReviewController extends Controller
{
    /**
     * GET /products/{id}/reviews
     * Public – returns all reviews for active products only.
     */
    public function index($productId)
    {
        // Verify product exists and is active
        Product::where('status', 'active')->findOrFail($productId);

        $reviews = Review::where('product_id', $productId)
            ->with('user:id,name')
            ->latest()
            ->get()
            ->map(fn ($r) => [
                'id'         => $r->id,
                'rating'     => $r->rating,
                'comment'    => $r->comment,
                'created_at' => $r->created_at,
                'user'       => ['name' => $r->user?->name ?? 'Anonymous'],
            ]);

        $avg = $reviews->avg('rating');

        return response()->json([
            'reviews'        => $reviews,
            'average_rating' => $avg ? round($avg, 1) : null,
            'total'          => $reviews->count(),
        ]);
    }

    /**
     * POST /products/{id}/reviews
     * Authenticated – submit or update own review.
     */
    public function store(Request $request, $productId)
    {
        Product::findOrFail($productId);

        $validated = $request->validate([
            'rating'  => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:2000',
        ]);

        $review = Review::updateOrCreate(
            ['product_id' => $productId, 'user_id' => Auth::id()],
            ['rating' => $validated['rating'], 'comment' => $validated['comment'] ?? null]
        );

        // Recompute and persist average on the product so admin sees live data.
        $avg = Review::where('product_id', $productId)->avg('rating');
        Product::where('id', $productId)->update(['rating' => round($avg, 2)]);

        return response()->json([
            'message' => 'Review submitted successfully.',
            'review'  => $review,
            'average_rating' => round($avg, 1),
        ], 201);
    }

    /**
     * DELETE /products/{id}/reviews
     * Authenticated – delete own review.
     */
    public function destroy($productId)
    {
        $review = Review::where('product_id', $productId)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $review->delete();

        $avg = Review::where('product_id', $productId)->avg('rating');
        Product::where('id', $productId)->update(['rating' => $avg ? round($avg, 2) : 0]);

        return response()->json(['message' => 'Review deleted.']);
    }
}
