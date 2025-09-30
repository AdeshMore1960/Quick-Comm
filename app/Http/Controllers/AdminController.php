<?php

/*
 | The AdminController class in PHP Laravel handles various CRUD operations
 | for users, orders, and products in an application.
 */
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

use App\Models\User;
use App\Models\Product;
use App\Models\Order;

class AdminController extends Controller
{
    public function dashboardStats()
    {
        $totalUsers = User::count();
        $totalProducts = Product::count();
        $totalOrders = Order::count();
        $totalRevenue = Order::sum('total_amount'); // Make sure you have `total_amount` in your orders table

        return response()->json([
            'total_users' => $totalUsers,
            'total_products' => $totalProducts,
            'total_orders' => $totalOrders,
            'total_revenue' => $totalRevenue,
        ]);
    }


    public function listUsers()
    {
        $users = User::select(
            'id',
            'name',
            'email',
            'phone',
            'address',
            'city',
            'state',
            'country',
            'postal_code',
            'gender',
            'dob',
            'role',
            'is_banned',
            'banned_at',
            'created_at',
            'updated_at'
        )->get();

        return response()->json($users);
    }

    public function viewUser($id)
    {
        $user = User::findOrFail($id);
        return response()->json($user);
    }

    // Get all orders with user info
    public function listOrders()
    {
        $orders = Order::with('user:id,name,email') // eager load user
            ->select('id', 'customer_name', 'total_amount', 'payment_status', 'payment_method', 'created_at', 'user_id')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($orders);
    }


    public function updateUser(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $data = $request->validate([
            'name' => 'sometimes|string|max:255|nullable',
            'email' => 'sometimes|email|unique:users,email,' . $id . '|nullable',
            'phone' => 'sometimes|string|max:20|nullable',
            'address' => 'sometimes|string|max:255|nullable',
            'city' => 'sometimes|string|max:100|nullable',
            'state' => 'sometimes|string|max:100|nullable',
            'country' => 'sometimes|string|max:100|nullable',
            'postal_code' => 'sometimes|string|max:20|nullable',
            'gender' => 'sometimes|in:male,female,other|nullable',
            'dob' => 'sometimes|date|nullable',
            'role' => 'sometimes|string|in:user,admin|nullable',
        ]);


        $user->update($data);

        return response()->json(['message' => 'User updated successfully', 'user' => $user]);
    }

    public function deleteUser($id)
    {
        $user = User::findOrFail($id);
        $user->delete();

        return response()->json(['message' => 'User deleted successfully']);
    }

    public function banUser($id)
    {
        $user = User::findOrFail($id);
        $user->is_banned = true;
        $user->banned_at = Carbon::now();
        $user->save();

        return response()->json([
            'message' => 'User banned successfully',
            'user' => $user
        ]);
    }

    public function unbanUser($id)
    {
        $user = User::find($id);

        if (! $user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        if ($user->is_banned === false) {
            return response()->json(['message' => 'User is not banned'], 400);
        }

        $user->update([
            'is_banned' => false,
            'banned_at' => null,
        ]);

        return response()->json([
            'message' => 'User unbanned successfully',
            'user' => $user
        ]);
    }

    // List all products
    public function index()
    {
        return Product::orderBy('created_at', 'desc')->paginate(20);
    }

    // Store new product
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'image' => 'required|string', // or handle file upload
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'category_id' => 'required|integer',
            'subcategory_id' => 'required|integer',
            'specifications' => 'nullable|array',
            'rating' => 'nullable|numeric|min:0|max:5',
        ]);

        $product = Product::create($data);

        return response()->json([
            'message' => 'Product created successfully',
            'product' => $product
        ], 201);
    }

    // Show one product
    public function show($id)
    {
        $product = Product::findOrFail($id);
        return response()->json($product);
    }

    // Update product
    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);

$data = $request->validate([
    'name' => 'sometimes|string|max:255',
    'image' => 'sometimes|string',
    'description' => 'sometimes|nullable|string',
    'price' => 'sometimes|numeric|min:0',
    'stock' => 'sometimes|integer|min:0',
    'category_id' => 'sometimes|integer|exists:categories,id',
    'subcategory_id' => 'sometimes|integer|exists:subcategories,id',
    'specifications' => 'sometimes|nullable|array',
    'rating' => 'sometimes|numeric|min:0|max:5',
]);


        $product->update($data);

        return response()->json([
            'message' => 'Product updated successfully',
            'product' => $product
        ]);
    }

    // Delete product
    public function destroy($id)
    {
        $product = Product::findOrFail($id);
        $product->delete();

        return response()->json(['message' => 'Product deleted successfully']);
    }

    public function viewOrder($id)
{
    $order = Order::with('user', 'items')->findOrFail($id);
    return response()->json($order);
}

public function updateOrderStatus(Request $request, $id)
{
    $order = Order::findOrFail($id);
    $data = $request->validate(['status' => 'required|string']); // refine as needed
    $order->update(['status' => $data['status']]);
    return response()->json(['message' => 'Order status updated', 'order' => $order]);
}

public function deleteOrder($id)
{
    $order = Order::findOrFail($id);
    $order->delete();
    return response()->json(['message' => 'Order deleted']);
}


}
