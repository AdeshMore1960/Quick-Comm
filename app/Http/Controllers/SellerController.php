<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ProductRequest;
use App\Models\RequestMessage;
use App\Models\Product;
use App\Models\SellerProfile;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SellerController extends Controller
{
    /**
     * 🆕 Seller raises a new product request
     */
   public function raiseRequest(Request $request)
    {

        // Decode specifications JSON if present
        if ($request->has('specifications')) {
            $request->merge([
                'specifications' => json_decode($request->input('specifications'), true)
            ]);
        }

        $validated = $request->validate([
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
                'price' => 'required|numeric|min:0',
                'stock' => 'required|integer|min:1',
                'category_id' => 'nullable|integer',
                'subcategory_id' => 'required|integer',
                'image' => 'nullable|url',
                'image_file' => 'nullable|file|image|max:5120',
                'specifications' => 'nullable|array',
                'specifications.*.key' => 'required_with:specifications|string|max:255',
                'specifications.*.value' => 'required_with:specifications|string|max:1000',
            ]);
            
        $payload = [
            'seller_id' => Auth::id(),
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'stock' => $validated['stock'],
            'category_id' => $validated['category_id'] ?? null,
            'subcategory_id' => $validated['subcategory_id'] ?? null,
            'specifications' => $validated['specifications'] ?? [],
            'status' => 'pending',
        ];

        // Handle image upload
        if ($request->hasFile('image_file')) {
            $path = $request->file('image_file')->store('product_requests', 'public');
            $payload['image'] = $path;
        } elseif (!empty($validated['image'])) {
            $payload['image'] = $validated['image'];
        } else {
            $payload['image'] = null;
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
            ->get();

        return response()->json($requests);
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

        return response()->json($request);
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

        $data = $request->only([
            'store_name', 'seller_name', 'phone',
            'gst_number', 'address', 'description'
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
        // FIX: use the user ID, not sellerProfile id
        $sellerId = auth()->id();

        $orders = Order::whereHas('items.product', function ($q) use ($sellerId) {
                $q->where('seller_id', $sellerId);
            })
            ->with(['items.product', 'user'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json(['orders' => $orders]);
    }


    public function updateOrderStatus(Request $request, $id) {
        $order = Order::findOrFail($id);
        $order->status = $request->status;
        $order->save();
        return response()->json(['message' => 'Order status updated successfully.']);
    }

    public function earnings() {
        $sellerId = auth()->id();

        // Get orders where seller's products were sold
        $orders = Order::whereHas('items.product', fn($q) => $q->where('seller_id', $sellerId))
                    ->with(['items.product', 'user'])
                    ->orderBy('created_at', 'desc')
                    ->get();

        $totalEarnings = $orders->sum(fn($o) => $o->total_amount);
        $totalOrders = $orders->count();
        $recentOrders = $orders->take(10);

        return response()->json([
            'totalEarnings' => $totalEarnings,
            'totalOrders' => $totalOrders,
            'recentOrders' => $recentOrders,
        ]);
    }

}
