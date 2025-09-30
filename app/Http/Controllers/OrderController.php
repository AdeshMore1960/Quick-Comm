<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\CartItem;
use Illuminate\Support\Facades\Auth;
use App\Mail\OrderConfirmationMail;
use Illuminate\Support\Facades\Mail;

class OrderController extends Controller
{
    /**
     * Checkout - Create a pending order
     */
    public function checkout(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'fullName' => 'required|string|max:255',
            'email' => 'required|email',
            'phone' => 'required|string|max:20',
            'address' => 'required|string|max:500',
        ]);

        $cartItems = CartItem::where('user_id', $user->id)->with('product')->get();

        if ($cartItems->isEmpty()) {
            return response()->json(['message' => 'Cart is empty'], 400);
        }

        $items = $cartItems->map(function ($item) {
            return [
                'product_id' => $item->product_id,
                'name'       => $item->product->name,
                'price'      => $item->product->price,
                'quantity'   => $item->quantity,
            ];
        });

        $totalAmount = $items->sum(fn($item) => $item['price'] * $item['quantity']);

        $order = Order::create([
            'customer_name'    => $validated['fullName'],
            'items'            => $items,
            'total_amount'     => $totalAmount,
            'payment_status'   => 'pending', // will update in payment step
            'shipping_address' => $validated['address'],
            'user_id'          => $user->id,
        ]);

        return response()->json([
            'message' => 'Order created successfully. Proceed to payment.',
            'order'   => $order
        ], 201);
    }

    /**
     * Process payment
     */
    public function processPayment(Request $request, $orderId)
    {
        $user = Auth::user();
        $order = Order::where('id', $orderId)->where('user_id', $user->id)->firstOrFail();

        $validated = $request->validate([
            'method' => 'required|in:card,upi,cod',
        ]);

        // If COD, keep status pending, otherwise mark as paid
        $paymentStatus = $validated['method'] === 'cod' ? 'pending' : 'paid';

        $order->update([
            'payment_status' => $paymentStatus,
            'payment_method' => $validated['method'],
        ]);

        // Clear cart
        CartItem::where('user_id', $user->id)->delete();

        // Send confirmation email (status-aware)
        Mail::to($user->email)->send(new OrderConfirmationMail($order));

        return response()->json([
            'message' => $validated['method'] === 'cod' 
                ? 'Order placed successfully. Pay on delivery.' 
                : 'Payment successful! Email sent.',
            'order'   => $order
        ]);
    }


    /**
     * Get user orders
     */
    public function userOrders()
    {
        $user = Auth::user();
        return response()->json(Order::where('user_id', $user->id)->latest()->get());
    }

    public function showOrder($id) {
        $user = Auth::user();
        $order = Order::where('id', $id)->where('user_id', $user->id)->firstOrFail();
        return response()->json($order);
    }

}
