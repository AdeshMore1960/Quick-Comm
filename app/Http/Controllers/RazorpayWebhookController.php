<?php

namespace App\Http\Controllers;

use App\Mail\OrderConfirmationMail;
use App\Models\Order;
use App\Models\PaymentTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class RazorpayWebhookController extends Controller
{
    /**
     * Handle incoming Razorpay webhook events.
     *
     * Razorpay signs every webhook with a HMAC-SHA256 of the raw request body
     * using the webhook secret configured in your Razorpay dashboard.
     * We verify this before touching any data.
     *
     * Route: POST /webhooks/razorpay  (no auth:api middleware)
     */
    public function handle(Request $request)
    {
        $webhookSecret = config('services.razorpay.webhook_secret');
        $receivedSignature = $request->header('X-Razorpay-Signature');

        if (!$receivedSignature || !$webhookSecret) {
            return response()->json(['message' => 'Webhook signature missing or not configured.'], 400);
        }

        // Verify signature against the raw body
        $expectedSignature = hash_hmac('sha256', $request->getContent(), $webhookSecret);

        if (!hash_equals($expectedSignature, $receivedSignature)) {
            Log::warning('Razorpay webhook: signature mismatch', [
                'ip' => $request->ip(),
            ]);
            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $payload = $request->json()->all();
        $event   = $payload['event'] ?? null;

        match ($event) {
            'payment.captured' => $this->handlePaymentCaptured($payload),
            'payment.failed'   => $this->handlePaymentFailed($payload),
            default            => null, // ignore events we don't handle
        };

        return response()->json(['status' => 'ok']);
    }

    /**
     * Mark the order as paid when Razorpay confirms capture.
     * This is the authoritative confirmation — more reliable than the client callback.
     */
    private function handlePaymentCaptured(array $payload): void
    {
        $razorpayOrderId = $payload['payload']['payment']['entity']['order_id'] ?? null;
        $razorpayPaymentId = $payload['payload']['payment']['entity']['id'] ?? null;

        if (!$razorpayOrderId) {
            return;
        }

        $order = Order::where('gateway_order_id', $razorpayOrderId)->first();

        if (!$order) {
            Log::warning('Razorpay webhook: order not found for gateway_order_id', [
                'gateway_order_id' => $razorpayOrderId,
            ]);
            return;
        }

        // Idempotency: skip if already paid
        if ($order->payment_status === 'paid') {
            return;
        }

        $order->update(['payment_status' => 'paid']);

        // Update the matching transaction record if it exists; otherwise create one
        $transaction = PaymentTransaction::where('order_id', $order->id)
            ->where('gateway_reference', $razorpayPaymentId)
            ->first();

        if ($transaction) {
            $transaction->update([
                'status'       => 'success',
                'completed_at' => now(),
            ]);
        } else {
            PaymentTransaction::create([
                'order_id'          => $order->id,
                'idempotency_key'   => 'webhook_' . $razorpayPaymentId,
                'method'            => $payload['payload']['payment']['entity']['method'] ?? 'card',
                'gateway_reference' => $razorpayPaymentId,
                'status'            => 'success',
                'amount'            => ($payload['payload']['payment']['entity']['amount'] ?? 0) / 100,
                'gateway_response'  => json_encode($payload['payload']['payment']['entity'] ?? []),
                'attempted_at'      => now(),
                'completed_at'      => now(),
            ]);
        }

        // Send confirmation email if a user is attached
        if ($order->user) {
            try {
                Mail::to($order->user->email)->send(new OrderConfirmationMail($order));
            } catch (\Throwable $e) {
                Log::error('Razorpay webhook: failed to send confirmation email', [
                    'order_id' => $order->id,
                    'error'    => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Log payment failures and mark the transaction record accordingly.
     */
    private function handlePaymentFailed(array $payload): void
    {
        $razorpayOrderId  = $payload['payload']['payment']['entity']['order_id'] ?? null;
        $razorpayPaymentId = $payload['payload']['payment']['entity']['id'] ?? null;
        $errorDescription = $payload['payload']['payment']['entity']['error_description'] ?? 'Unknown error';

        if (!$razorpayOrderId) {
            return;
        }

        $order = Order::where('gateway_order_id', $razorpayOrderId)->first();

        if (!$order) {
            return;
        }

        $transaction = PaymentTransaction::where('order_id', $order->id)
            ->where('gateway_reference', $razorpayPaymentId)
            ->first();

        if ($transaction && $transaction->status === 'pending') {
            $transaction->update([
                'status'           => 'failed',
                'error_message'    => $errorDescription,
                'gateway_response' => json_encode($payload['payload']['payment']['entity'] ?? []),
                'completed_at'     => now(),
            ]);
        } else {
            PaymentTransaction::create([
                'order_id'          => $order->id,
                'idempotency_key'   => 'webhook_fail_' . ($razorpayPaymentId ?? uniqid()),
                'method'            => $payload['payload']['payment']['entity']['method'] ?? 'card',
                'gateway_reference' => $razorpayPaymentId,
                'status'            => 'failed',
                'amount'            => ($payload['payload']['payment']['entity']['amount'] ?? 0) / 100,
                'error_message'     => $errorDescription,
                'gateway_response'  => json_encode($payload['payload']['payment']['entity'] ?? []),
                'attempted_at'      => now(),
            ]);
        }

        Log::info('Razorpay webhook: payment failed', [
            'order_id'          => $order->id,
            'gateway_order_id'  => $razorpayOrderId,
            'error_description' => $errorDescription,
        ]);
    }
}
