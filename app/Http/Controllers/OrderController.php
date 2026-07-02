<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Carbon;
use App\Mail\OrderConfirmationMail;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use App\Models\PaymentTransaction;
use App\Models\OrderItem;
use App\Models\Coupon;
use App\Models\ShippingZone;
use App\Models\CouponRedemption;
use App\Models\Invoice;
use App\Services\FraudDetectionService;
use App\Jobs\SendOrderConfirmationEmail;
use Illuminate\Support\Str;
use Razorpay\Api\Api as RazorpayApi;
use Razorpay\Api\Errors\BadRequestError;
use Razorpay\Api\Errors\SignatureVerificationError;

class OrderController extends Controller
{
    /**
     * Checkout - Create a pending order
     */
    public function checkout(Request $request)
    {
        $user = Auth::user();

        if ($request->exists('phone')) {
            $phone = $request->input('phone');
            $request->merge([
                'phone' => $phone === null ? null : (string) $phone,
            ]);
        }

        $validated = $request->validate([
            'fullName' => 'required|string|max:255',
            'email' => 'required|email',
            'phone' => 'nullable|string|max:20',
            'address' => 'required|string|max:500',
            'postal_code' => 'required|string|max:10',
            'coupon_code' => 'nullable|string|max:50',
        ]);

        $cartItems = CartItem::where('user_id', $user->id)->with('product')->get();

        if ($cartItems->isEmpty()) {
            return response()->json(['message' => 'Cart is empty'], 400);
        }

        $items = $cartItems->map(function ($item) {
            return [
                'product_id' => $item->product_id,
                'category_id' => $item->product->category_id ?? null,
                'seller_id' => $item->product->seller_id ?? null,
                'name'       => $item->product->name,
                'price'      => $item->product->price,
                'quantity'   => $item->quantity,
            ];
        });

        $subtotal = (float) $items->reduce(function ($carry, $item) {
            return $carry + (((float) $item['price']) * ((int) $item['quantity']));
        }, 0);

        $discountAmount = 0;
        $couponId = null;

        // === APPLY COUPON ===
        if (!empty($validated['coupon_code'])) {
            $couponCode = strtoupper(trim((string) $validated['coupon_code']));
            $coupon = Coupon::where('code', $couponCode)->first();

            if (!$coupon) {
                return response()->json(['message' => 'Coupon code not found'], 400);
            }

            $validation = $coupon->validate($user, $items->values()->all(), $subtotal);

            if (!$validation['valid']) {
                return response()->json(['message' => $validation['error']], 400);
            }

            $discountAmount = $validation['discount'];
            $couponId = $coupon->id;
        }

        // === CALCULATE SHIPPING ===
        $shippingFee = 0;
        $shippingZoneId = null;
        $zone = ShippingZone::active()
            ->orderByDesc('priority')
            ->get()
            ->first(function (ShippingZone $candidate) use ($validated) {
                return $candidate->matchesPostalCode((string) $validated['postal_code']);
            });

        if ($zone) {
            $rate = $zone->activeRates()->first();
            if ($rate) {
                $shippingFee = $rate->calculateShippingCost($subtotal);
                $shippingZoneId = $zone->id;
            }
        }

        $totalAmount = $subtotal - $discountAmount + $shippingFee;

        // === FRAUD DETECTION ===
        $order = Order::create([
            'customer_name'    => $validated['fullName'],
            'items'            => $items,
            'subtotal'         => $subtotal,
            'discount_amount'  => $discountAmount,
            'shipping_fee'     => $shippingFee,
            'total_amount'     => $totalAmount,
            'payment_status'   => 'pending',
            'status'           => 'pending',
            'seller_approval_status' => 'pending',
            'estimated_delivery' => Carbon::now()->addDays(5),
            'shipping_address' => $validated['address'],
            'coupon_id'        => $couponId,
            'shipping_zone_id' => $shippingZoneId,
            'user_id'          => $user->id,
        ]);

        // Run fraud detection
        $fraudCheck = FraudDetectionService::checkOrder($order);

        // Create automated invoice
        $invoiceNumber = Invoice::generateInvoiceNumber();
        $invoice = Invoice::create([
            'order_id' => $order->id,
            'user_id' => $user->id,
            'invoice_number' => $invoiceNumber,
            'subtotal' => $subtotal,
            'discount_amount' => $discountAmount,
            'shipping_fee' => $shippingFee,
            'total_amount' => $totalAmount,
            'invoice_date' => now()->toDateString(),
        ]);

        $order->update(['invoice_id' => $invoiceNumber]);

        // Populate order_items table for efficient seller queries
        foreach ($items as $item) {
            $product = Product::find($item['product_id']);
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $item['product_id'],
                'seller_id' => $product->seller_id ?? null,
                'product_name' => $item['name'],
                'price' => $item['price'],
                'quantity' => $item['quantity'],
            ]);
        }

        return response()->json([
            'message' => 'Order created successfully. Proceed to payment.',
            'order'   => $order
        ], 201);
    }

    /**
     * Initiate a Razorpay order session for card / UPI payments.
     * Returns the Razorpay Order ID and public key to the frontend.
     * The frontend opens Razorpay's hosted checkout with these values;
     * raw card / UPI details never touch our server.
     */
    public function initiateRazorpayOrder(Request $request, $orderId)
    {
        $user  = Auth::user();
        $order = Order::where('id', $orderId)->where('user_id', $user->id)->firstOrFail();

        if ($order->status !== 'pending' || $order->payment_status !== 'pending') {
            return response()->json(['message' => 'This order is not eligible for payment.'], 409);
        }

        $keyId = (string) config('services.razorpay.key_id');
        $keySecret = (string) config('services.razorpay.key_secret');

        if ($keyId === '' || $keySecret === '' || str_contains($keyId, 'xxxx') || str_contains($keySecret, 'xxxx')) {
            return response()->json([
                'message' => 'Razorpay is not configured correctly. Please set valid RAZORPAY_KEY_ID and RAZORPAY_KEY_SECRET in .env.',
            ], 422);
        }

        try {
            $razorpay = new RazorpayApi($keyId, $keySecret);

            $rzpOrder = $razorpay->order->create([
                'receipt'         => 'order_' . $order->id,
                'amount'          => (int) round($order->total_amount * 100), // paise
                'currency'        => 'INR',
                'payment_capture' => 1,
            ]);
        } catch (BadRequestError $e) {
            Log::error('Razorpay order creation failed', [
                'userId' => $user->id,
                'orderId' => $order->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Unable to initiate online payment. Please verify Razorpay API keys.',
            ], 422);
        } catch (\Throwable $e) {
            Log::error('Unexpected Razorpay initiate error', [
                'userId' => $user->id,
                'orderId' => $order->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Unable to initiate payment right now. Please try again shortly.',
            ], 500);
        }

        // Persist the gateway order ID so we can verify it on callback and webhooks
        $order->update(['gateway_order_id' => $rzpOrder->id]);

        return response()->json([
            'key_id'            => config('services.razorpay.key_id'),
            'razorpay_order_id' => $rzpOrder->id,
            'amount'            => $rzpOrder->amount,
            'currency'          => $rzpOrder->currency,
            'order_id'          => $order->id,
        ]);
    }

    /**
     * Process payment with strict state validation and idempotency
     */
    public function processPayment(Request $request, $orderId)
    {
        $user = Auth::user();
        $order = Order::where('id', $orderId)->where('user_id', $user->id)->firstOrFail();

        // ===== STRICT STATE VALIDATION =====
        // Orders can only be paid if they are in 'pending' status and unpaid
        if ($order->status !== 'pending') {
            return response()->json([
                'message' => 'This order cannot be paid. Current status: ' . $order->status,
                'current_status' => $order->status,
                'payment_status' => $order->payment_status,
            ], 409);
        }

        if ($order->payment_status !== 'pending') {
            return response()->json([
                'message' => 'Payment has already been processed for this order.',
                'payment_status' => $order->payment_status,
            ], 409);
        }

        $validated = $request->validate([
            'method'                => 'required|in:card,upi,cod',
            'idempotency_key'       => 'nullable|string|max:255',
            // Razorpay callback fields (required for card / upi)
            'razorpay_payment_id'   => 'required_unless:method,cod|string',
            'razorpay_order_id'     => 'required_unless:method,cod|string',
            'razorpay_signature'    => 'required_unless:method,cod|string',
        ]);

        // ===== RAZORPAY SIGNATURE VERIFICATION =====
        // For online payments, verify the HMAC signature returned by Razorpay checkout.
        // This ensures the payment result was not tampered with client-side.
        if ($validated['method'] !== 'cod') {
            // Confirm the gateway_order_id on the order matches what the client sent
            if ($order->gateway_order_id !== $validated['razorpay_order_id']) {
                return response()->json(['message' => 'Gateway order ID mismatch.'], 422);
            }

            try {
                $razorpay = new RazorpayApi(
                    config('services.razorpay.key_id'),
                    config('services.razorpay.key_secret')
                );
                $razorpay->utility->verifyPaymentSignature([
                    'razorpay_order_id'   => $validated['razorpay_order_id'],
                    'razorpay_payment_id' => $validated['razorpay_payment_id'],
                    'razorpay_signature'  => $validated['razorpay_signature'],
                ]);
            } catch (SignatureVerificationError $e) {
                return response()->json(['message' => 'Payment signature verification failed.'], 422);
            }
        }

        // Generate idempotency key if not provided (client can provide for true idempotency)
        $idempotencyKey = $validated['idempotency_key'] ?? ($validated['razorpay_payment_id'] ?? Str::uuid()->toString());

        // ===== IDEMPOTENCY CHECK =====
        // If we've already processed a payment with this idempotency key, return the same response
        $existingTransaction = PaymentTransaction::findByIdempotencyKey($idempotencyKey);

        if ($existingTransaction) {
            // If the previous transaction succeeded, return success
            if ($existingTransaction->isSuccessful()) {
                return response()->json([
                    'message' => 'Payment already processed (idempotent retry).',
                    'order' => $order->fresh(),
                    'transaction_id' => $existingTransaction->id,
                ], 200);
            }

            // If the previous transaction failed or is pending, reject retry
            if ($existingTransaction->isPending() || $existingTransaction->status === 'failed') {
                return response()->json([
                    'message' => 'A payment for this order is already ' . $existingTransaction->status . '.',
                    'transaction_status' => $existingTransaction->status,
                    'error_message' => $existingTransaction->error_message,
                ], 409);
            }
        }

        // If COD, keep payment_status pending, otherwise mark as paid
        $paymentStatus = $validated['method'] === 'cod' ? 'pending' : 'paid';

        try {
            $processedAmount = DB::transaction(function () use ($order, $validated, $paymentStatus, $user, $idempotencyKey) {
                $items = collect($order->items ?? []);
                $totalAmount = $order->total_amount;

                foreach ($items as $item) {
                    $productId = (int) ($item['product_id'] ?? 0);
                    $qty = max(0, (int) ($item['quantity'] ?? 0));

                    if ($productId <= 0 || $qty <= 0) {
                        continue;
                    }

                    $product = Product::where('id', $productId)->lockForUpdate()->first();

                    if (!$product) {
                        throw new HttpResponseException(response()->json([
                            'message' => 'A product in this order no longer exists.',
                            'product_id' => $productId,
                        ], 409));
                    }

                    if ((int) $product->stock < $qty) {
                        throw new HttpResponseException(response()->json([
                            'message' => 'Insufficient stock for one or more items.',
                            'product_id' => $productId,
                            'available_stock' => (int) $product->stock,
                            'requested_quantity' => $qty,
                        ], 409));
                    }

                    $product->decrement('stock', $qty);
                }

                // Create payment transaction record BEFORE updating order
                // This ensures atomic tracking of all payment attempts
                $transaction = PaymentTransaction::create([
                    'order_id'          => $order->id,
                    'idempotency_key'   => $idempotencyKey,
                    'method'            => $validated['method'],
                    'gateway_reference' => $validated['razorpay_payment_id'] ?? null,
                    'status'            => 'success',
                    'amount'            => $totalAmount,
                    'attempted_at'      => now(),
                    'completed_at'      => now(),
                ]);

                // Update order payment state
                $order->update([
                    'payment_status' => $paymentStatus,
                    'payment_method' => $validated['method'],
                ]);

                // Clear cart only after inventory, payment state, and transaction are persisted
                CartItem::where('user_id', $user->id)->delete();

                return $totalAmount;
            });

            $order->refresh();

            // Send confirmation email (status-aware)
            Mail::to($user->email)->send(new OrderConfirmationMail($order));

            // Log coupon redemption if applied
            if ($order->coupon_id) {
                CouponRedemption::create([
                    'coupon_id' => $order->coupon_id,
                    'user_id' => $user->id,
                    'order_id' => $order->id,
                    'discount_amount' => $order->discount_amount,
                    'status' => 'applied',
                ]);
                $order->coupon->apply(); // Increment coupon used_count
            }

            // Send confirmation email via queue (async, 3 retries)
            dispatch(new SendOrderConfirmationEmail($order));

            return response()->json([
                'message' => $validated['method'] === 'cod'
                    ? 'Order placed successfully. Pay on delivery.'
                    : 'Payment successful! Email sent.',
                'order' => $order,
                'idempotency_key' => $idempotencyKey,
            ]);

        } catch (HttpResponseException $e) {
            // Log the failure in payment transaction
            PaymentTransaction::create([
                'order_id' => $order->id,
                'idempotency_key' => $idempotencyKey,
                'method' => $validated['method'],
                'status' => 'failed',
                'amount' => $order->total_amount,
                'error_message' => $e->getResponse()->original['message'] ?? 'Unknown error',
                'attempted_at' => now(),
            ]);

            throw $e;
        }
    }


    /**
     * Get user orders
     */
    public function userOrders()
    {
        $user = Auth::user();

        $orders = Order::where('user_id', $user->id)
            ->latest()
            ->get()
            ->map(function (Order $order) {
                $order->ensureTrackingDefaults();
                $order->items_details = $order->enrichedItems()->values();
                $order->tracking_timeline = $order->trackingTimeline();
                $order->delivery_status = $order->statusLabel();
                $order->return_context = $order->returnContext();
                return $order;
            });

        return response()->json($orders);
    }

    public function showOrder($id) {
        $user = Auth::user();
        $order = Order::where('id', $id)->where('user_id', $user->id)->firstOrFail();

        $order->ensureTrackingDefaults();
        $order->items_details = $order->enrichedItems()->values();
        $order->tracking_timeline = $order->trackingTimeline();
        $order->delivery_status = $order->statusLabel();
        $order->return_context = $order->returnContext();

        return response()->json($order);
    }

}
