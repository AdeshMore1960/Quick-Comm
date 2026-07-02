<?php

namespace App\Services;

use App\Models\FraudFlag;
use App\Models\Order;
use App\Models\User;
use App\Models\PaymentTransaction;

class FraudDetectionService
{
    /**
     * Run fraud checks on an order before payment.
     */
    public static function checkOrder(Order $order)
    {
        $user = $order->user;
        $riskFlags = [];

        // Check for duplicate orders in short timeframe
        $recentOrders = Order::where('user_id', $user->id)
            ->where('created_at', '>=', now()->subHours(1))
            ->where('id', '!=', $order->id)
            ->count();

        if ($recentOrders >= 2) {
            $riskFlags[] = [
                'rule' => 'rapid_orders',
                'level' => 'medium',
                'reason' => "User placed {$recentOrders} orders in the last hour",
            ];
        }

        // Check for unusual order amount
        $userAvgOrder = Order::where('user_id', $user->id)
            ->where('status', '!=', 'cancelled')
            ->average('total_amount') ?? 0;

        if ($userAvgOrder > 0 && $order->total_amount > $userAvgOrder * 3) {
            $riskFlags[] = [
                'rule' => 'unusual_amount',
                'level' => 'medium',
                'reason' => "Order amount (₹{$order->total_amount}) is 3x user's average (₹{$userAvgOrder})",
            ];
        }

        // Check for new user with high-value order
        if ($user->created_at->diffInDays(now()) <= 1 && $order->total_amount > 10000) {
            $riskFlags[] = [
                'rule' => 'new_user_high_value',
                'level' => 'high',
                'reason' => "New user (registered " . $user->created_at->diffInHours(now()) . " hours ago) with ₹{$order->total_amount} order",
            ];
        }

        // Check for bulk product orders (possible reselling)
        $bulkItems = collect($order->items)->filter(fn($item) => $item['quantity'] >= 5)->count();
        if ($bulkItems > 0) {
            $riskFlags[] = [
                'rule' => 'bulk_order',
                'level' => 'low',
                'reason' => "{$bulkItems} items with quantity >= 5 (possible reselling)",
            ];
        }

        // Check for suspicious payment method changes
        $lastPaymentMethod = Order::where('user_id', $user->id)
            ->where('status', '!=', 'cancelled')
            ->latest()
            ->first()
            ?->payment_method;

        if ($lastPaymentMethod && $lastPaymentMethod !== $order->payment_method) {
            $riskFlags[] = [
                'rule' => 'payment_method_change',
                'level' => 'low',
                'reason' => "Payment method changed from {$lastPaymentMethod} to {$order->payment_method}",
            ];
        }

        // Create fraud flags
        $maxRisk = 'low';
        foreach ($riskFlags as $flag) {
            FraudFlag::raise(
                'Order',
                $order->id,
                $flag['rule'],
                $flag['reason'],
                $flag['level'],
                ['order_amount' => $order->total_amount, 'user_id' => $user->id],
                'none'
            );

            // Track highest risk level
            if (self::riskLevel($flag['level']) > self::riskLevel($maxRisk)) {
                $maxRisk = $flag['level'];
            }
        }

        return [
            'has_flags' => count($riskFlags) > 0,
            'risk_level' => $maxRisk,
            'flags' => $riskFlags,
        ];
    }

    /**
     * Check payment for fraud patterns.
     */
    public static function checkPayment(Order $order, $paymentMethod)
    {
        $user = $order->user;
        $riskFlags = [];

        // Check for failed payment attempts
        $failedAttempts = PaymentTransaction::where('order_id', $order->id)
            ->where('status', 'failed')
            ->count();

        if ($failedAttempts >= 3) {
            $riskFlags[] = [
                'rule' => 'multiple_failed_attempts',
                'level' => 'high',
                'reason' => "{$failedAttempts} failed payment attempts on this order",
            ];
        }

        // Check for duplicate payment in short time (idempotency key reuse)
        // This should be prevented by idempotency logic, but flag if it happens
        $recentPayments = PaymentTransaction::where('user_id', $user->id)
            ->where('created_at', '>=', now()->subMinutes(5))
            ->count();

        if ($recentPayments >= 2) {
            $riskFlags[] = [
                'rule' => 'rapid_payments',
                'level' => 'medium',
                'reason' => "{$recentPayments} payment attempts in last 5 minutes",
            ];
        }

        // Create flags
        foreach ($riskFlags as $flag) {
            FraudFlag::raise(
                'PaymentTransaction',
                null,
                $flag['rule'],
                $flag['reason'],
                $flag['level'],
                ['order_id' => $order->id, 'user_id' => $user->id],
                $flag['level'] === 'critical' ? 'block' : 'hold'
            );
        }

        return [
            'has_flags' => count($riskFlags) > 0,
            'flags' => $riskFlags,
        ];
    }

    /**
     * Check seller for suspicious activity.
     */
    public static function checkSeller(User $seller)
    {
        $riskFlags = [];

        // Check for sudden price increases across products
        // TODO: Implement logic

        // Check for high return rate
        // TODO: Implement logic

        // Check for customer complaints
        // TODO: Implement logic

        return $riskFlags;
    }

    /**
     * Convert risk level string to numeric value for comparison.
     */
    private static function riskLevel($level): int
    {
        return match($level) {
            'low' => 1,
            'medium' => 2,
            'high' => 3,
            'critical' => 4,
            default => 0,
        };
    }

    /**
     * Get all active fraud flags for an entity.
     */
    public static function getFlags($entityType, $entityId)
    {
        return FraudFlag::forEntity($entityType, $entityId)->active()->get();
    }

    /**
     * Check if entity has critical risk flags.
     */
    public static function hasCriticalRisk($entityType, $entityId): bool
    {
        return FraudFlag::forEntity($entityType, $entityId)
            ->where('risk_level', 'critical')
            ->active()
            ->exists();
    }
}
