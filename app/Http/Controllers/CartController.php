<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CartController extends Controller
{
    // Get all items in the logged-in user's cart
    public function index()
    {
        $cartItems = CartItem::with('product')
            ->where('user_id', Auth::id())
            ->get();

        $total = $cartItems->sum(function ($item) {
            return $item->product->price * $item->quantity;
        });

        return response()->json([
            'items' => $cartItems,
            'total' => $total,
        ]);
    }

    // Add product to cart
    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity'   => 'required|integer|min:1',
        ]);

        $cartItem = DB::transaction(function () use ($data) {
            // Lock the existing row (if any) to prevent duplicate inserts under concurrent requests
            $cartItem = CartItem::where('user_id', Auth::id())
                ->where('product_id', $data['product_id'])
                ->lockForUpdate()
                ->first();

            $product = Product::findOrFail($data['product_id']);

            if ($cartItem) {
                $newQuantity = $cartItem->quantity + $data['quantity'];

                if ($product->stock < $newQuantity) {
                    abort(400, 'Not enough stock available');
                }

                $cartItem->quantity = $newQuantity;
                $cartItem->save();
            } else {
                if ($product->stock < $data['quantity']) {
                    abort(400, 'Not enough stock available');
                }

                $cartItem = CartItem::create([
                    'user_id'    => Auth::id(),
                    'product_id' => $data['product_id'],
                    'quantity'   => $data['quantity'],
                ]);
            }

            return $cartItem;
        });

        return response()->json(['message' => 'Product added to cart', 'item' => $cartItem]);
    }

    // Update cart item quantity
    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        $cartItem = CartItem::where('user_id', Auth::id())->findOrFail($id);

        $product = $cartItem->product;
        if ($product->stock < $data['quantity']) {
            return response()->json(['message' => 'Not enough stock available'], 400);
        }

        $cartItem->quantity = $data['quantity'];
        $cartItem->save();

        return response()->json(['message' => 'Cart updated', 'item' => $cartItem]);
    }

    // Remove single cart item
    public function destroy($id)
    {
        $cartItem = CartItem::where('user_id', Auth::id())->findOrFail($id);
        $cartItem->delete();

        return response()->json(['message' => 'Item removed from cart']);
    }

    // Clear entire cart
    public function clear()
    {
        CartItem::where('user_id', Auth::id())->delete();

        return response()->json(['message' => 'Cart cleared']);
    }
}
