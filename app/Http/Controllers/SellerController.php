<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ProductRequest;
use App\Models\RequestMessage;
use App\Models\Product;
use App\Models\Subcategory;
use App\Models\Order;
use App\Models\SellerProfile;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Carbon;

class SellerController extends Controller
{
    private function orderBelongsToSeller(Order $order, int $sellerId): bool
    {
        return $order->orderItems()->where('seller_id', $sellerId)->exists();
    }

    /**
     * 🆕 Seller raises a new product request
     *
     * Accepts product details with images provided in one of these ways:
     * - `image` (string): A direct image URL (e.g., https://example.com/image.jpg)
    * - `image_urls` (array): Multiple image URLs for gallery
     * - `image_file` (file): A single image file upload
     * - `image_files` (array): Multiple image files for gallery
     */
   public function raiseRequest(Request $request)
    {

        // Support specifications passed either as JSON string or as an array.
        if ($request->has('specifications')) {
            $specifications = $request->input('specifications');

            if (is_string($specifications)) {
                $decodedSpecifications = json_decode($specifications, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $request->merge(['specifications' => $decodedSpecifications]);
                }
            }
        }

        $validated = $request->validate([
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
            'price' => 'required|numeric|min:0|max:99999999.99',
                'stock' => 'required|integer|min:1',
                'category_id' => 'nullable|integer|exists:categories,id',
                'subcategory_id' => 'required|integer|exists:subcategories,id',
                'image' => 'nullable|url|max:2048',
                'image_urls' => 'nullable|array|max:10',
                'image_urls.*' => 'nullable|url|max:2048',
                'image_file' => 'nullable|file|image|max:5120',
            'image_files' => 'nullable|array|max:10',
            'image_files.*' => 'file|image|max:5120',
                'specifications' => 'nullable|array',
                'specifications.*.key' => 'required_with:specifications|string|max:255',
                'specifications.*.value' => 'required_with:specifications|string|max:1000',
            ]);

        $subcategory = Subcategory::query()->find($validated['subcategory_id']);
        if (!$subcategory) {
            return response()->json(['message' => 'Invalid subcategory selected.'], 422);
        }

        $resolvedCategoryId = isset($validated['category_id']) && $validated['category_id'] !== null
            ? (int) $validated['category_id']
            : (int) $subcategory->category_id;

        if ((int) $subcategory->category_id !== $resolvedCategoryId) {
            return response()->json([
                'message' => 'The selected subcategory does not belong to the selected category.',
            ], 422);
        }

        $payload = [
            'seller_id' => Auth::id(),
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'stock' => $validated['stock'],
            'category_id' => $resolvedCategoryId,
            'subcategory_id' => $validated['subcategory_id'] ?? null,
            'specifications' => $validated['specifications'] ?? [],
            'status' => 'pending',
        ];

        // Handle image upload
        $uploadedImages = [];

        if ($request->hasFile('image_files')) {
            foreach ($request->file('image_files') as $file) {
                $uploadedImages[] = $file->store('product_requests', 'public');
            }
        }

        $urlImages = collect($validated['image_urls'] ?? [])
            ->map(fn ($url) => is_string($url) ? trim($url) : '')
            ->filter()
            ->values()
            ->all();

        if (!empty($validated['image'])) {
            array_unshift($urlImages, $validated['image']);
        }

        $urlImages = array_values(array_unique($urlImages));
        if (!empty($urlImages)) {
            $uploadedImages = array_merge($urlImages, $uploadedImages);
            $uploadedImages = array_values(array_unique($uploadedImages));
        }

        if ($request->hasFile('image_file')) {
            $path = $request->file('image_file')->store('product_requests', 'public');
            $payload['image'] = $path;
            array_unshift($uploadedImages, $path);
            $uploadedImages = array_values(array_unique($uploadedImages));
        } elseif (!empty($uploadedImages)) {
            $payload['image'] = $uploadedImages[0];
        } else {
            $payload['image'] = null;
        }

        if (!empty($uploadedImages)) {
            $existingSpecs = is_array($payload['specifications']) ? $payload['specifications'] : [];

            $existingSpecs = array_values(array_filter($existingSpecs, function ($item) {
                if (!is_array($item)) return true;
                $key = strtolower((string) ($item['key'] ?? ''));
                return !in_array($key, ['gallery_images', '__gallery_images'], true);
            }));

            $existingSpecs[] = [
                'key' => '__gallery_images',
                'value' => json_encode($uploadedImages),
            ];

            $payload['specifications'] = $existingSpecs;
        }

        $productRequest = ProductRequest::create($payload);

        return response()->json([
            'message' => 'Product request submitted successfully.',
            'request' => $productRequest
        ], 201);
    }


    /**
     * 📋 View all product requests made by the seller
     */
    public function myRequests()
    {
        $sellerId = Auth::id();
        $requests = ProductRequest::where('seller_id', $sellerId)
            ->withCount('messages')
            ->orderBy('created_at', 'desc')
            ->get()
            ->makeHidden([])  // Ensure nothing is hidden
            ->toArray();  // Convert to array to apply toArray() transformations

        return response()->json($requests);
    }

    public function myProducts()
    {
        $sellerId = Auth::id();

        $products = Product::query()
            ->where('seller_id', $sellerId)
            ->where('status', 'active')
            ->latest()
            ->with([
                'category:id,name',
                'subcategory:id,name',
            ])
            ->get();

        return response()->json($products);
    }

    /**
     * 🔍 View a single product request with messages
     */
    public function viewRequest($id)
    {
        $request = ProductRequest::where('id', $id)
            ->where('seller_id', Auth::id())
            ->with(['messages.user:id,name'])
            ->firstOrFail();

        // Convert to array to apply image URL transformations
        return response()->json($request->toArray());
    }

    /**
     * ✏️ Seller updates an existing product request
     */
    public function updateRequest(Request $request, $id)
    {
        $productRequest = ProductRequest::where('id', $id)
            ->where('seller_id', Auth::id())
            ->firstOrFail();

        if (strtolower((string) $productRequest->status) === 'approved') {
            return response()->json([
                'message' => 'Approved requests cannot be edited.',
            ], 422);
        }

        if ($request->has('specifications')) {
            $specifications = $request->input('specifications');

            if (is_string($specifications)) {
                $decodedSpecifications = json_decode($specifications, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $request->merge(['specifications' => $decodedSpecifications]);
                }
            }
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0|max:99999999.99',
            'stock' => 'required|integer|min:1',
            'category_id' => 'nullable|integer|exists:categories,id',
            'subcategory_id' => 'required|integer|exists:subcategories,id',
            'image' => 'nullable|url|max:2048',
            'image_urls' => 'nullable|array|max:10',
            'image_urls.*' => 'nullable|url|max:2048',
            'image_file' => 'nullable|file|image|max:5120',
            'image_files' => 'nullable|array|max:10',
            'image_files.*' => 'file|image|max:5120',
            'specifications' => 'nullable|array',
            'specifications.*.key' => 'required_with:specifications|string|max:255',
            'specifications.*.value' => 'required_with:specifications|string|max:1000',
        ]);

        $subcategory = Subcategory::query()->find($validated['subcategory_id']);
        if (!$subcategory) {
            return response()->json(['message' => 'Invalid subcategory selected.'], 422);
        }

        $resolvedCategoryId = isset($validated['category_id']) && $validated['category_id'] !== null
            ? (int) $validated['category_id']
            : (int) $subcategory->category_id;

        if ((int) $subcategory->category_id !== $resolvedCategoryId) {
            return response()->json([
                'message' => 'The selected subcategory does not belong to the selected category.',
            ], 422);
        }

        $payload = [
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'stock' => $validated['stock'],
            'category_id' => $resolvedCategoryId,
            'subcategory_id' => $validated['subcategory_id'] ?? null,
            'specifications' => $validated['specifications'] ?? [],
            'status' => 'pending',
        ];

        $uploadedImages = [];

        if ($request->hasFile('image_files')) {
            foreach ($request->file('image_files') as $file) {
                $uploadedImages[] = $file->store('product_requests', 'public');
            }
        }

        $urlImages = collect($validated['image_urls'] ?? [])
            ->map(fn ($url) => is_string($url) ? trim($url) : '')
            ->filter()
            ->values()
            ->all();

        if (!empty($validated['image'])) {
            array_unshift($urlImages, $validated['image']);
        }

        $urlImages = array_values(array_unique($urlImages));
        if (!empty($urlImages)) {
            $uploadedImages = array_merge($urlImages, $uploadedImages);
            $uploadedImages = array_values(array_unique($uploadedImages));
        }

        if ($request->hasFile('image_file')) {
            $path = $request->file('image_file')->store('product_requests', 'public');
            $payload['image'] = $path;
            array_unshift($uploadedImages, $path);
            $uploadedImages = array_values(array_unique($uploadedImages));
        } elseif (!empty($uploadedImages)) {
            $payload['image'] = $uploadedImages[0];
        } else {
            $existingImages = collect(array_merge(
                [$productRequest->image],
                is_array($productRequest->gallery) ? $productRequest->gallery : []
            ))
                ->filter()
                ->unique()
                ->values()
                ->all();

            $uploadedImages = $existingImages;
            $payload['image'] = !empty($uploadedImages) ? $uploadedImages[0] : null;
        }

        if (!empty($uploadedImages)) {
            $existingSpecs = is_array($payload['specifications']) ? $payload['specifications'] : [];

            $existingSpecs = array_values(array_filter($existingSpecs, function ($item) {
                if (!is_array($item)) return true;
                $key = strtolower((string) ($item['key'] ?? ''));
                return !in_array($key, ['gallery_images', '__gallery_images'], true);
            }));

            $existingSpecs[] = [
                'key' => '__gallery_images',
                'value' => json_encode($uploadedImages),
            ];

            $payload['specifications'] = $existingSpecs;
        }

        $productRequest->update($payload);

        return response()->json([
            'message' => 'Product request updated successfully.',
            'request' => $productRequest->fresh()->toArray(),
        ]);
    }

    /**
     * 🗑️ Seller deletes own product request
     */
    public function deleteRequest($id)
    {
        $productRequest = ProductRequest::where('id', $id)
            ->where('seller_id', Auth::id())
            ->firstOrFail();

        if (strtolower((string) $productRequest->status) === 'approved' || !empty($productRequest->product_id)) {
            return response()->json([
                'message' => 'Approved requests cannot be deleted.',
            ], 422);
        }

        $productRequest->messages()->delete();
        $productRequest->delete();

        return response()->json([
            'message' => 'Product request deleted successfully.',
        ]);
    }

    /**
     * 💬 Send a message to the admin regarding a request
     */
    public function sendMessage(Request $request, $id)
    {
        $validated = $request->validate([
            'comment' => 'required|string|max:2000',
        ]);

        $productRequest = ProductRequest::where('id', $id)
            ->where('seller_id', Auth::id())
            ->firstOrFail();

        $message = RequestMessage::create([
            'request_id' => $productRequest->id,
            'user_id' => Auth::id(),
            'comment' => $validated['comment'],
        ]);

        return response()->json([
            'message' => 'Message sent successfully.',
            'data' => $message
        ], 201);
    }

    /**
     * ⚙️ Admin updates status of a request (approve/reject)
     * This should later be moved to an AdminController
     */
    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:approved,rejected,pending',
            'admin_comment' => 'nullable|string',
        ]);

        $productRequest = ProductRequest::findOrFail($id);
        $productRequest->update($validated);

        // ✅ If approved, add it to the main products table
        if ($validated['status'] === 'approved') {
            DB::transaction(function () use ($productRequest) {
                Product::create([
                    'seller_id' => $productRequest->seller_id,
                    'name' => $productRequest->name,
                    'image' => $productRequest->image,
                    'description' => $productRequest->description,
                    'price' => $productRequest->price,
                    'stock' => $productRequest->stock,
                    'category_id' => $productRequest->category_id,
                    'subcategory_id' => $productRequest->subcategory_id,
                    'specifications' => $productRequest->specifications,
                ]);
            });
        }

        return response()->json([
            'message' => 'Product request updated successfully.',
            'request' => $productRequest
        ]);
    }

    public function getProfile()
    {
        $seller = SellerProfile::where('user_id', Auth::id())->first();

        if (!$seller) {
            // Create default blank profile if not exists
            $seller = SellerProfile::create([
                'user_id' => Auth::id(),
                'store_name' => '',
                'seller_name' => Auth::user()->name,
            ]);
        }

        $seller->email = Auth::user()->email;

        return response()->json($seller);
    }

    public function updateProfile(Request $request)
    {
        $seller = SellerProfile::where('user_id', Auth::id())->firstOrFail();

        if ($request->exists('phone')) {
            $phone = $request->input('phone');
            $request->merge([
                'phone' => $phone === null ? null : (string) $phone,
            ]);
        }

        $data = $request->validate([
            'store_name' => 'sometimes|string|max:255',
            'seller_name' => 'sometimes|string|max:255',
            'phone' => 'nullable|string|max:20',
            'gst_number' => 'nullable|string|max:64',
            'address' => 'nullable|string|max:1000',
            'description' => 'nullable|string|max:4000',
        ]);

        if ($request->hasFile('store_logo')) {
            if ($seller->store_logo) {
                Storage::delete('public/' . $seller->store_logo);
            }
            $path = $request->file('store_logo')->store('seller_logos', 'public');
            $data['store_logo'] = $path;
        }

        $seller->update($data);

        return response()->json(['message' => 'Profile updated successfully']);
    }

    public function getOrders() {
        $sellerId = auth()->id();

        // Use order_items table to efficiently query seller's orders
        $orders = Order::query()
            ->whereHas('orderItems', function ($query) use ($sellerId) {
                $query->where('seller_id', $sellerId);
            })
            ->with([
                'user:id,name,email,phone',
                'orderItems' => function ($query) use ($sellerId) {
                    // Only load items belonging to this seller
                    $query->where('seller_id', $sellerId);
                }
            ])
            ->orderBy('created_at', 'desc')
            ->paginate(20); // Add pagination for scalability

        // Calculate seller_total per order
        $orders->getCollection()->transform(function ($order) {
            $order->items_details = $order->orderItems;
            $order->seller_total = $order->orderItems->sum(function ($item) {
                return $item->price * $item->quantity;
            });
            unset($order->orderItems); // Remove to avoid duplication
            return $order;
        });

        // Return with 'orders' key for backward compatibility with tests
        return response()->json([
            'orders' => $orders->items(),
            'pagination' => [
                'total' => $orders->total(),
                'per_page' => $orders->perPage(),
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
            ]
        ]);
    }


    public function updateOrderStatus(Request $request, $id) {
        $validated = $request->validate([
            'status' => 'required|in:pending,processing,shipped,delivered,cancelled',
        ]);

        $sellerId = auth()->id();

        $order = Order::findOrFail($id);

        if (! $this->orderBelongsToSeller($order, $sellerId)) {
            return response()->json(['message' => 'You are not allowed to update this order.'], 403);
        }

        $status = $validated['status'];

        $order->status = $status;

        if ($status === 'processing') {
            $order->seller_approval_status = 'approved';
            $order->seller_approved_at = $order->seller_approved_at ?: Carbon::now();
            $order->processing_at = $order->processing_at ?: Carbon::now();
        }

        if ($status === 'shipped') {
            $order->seller_approval_status = 'approved';
            $order->seller_approved_at = $order->seller_approved_at ?: Carbon::now();
            $order->processing_at = $order->processing_at ?: Carbon::now()->subHours(2);
            $order->shipped_at = $order->shipped_at ?: Carbon::now();
            $order->estimated_delivery = $order->estimated_delivery ?: Carbon::now()->addDays(3);
            $order->tracking_number = $order->tracking_number ?: Order::generateTrackingNumber($order->id);
        }

        if ($status === 'delivered') {
            $order->seller_approval_status = 'approved';
            $order->seller_approved_at = $order->seller_approved_at ?: Carbon::now()->subDays(2);
            $order->processing_at = $order->processing_at ?: Carbon::now()->subDays(2);
            $order->shipped_at = $order->shipped_at ?: Carbon::now()->subDay();
            $order->out_for_delivery_at = $order->out_for_delivery_at ?: Carbon::now()->subHours(4);
            $order->delivered_at = Carbon::now();
            $order->estimated_delivery = $order->estimated_delivery ?: Carbon::now();
            $order->tracking_number = $order->tracking_number ?: Order::generateTrackingNumber($order->id);

            if (strtolower((string) $order->payment_method) === 'cod' && strtolower((string) $order->payment_status) === 'pending') {
                $order->payment_status = 'paid';
            }
        }

        if ($status === 'cancelled') {
            $order->estimated_delivery = null;
        }

        $order->save();

        return response()->json(['message' => 'Order status updated successfully.']);
    }

    public function earnings() {
        $sellerId = auth()->id();

        // Use SQL aggregation for efficient calculation
        $earnings = DB::table('order_items')
            ->where('seller_id', $sellerId)
            ->select(
                DB::raw('SUM(price * quantity) as total_earnings'),
                DB::raw('COUNT(DISTINCT order_id) as total_orders')
            )
            ->first();

        $totalEarnings = $earnings->total_earnings ?? 0;
        $totalOrders = $earnings->total_orders ?? 0;

        // Get recent orders with pagination
        $recentOrders = Order::query()
            ->whereHas('orderItems', function ($query) use ($sellerId) {
                $query->where('seller_id', $sellerId);
            })
            ->with([
                'user:id,name,email',
                'orderItems' => function ($query) use ($sellerId) {
                    $query->where('seller_id', $sellerId);
                }
            ])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($order) {
                $order->items_details = $order->orderItems;
                unset($order->orderItems);
                return $order;
            })
            ->values();

        return response()->json([
            'totalEarnings' => $totalEarnings,
            'totalOrders' => $totalOrders,
            'recentOrders' => $recentOrders,
        ]);
    }

    /**
     * 📋 User applies for seller status (creates seller application)
     * Only users (role='user') who are not already sellers can apply
     */
    public function applySeller(Request $request)
    {
        $user = auth()->user();

        // Only users (not already sellers/admins) can apply
        if ($user->role !== 'user') {
            return response()->json([
                'message' => 'Only users with role "user" can apply for seller status.'
            ], 403);
        }

        // Check if already approved or pending
        if ($user->is_seller_approved) {
            return response()->json([
                'message' => 'You are already an approved seller.'
            ], 409);
        }

        if ($user->seller_applied_at && !$user->seller_rejected_at) {
            return response()->json([
                'message' => 'Your seller application is already pending. Please wait for admin review.'
            ], 409);
        }

        // Validate seller profile details
        $validated = $request->validate([
            'store_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'gst_number' => 'nullable|string|max:64',
            'address' => 'nullable|string|max:1000',
            'description' => 'nullable|string|max:4000',
        ]);

        // Update user application status
        $user->update([
            'seller_applied_at' => now(),
            'seller_rejected_at' => null,
            'seller_rejection_reason' => null,
        ]);

        // Create or update seller profile with validated info
        SellerProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'store_name' => $validated['store_name'],
                'seller_name' => $user->name,
                'phone' => $validated['phone'],
                'gst_number' => $validated['gst_number'] ?? null,
                'address' => $validated['address'] ?? null,
                'description' => $validated['description'] ?? null,
            ]
        );

        return response()->json([
            'message' => 'Seller application submitted successfully. Please wait for admin approval.',
            'status' => 'pending'
        ], 201);
    }

    /**
     * 📊 Check current seller application status
     * Returns: pending, approved, rejected, or null (not applied)
     */
    public function checkApplicationStatus()
    {
        $user = auth()->user();

        // Already approved
        if ($user->is_seller_approved) {
            return response()->json([
                'status' => 'approved',
                'message' => 'You are an approved seller.',
                'user_id' => $user->id,
                'approved_at' => $user->updated_at,
            ], 200);
        }

        // Pending application
        if ($user->seller_applied_at && !$user->seller_rejected_at) {
            return response()->json([
                'status' => 'pending',
                'message' => 'Your seller application is under review.',
                'applied_at' => $user->seller_applied_at,
                'user_id' => $user->id,
            ], 200);
        }

        // Rejected application
        if ($user->seller_rejected_at) {
            return response()->json([
                'status' => 'rejected',
                'message' => 'Your seller application was not approved.',
                'rejection_reason' => $user->seller_rejection_reason,
                'rejected_at' => $user->seller_rejected_at,
                'user_id' => $user->id,
            ], 200);
        }

        // No application yet
        return response()->json([
            'status' => null,
            'message' => 'You have not applied for seller status yet.',
            'user_id' => $user->id,
        ], 200);
    }

    /**
     * 🔄 Reapply for seller status after rejection
     * Only users with rejected status (seller_rejected_at is set) can reapply
     */
    public function reapplySeller(Request $request)
    {
        $user = auth()->user();

        // Check if user already approved
        if ($user->is_seller_approved) {
            return response()->json([
                'message' => 'You are already an approved seller.'
            ], 409);
        }

        // Check if user has pending application (not rejected)
        if ($user->seller_applied_at && !$user->seller_rejected_at) {
            return response()->json([
                'message' => 'Your seller application is still pending. Please wait for admin review.'
            ], 409);
        }

        // Check if user has been rejected before
        if (!$user->seller_rejected_at) {
            return response()->json([
                'message' => 'You have not applied for seller status yet. Use /seller/apply instead.'
            ], 409);
        }

        // Validate seller profile details
        $validated = $request->validate([
            'store_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'gst_number' => 'nullable|string|max:64',
            'address' => 'nullable|string|max:1000',
            'description' => 'nullable|string|max:4000',
        ]);

        // Clear rejection and resubmit
        $user->update([
            'seller_applied_at' => now(),
            'seller_rejected_at' => null,
            'seller_rejection_reason' => null,
        ]);

        // Update seller profile with new details
        SellerProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'store_name' => $validated['store_name'],
                'seller_name' => $user->name,
                'phone' => $validated['phone'],
                'gst_number' => $validated['gst_number'] ?? null,
                'address' => $validated['address'] ?? null,
                'description' => $validated['description'] ?? null,
            ]
        );

        return response()->json([
            'message' => 'Seller application resubmitted successfully. Please wait for admin review.',
            'status' => 'pending'
        ], 201);
    }

}
