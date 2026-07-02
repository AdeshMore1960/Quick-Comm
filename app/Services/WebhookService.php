<?php

namespace App\Services;

use App\Models\WebhookEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WebhookService
{
    /**
     * Process incoming webhook with idempotency and retry safety.
     *
     * @param string $source Payment gateway: razorpay, stripe, etc
     * @param array $data Webhook payload
     * @param string $signature Webhook signature for verification
     * @return array ['processed' => bool, 'message' => string, 'event_id' => int|null]
     */
    public static function processWebhook($source, $data, $signature)
    {
        // Extract event ID for idempotency
        $eventId = $data['id'] ?? null;

        if (!$eventId) {
            Log::warning('Webhook received without event ID', ['source' => $source]);
            return ['processed' => false, 'message' => 'Missing event ID'];
        }

        // Check if webhook already processed (idempotency)
        $existingEvent = WebhookEvent::where('source', $source)
            ->where('external_event_id', $eventId)
            ->first();

        if ($existingEvent) {
            Log::info('Webhook already processed', [
                'source' => $source,
                'event_id' => $eventId,
                'processed_at' => $existingEvent->created_at,
            ]);
            return ['processed' => true, 'message' => 'Webhook already processed', 'event_id' => $existingEvent->id];
        }

        // Create webhook event record (marks as received)
        $event = WebhookEvent::create([
            'source' => $source,
            'external_event_id' => $eventId,
            'event_type' => $data['event'] ?? $data['type'] ?? 'unknown',
            'payload' => $data,
            'signature' => $signature,
            'status' => 'received',
            'ip_address' => request()->ip(),
        ]);

        try {
            // Verify signature
            if (!self::verifySignature($source, $data, $signature)) {
                $event->update(['status' => 'invalid_signature']);
                Log::error('Webhook signature verification failed', ['source' => $source, 'event_id' => $eventId]);
                return ['processed' => false, 'message' => 'Invalid signature'];
            }

            // Process the webhook within a transaction
            DB::transaction(function () use ($event, $source, $data) {
                $result = match($source) {
                    'razorpay' => self::handleRazorpayWebhook($data),
                    'stripe' => self::handleStripeWebhook($data),
                    default => ['success' => false, 'message' => 'Unknown webhook source'],
                };

                if ($result['success']) {
                    $event->update([
                        'status' => 'processed',
                        'processed_at' => now(),
                    ]);
                } else {
                    $event->update([
                        'status' => 'failed',
                        'error_message' => $result['message'] ?? 'Unknown error',
                    ]);
                    throw new \Exception($result['message'] ?? 'Webhook processing failed');
                }
            });

            Log::info('Webhook processed successfully', ['source' => $source, 'event_id' => $eventId]);
            return ['processed' => true, 'message' => 'Webhook processed', 'event_id' => $event->id];
        } catch (\Exception $e) {
            $event->update(['status' => 'error']);
            Log::error('Webhook processing error', [
                'source' => $source,
                'event_id' => $eventId,
                'error' => $e->getMessage(),
            ]);
            return ['processed' => false, 'message' => $e->getMessage(), 'event_id' => $event->id];
        }
    }

    /**
     * Verify webhook signature (depends on payment gateway).
     */
    private static function verifySignature($source, $data, $signature): bool
    {
        return match($source) {
            'razorpay' => self::verifyRazorpaySignature($data, $signature),
            'stripe' => self::verifyStripeSignature($data, $signature),
            default => false,
        };
    }

    /**
     * Verify Razorpay webhook signature.
     */
    private static function verifyRazorpaySignature($data, $signature): bool
    {
        $secret = config('services.razorpay.secret');
        $payload = json_encode($data);
        $expectedSignature = hash_hmac('sha256', $payload, $secret);
        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Verify Stripe webhook signature.
     */
    private static function verifyStripeSignature($data, $signature): bool
    {
        // TODO: Implement Stripe verification
        return true;
    }

    /**
     * Handle Razorpay webhook events.
     */
    private static function handleRazorpayWebhook($data)
    {
        $eventType = $data['event'] ?? null;
        $payload = $data['payload'] ?? [];

        return match($eventType) {
            'payment.authorized' => self::handlePaymentAuthorized($payload),
            'payment.failed' => self::handlePaymentFailed($payload),
            'payment.captured' => self::handlePaymentCaptured($payload),
            'refund.created' => self::handleRefundCreated($payload),
            'order.paid' => self::handleOrderPaid($payload),
            default => ['success' => false, 'message' => 'Unknown event type'],
        };
    }

    /**
     * Handle Stripe webhook events.
     */
    private static function handleStripeWebhook($data)
    {
        // TODO: Implement Stripe event handling
        return ['success' => false, 'message' => 'Stripe not yet implemented'];
    }

    /**
     * Handle payment authorized event.
     */
    private static function handlePaymentAuthorized($payload)
    {
        // TODO: Implement logic
        return ['success' => true];
    }

    /**
     * Handle payment failed event.
     */
    private static function handlePaymentFailed($payload)
    {
        // TODO: Implement logic
        return ['success' => true];
    }

    /**
     * Handle payment captured event.
     */
    private static function handlePaymentCaptured($payload)
    {
        // TODO: Implement logic
        return ['success' => true];
    }

    /**
     * Handle refund created event.
     */
    private static function handleRefundCreated($payload)
    {
        // TODO: Implement logic
        return ['success' => true];
    }

    /**
     * Handle order paid event.
     */
    private static function handleOrderPaid($payload)
    {
        // TODO: Implement logic
        return ['success' => true];
    }

    /**
     * Retry failed webhook events (called by scheduled command).
     */
    public static function retryFailedWebhooks()
    {
        $failedEvents = WebhookEvent::where('status', 'failed')
            ->where('retry_count', '<', 5) // Max 5 retries
            ->where('created_at', '>=', now()->subDays(7)) // Only retry recent failures
            ->orderBy('created_at', 'asc')
            ->limit(10) // Process 10 at a time
            ->get();

        foreach ($failedEvents as $event) {
            try {
                $result = self::processWebhook(
                    $event->source,
                    $event->payload,
                    $event->signature
                );

                if ($result['processed']) {
                    $event->update(['status' => 'processed', 'processed_at' => now()]);
                } else {
                    $event->increment('retry_count');
                    $event->update(['last_error' => $result['message']]);
                }
            } catch (\Exception $e) {
                $event->increment('retry_count');
                $event->update(['last_error' => $e->getMessage()]);
            }
        }
    }
}
