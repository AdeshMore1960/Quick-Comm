<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

use App\Models\User;
use App\Models\Product;
use App\Models\Order;
use App\Models\ProductRequest;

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
            'is_banned','banned_at','created_at'
        )->get();
    }

    public function viewUser($id)
    {
        return response()->json(User::findOrFail($id));
    }

    public function updateUser(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $data = $request->validate([
            'name'   => 'sometimes|string|max:255',
            'email'  => 'sometimes|email|unique:users,email,' . $id,
            'phone'  => 'sometimes|string|max:20',
            'role'   => 'sometimes|in:user,admin,seller',
        ]);

        $user->update($data);

        return response()->json([
            'message' => 'User updated successfully',
            'user'    => $user,
        ]);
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
        return Order::with('user:id,name,email')
            ->latest()
            ->get();
    }

    public function viewOrder($id)
    {
        return Order::with('user', 'items')->findOrFail($id);
    }

    public function updateOrderStatus(Request $request, $id)
    {
        $data = $request->validate([
            'status' => 'required|string',
        ]);

        $order = Order::findOrFail($id);
        $order->update(['status' => $data['status']]);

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
            'price'          => 'required|numeric|min:0',
            'stock'          => 'required|integer|min:0',
            'category_id'    => 'required|integer',
            'subcategory_id' => 'required|integer',
            'specifications' => 'nullable|array',
        ]);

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
            'price'          => 'sometimes|numeric|min:0',
            'stock'          => 'sometimes|integer|min:0',
            'category_id'    => 'sometimes|integer',
            'subcategory_id' => 'sometimes|integer',
            'specifications' => 'nullable|array',
            'status'         => 'sometimes|in:active,inactive',
        ]);

        $product->update($data);

        return response()->json(['message' => 'Product updated']);
    }

    /* ===================== SELLER PRODUCT REQUESTS ===================== */
    public function sellerProductRequests()
    {
        $requests = ProductRequest::with([
                'seller:id,name,email',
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
        ]);

        $productRequest = ProductRequest::findOrFail($id);

        DB::transaction(function () use ($productRequest, $validated) {

            // Update request first
            $productRequest->update($validated);

            // Only act on approval
            if ($validated['status'] !== 'approved') {
                return;
            }

            // If product already exists → update it
            if ($productRequest->product_id) {

                Product::where('id', $productRequest->product_id)->update([
                    'name'           => $productRequest->name,
                    'image'          => $productRequest->image,
                    'description'    => $productRequest->description,
                    'price'          => $productRequest->price,
                    'stock'          => $productRequest->stock,
                    'category_id'    => $productRequest->category_id,
                    'subcategory_id' => $productRequest->subcategory_id,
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
                'category_id'    => $productRequest->category_id,
                'subcategory_id' => $productRequest->subcategory_id,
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
}
