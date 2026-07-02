<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CouponController extends Controller
{
    /**
     * Validate coupon for checkout
     * POST /api/coupons/validate
     */
    public function validateCoupon(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50',
            'order_total' => 'required|numeric|min:0',
            'items' => 'array',
            'items.*.category_id' => 'nullable|integer',
            'items.*.seller_id' => 'nullable|integer',
        ]);

        $normalizedCode = strtoupper(trim((string) $validated['code']));
        $coupon = Coupon::where('code', $normalizedCode)->first();

        if (!$coupon) {
            return response()->json(['message' => 'Coupon not found'], 404);
        }

        $user = Auth::user();
        $validation = $coupon->validate($user, $validated['items'] ?? [], $validated['order_total']);

        if (!$validation['valid']) {
            return response()->json([
                'valid' => false,
                'message' => $validation['error'],
            ], 400);
        }

        return response()->json([
            'valid' => true,
            'code' => $coupon->code,
            'discount_type' => $coupon->discount_type,
            'discount_value' => $coupon->discount_value,
            'discount_amount' => $validation['discount'],
            'final_total' => $validated['order_total'] - $validation['discount'],
        ]);
    }

    /**
     * List available coupons
     * GET /api/coupons
     */
    public function index()
    {
        $coupons = Coupon::active()
            ->valid()
            ->select('code', 'description', 'discount_type', 'discount_value', 'minimum_purchase')
            ->get();

        return response()->json($coupons);
    }
}
