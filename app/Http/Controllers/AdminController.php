<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

use App\Models\User;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\Order;
use App\Models\ProductRequest;
use Illuminate\Support\Facades\Mail;
use App\Mail\SellerApplicationApprovedMail;
use App\Mail\SellerApplicationRejectedMail;
use App\Models\Subcategory;
use App\Models\FraudFlag;
use App\Models\AuditLog;

class AdminController extends Controller
{
    /* ===================== DASHBOARD ===================== */

    public function dashboardStats()
    {
        return response()->json([
            'total_users'    => User::count(),
            'total_products' => Product::count(),
            'total_orders'   => Order::count(),
            'total_revenue'  => Order::sum('total_amount'),
        ]);
    }

    /* ===================== USERS ===================== */

    public function listUsers()
    {
        return User::select(
            'id','name','email','phone','role',
            'gender','dob','country','state','city','postal_code','address',
            'is_main_admin','is_banned','banned_at','created_at'
        )->with('sellerProfile')->get();
    }

    public function viewUser($id)
    {
        $user = User::with('sellerProfile')->findOrFail($id);
        return response()->json($user);
    }

    public function updateUser(Request $request, $id)
    {
        $user = User::findOrFail($id);

        if ($request->exists('phone')) {
            $phone = $request->input('phone');
            $request->merge([
                'phone' => $phone === null ? null : (string) $phone,
            ]);
        }

        $data = $request->validate([
            'name'   => 'sometimes|string|max:255',
            'email'  => 'sometimes|email|unique:users,email,' . $id,
            'phone'  => 'nullable|string|max:20',
            'role'   => 'sometimes|in:user,admin,seller',
            'gender' => 'nullable|in:male,female,other',
            'dob' => 'nullable|date',
            'country' => 'nullable|string|max:120',
            'state' => 'nullable|string|max:120',
            'city' => 'nullable|string|max:120',
            'postal_code' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:1000',
        ]);

        $user->update($data);

        return response()->json([
            'message' => 'User updated successfully',
            'user'    => $user,
        ]);
    }

    public function deleteUser($id)
    {
        $user = User::findOrFail($id);

        // Prevent deleting main admin accounts.
        if ((bool) $user->is_main_admin) {
            return response()->json(['message' => 'Main admin account cannot be deleted.'], 422);
        }

        // Prevent deleting your own account from this endpoint.
        if ((int) auth()->id() === (int) $user->id) {
            return response()->json(['message' => 'You cannot delete your own account.'], 422);
        }

        $user->delete();

        return response()->json(['message' => 'User deleted']);
    }

    public function banUser($id)
    {
        $user = User::findOrFail($id);

        $user->update([
            'is_banned' => true,
            'banned_at' => Carbon::now(),
        ]);

        return response()->json(['message' => 'User banned']);
    }

    public function unbanUser($id)
    {
        $user = User::findOrFail($id);

        $user->update([
            'is_banned' => false,
            'banned_at' => null,
        ]);

        return response()->json(['message' => 'User unbanned']);
    }

    /* ===================== ORDERS ===================== */

    public function listOrders()
    {
        return Order::with('user:id,name,email,phone')
            ->latest()
            ->get();
    }

    public function viewOrder($id)
    {
        $order = Order::with('user')->findOrFail($id);
        $order->items_details = $order->enrichedItems();
        return $order;
    }

    public function updateOrderStatus(Request $request, $id)
    {
        $data = $request->validate([
            'status' => 'required|in:pending,processing,shipped,delivered,cancelled',
        ]);

        $order = Order::findOrFail($id);
        $status = $data['status'];

        $payload = ['status' => $status];

        if ($status === 'processing') {
            $payload['seller_approval_status'] = 'approved';
            $payload['seller_approved_at'] = $order->seller_approved_at ?: now();
            $payload['processing_at'] = $order->processing_at ?: now();
        }

        if ($status === 'shipped') {
            $payload['seller_approval_status'] = 'approved';
            $payload['seller_approved_at'] = $order->seller_approved_at ?: now();
            $payload['processing_at'] = $order->processing_at ?: now()->subHours(3);
            $payload['shipped_at'] = $order->shipped_at ?: now();
            $payload['estimated_delivery'] = $order->estimated_delivery ?: now()->addDays(3);
            $payload['tracking_number'] = $order->tracking_number ?: Order::generateTrackingNumber($order->id);
        }

        if ($status === 'delivered') {
            $payload['seller_approval_status'] = 'approved';
            $payload['seller_approved_at'] = $order->seller_approved_at ?: now()->subDays(2);
            $payload['processing_at'] = $order->processing_at ?: now()->subDays(2);
            $payload['shipped_at'] = $order->shipped_at ?: now()->subDay();
            $payload['out_for_delivery_at'] = $order->out_for_delivery_at ?: now()->subHours(5);
            $payload['delivered_at'] = now();
            $payload['estimated_delivery'] = $order->estimated_delivery ?: now();
            $payload['tracking_number'] = $order->tracking_number ?: Order::generateTrackingNumber($order->id);

            if (strtolower((string) $order->payment_method) === 'cod' && strtolower((string) $order->payment_status) === 'pending') {
                $payload['payment_status'] = 'paid';
            }
        }

        if ($status === 'cancelled') {
            $payload['estimated_delivery'] = null;
        }

        $order->update($payload);

        return response()->json(['message' => 'Order updated']);
    }

    public function deleteOrder($id)
    {
        Order::findOrFail($id)->delete();
        return response()->json(['message' => 'Order deleted']);
    }

    /* ===================== PRODUCTS ===================== */

    public function index()
    {
        return Product::latest()->paginate(20);
    }

    public function show($id)
    {
        return Product::findOrFail($id);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'           => 'required|string|max:255',
            'image'          => 'required|string',
            'description'    => 'nullable|string',
            'price'          => 'required|numeric|min:0|max:99999999.99',
            'stock'          => 'required|integer|min:0',
            'category_id'    => 'required|integer|exists:categories,id',
            'subcategory_id' => 'required|integer|exists:subcategories,id',
            'specifications' => 'nullable|array',
        ]);

        $subcategory = Subcategory::query()->find($data['subcategory_id']);
        if (!$subcategory || (int) $subcategory->category_id !== (int) $data['category_id']) {
            return response()->json([
                'message' => 'The selected subcategory does not belong to the selected category.',
            ], 422);
        }

        $data['source'] = 'admin';

        return response()->json([
            'product' => Product::create($data),
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $data = $request->validate([
            'name'           => 'sometimes|string|max:255',
            'image'          => 'sometimes|string',
            'description'    => 'nullable|string',
            'price'          => 'sometimes|numeric|min:0|max:99999999.99',
            'stock'          => 'sometimes|integer|min:0',
            'category_id'    => 'sometimes|integer|exists:categories,id',
            'subcategory_id' => 'sometimes|integer|exists:subcategories,id',
            'specifications' => 'nullable|array',
            'status'         => 'sometimes|in:active,inactive',
        ]);

        $resolvedCategoryId = array_key_exists('category_id', $data)
            ? (int) $data['category_id']
            : (int) $product->category_id;
        $resolvedSubcategoryId = array_key_exists('subcategory_id', $data)
            ? (int) $data['subcategory_id']
            : (int) $product->subcategory_id;

        if ($resolvedSubcategoryId) {
            $subcategory = Subcategory::query()->find($resolvedSubcategoryId);
            if (!$subcategory || (int) $subcategory->category_id !== $resolvedCategoryId) {
                return response()->json([
                    'message' => 'The selected subcategory does not belong to the selected category.',
                ], 422);
            }
        }

        $product->update($data);

        return response()->json(['message' => 'Product updated']);
    }

    /* ===================== SELLER PRODUCT REQUESTS ===================== */
    public function sellerProductRequests()
    {
        $requests = ProductRequest::with([
                'seller:id,name,email',
                'seller.sellerProfile',
                'product:id,name'
            ])
            ->latest()
            ->get();

        return response()->json($requests);
    }


    public function destroy($id)
    {
        Product::findOrFail($id)->delete();
        return response()->json(['message' => 'Product deleted']);
    }

    /* ===================== PRODUCT REQUEST APPROVAL ===================== */

    public function updateRequestStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status'        => 'required|in:approved,rejected',
            'admin_comment' => 'nullable|string',
            'category_id'    => 'nullable|integer|exists:categories,id',
            'subcategory_id' => 'nullable|integer|exists:subcategories,id',
        ]);

        // Validate subcategory belongs to the given category if both supplied
        if (!empty($validated['category_id']) && !empty($validated['subcategory_id'])) {
            $sub = \App\Models\Subcategory::find($validated['subcategory_id']);
            if (!$sub || (int) $sub->category_id !== (int) $validated['category_id']) {
                return response()->json(['message' => 'The selected subcategory does not belong to the selected category.'], 422);
            }
        }

        $productRequest = ProductRequest::findOrFail($id);

        $categoryOverride    = !empty($validated['category_id'])    ? (int) $validated['category_id']    : null;
        $subcategoryOverride = !empty($validated['subcategory_id']) ? (int) $validated['subcategory_id'] : null;

        DB::transaction(function () use ($productRequest, $validated, $categoryOverride, $subcategoryOverride) {

            // Update request first (only persist status + comment, not the override ids)
            $productRequest->update([
                'status'        => $validated['status'],
                'admin_comment' => $validated['admin_comment'] ?? $productRequest->admin_comment,
            ]);

            // Only act on approval
            if ($validated['status'] !== 'approved') {
                return;
            }

            $resolvedCategoryId    = $categoryOverride    ?? $productRequest->category_id;
            $resolvedSubcategoryId = $subcategoryOverride ?? $productRequest->subcategory_id;

            // If product already exists → update it
            if ($productRequest->product_id) {

                Product::where('id', $productRequest->product_id)->update([
                    'name'           => $productRequest->name,
                    'image'          => $productRequest->image,
                    'description'    => $productRequest->description,
                    'price'          => $productRequest->price,
                    'stock'          => $productRequest->stock,
                    'category_id'    => $resolvedCategoryId,
                    'subcategory_id' => $resolvedSubcategoryId,
                    'specifications' => $productRequest->specifications,
                ]);

                return;
            }

            // Create product only once
            $product = Product::create([
                'name'           => $productRequest->name,
                'image'          => $productRequest->image,
                'description'    => $productRequest->description,
                'price'          => $productRequest->price,
                'stock'          => $productRequest->stock,
                'category_id'    => $resolvedCategoryId,
                'subcategory_id' => $resolvedSubcategoryId,
                'specifications' => $productRequest->specifications,
                'seller_id'      => $productRequest->seller_id,
                'source'         => 'seller',
                'status'         => 'active',
            ]);

            $productRequest->update([
                'product_id' => $product->id,
            ]);
        });

        return response()->json([
            'message' => 'Product request processed successfully',
        ]);
    }

    /* ===================== SELLER APPLICATIONS ===================== */

    /**
     * 📋 List all pending seller applications
     */
    public function listSellerApplications()
    {
        $applications = User::where('seller_applied_at', '!=', null)
            ->where(function ($query) {
                $query->where('seller_rejected_at', null)
                    ->orWhereDate('seller_rejected_at', '>', now()->subDays(30)); // Show recent rejections too
            })
            ->select(
                'id', 'name', 'email', 'phone',
                'is_seller_approved', 'seller_applied_at', 'seller_rejected_at',
                'seller_rejection_reason', 'created_at'
            )
            ->with('sellerProfile')
            ->orderBy('seller_applied_at', 'desc')
            ->get();

        return response()->json($applications);
    }

    /**
     * ✅ Admin approves a seller application
     */
    public function approveSeller(Request $request, $id)
    {
        $user = User::findOrFail($id);

        // Verify they have a pending application
        if (!$user->seller_applied_at || $user->is_seller_approved) {
            return response()->json([
                'message' => 'User does not have a pending seller application.'
            ], 409);
        }

        // Approve the seller
        $user->update([
            'role' => 'seller',
            'is_seller_approved' => true,
            'seller_rejected_at' => null,
            'seller_rejection_reason' => null,
        ]);

        // Send approval email
        try {
            Mail::to($user->email)->send(new SellerApplicationApprovedMail($user));
        } catch (\Exception $e) {
            \Log::error('Failed to send seller approval email: ' . $e->getMessage());
        }

        return response()->json([
            'message' => 'Seller application approved successfully.',
            'user' => $user
        ], 200);
    }

    /**
     * ❌ Admin rejects a seller application
     */
    public function rejectSeller(Request $request, $id)
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:2000',
        ]);

        $user = User::findOrFail($id);

        // Verify they have a pending application
        if (!$user->seller_applied_at || $user->is_seller_approved) {
            return response()->json([
                'message' => 'User does not have a pending seller application.'
            ], 409);
        }

        // Reject the application
        $user->update([
            'seller_rejected_at' => now(),
            'seller_rejection_reason' => $validated['reason'],
        ]);

        // Send rejection email
        try {
            Mail::to($user->email)->send(new SellerApplicationRejectedMail($user, $validated['reason']));
        } catch (\Exception $e) {
            \Log::error('Failed to send seller rejection email: ' . $e->getMessage());
        }

        return response()->json([
            'message' => 'Seller application rejected.',
            'user' => $user
        ], 200);
    }

    /* ===================== COUPONS ===================== */

    public function listCoupons()
    {
        return Coupon::query()
            ->with('creator:id,name,email')
            ->latest()
            ->get();
    }

    public function createCoupon(Request $request)
    {
        $data = $this->validateCouponPayload($request);
        $data['created_by'] = auth()->id();

        $coupon = Coupon::create($data)->load('creator:id,name,email');

        return response()->json([
            'message' => 'Coupon created successfully.',
            'coupon' => $coupon,
        ], 201);
    }

    public function updateCoupon(Request $request, $id)
    {
        $coupon = Coupon::findOrFail($id);
        $data = $this->validateCouponPayload($request, $coupon->id);

        $coupon->update($data);

        return response()->json([
            'message' => 'Coupon updated successfully.',
            'coupon' => $coupon->load('creator:id,name,email'),
        ]);
    }

    public function deleteCoupon($id)
    {
        $coupon = Coupon::findOrFail($id);
        $coupon->delete();

        return response()->json(['message' => 'Coupon deleted successfully.']);
    }

    /* ===================== FRAUD FLAGS ===================== */

    public function listFraudFlags(Request $request)
    {
        $validated = $request->validate([
            'status' => 'nullable|in:flagged,under_review,verified_safe,verified_fraud',
            'risk_level' => 'nullable|in:low,medium,high,critical',
            'entity_type' => 'nullable|string|max:120',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $perPage = (int) ($validated['per_page'] ?? 20);

        $query = FraudFlag::query()
            ->with('reviewer:id,name,email')
            ->latest();

        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (!empty($validated['risk_level'])) {
            $query->where('risk_level', $validated['risk_level']);
        }

        if (!empty($validated['entity_type'])) {
            $query->where('entity_type', $validated['entity_type']);
        }

        return response()->json($query->paginate($perPage));
    }

    public function viewFraudFlag($id)
    {
        $flag = FraudFlag::with('reviewer:id,name,email')->findOrFail($id);
        return response()->json($flag);
    }

    public function reviewFraudFlag(Request $request, $id)
    {
        $data = $request->validate([
            'status' => 'required|in:under_review,verified_safe,verified_fraud',
            'admin_notes' => 'nullable|string|max:5000',
            'action' => 'nullable|in:none,hold,block,require_verification',
        ]);

        $flag = FraudFlag::findOrFail($id);

        $payload = [
            'status' => $data['status'],
            'admin_notes' => $data['admin_notes'] ?? $flag->admin_notes,
            'action' => $data['action'] ?? $flag->action,
        ];

        if (in_array($data['status'], ['verified_safe', 'verified_fraud'], true)) {
            $payload['reviewed_at'] = now();
            $payload['reviewed_by'] = auth()->id();
        }

        $flag->update($payload);

        return response()->json([
            'message' => 'Fraud flag reviewed successfully.',
            'fraud_flag' => $flag->fresh()->load('reviewer:id,name,email'),
        ]);
    }

    /* ===================== AUDIT LOGS ===================== */

    public function auditLogs(Request $request)
    {
        $validated = $request->validate([
            'status' => 'nullable|in:success,failed,warning',
            'action' => 'nullable|string|max:120',
            'entity_type' => 'nullable|string|max:120',
            'user_id' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $perPage = (int) ($validated['per_page'] ?? 20);

        $query = AuditLog::query()
            ->with('user:id,name,email')
            ->latest();

        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (!empty($validated['action'])) {
            $query->where('action', $validated['action']);
        }

        if (!empty($validated['entity_type'])) {
            $query->where('entity_type', $validated['entity_type']);
        }

        if (!empty($validated['user_id'])) {
            $query->where('user_id', (int) $validated['user_id']);
        }

        return response()->json($query->paginate($perPage));
    }

    private function validateCouponPayload(Request $request, ?int $couponId = null): array
    {
        $data = $request->validate([
            'code' => 'required|string|max:50|unique:coupons,code,' . ($couponId ?? 'NULL') . ',id',
            'description' => 'nullable|string|max:5000',
            'discount_type' => 'required|in:percentage,fixed',
            'discount_value' => 'required|numeric|min:0.01|max:99999999.99',
            'max_discount' => 'nullable|numeric|min:0|max:99999999.99',
            'usage_limit' => 'nullable|integer|min:1|max:1000000',
            'usage_per_customer' => 'required|integer|min:1|max:1000000',
            'valid_from' => 'nullable|date',
            'valid_until' => 'nullable|date|after_or_equal:valid_from',
            'minimum_purchase' => 'nullable|numeric|min:0|max:99999999.99',
            'applicable_categories' => 'nullable',
            'applicable_sellers' => 'nullable',
            'for_first_purchase_only' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        $data['code'] = strtoupper(trim((string) $data['code']));
        $data['applicable_categories'] = $this->normalizeCouponConstraint($data['applicable_categories'] ?? null);
        $data['applicable_sellers'] = $this->normalizeCouponConstraint($data['applicable_sellers'] ?? null);
        $data['for_first_purchase_only'] = (bool) ($data['for_first_purchase_only'] ?? false);
        $data['is_active'] = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true;

        return $data;
    }

    private function normalizeCouponConstraint($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $value = $decoded;
            } else {
                $value = array_map('trim', explode(',', $value));
            }
        }

        $normalized = collect(is_array($value) ? $value : [])
            ->filter(fn ($item) => $item !== null && $item !== '')
            ->map(fn ($item) => (int) $item)
            ->filter(fn ($item) => $item > 0)
            ->unique()
            ->values()
            ->all();

        return empty($normalized) ? null : json_encode($normalized);
    }
}
