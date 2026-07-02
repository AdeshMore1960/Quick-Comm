<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Refund extends Model
{
    protected $fillable = [
        'return_id',
        'order_id',
        'user_id',
        'amount',
        'product_amount',
        'shipping_refund',
        'tax_refund',
        'status',
        'gateway_reference',
        'reason',
        'payment_method',
        'initiated_at',
        'completed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'product_amount' => 'decimal:2',
        'shipping_refund' => 'decimal:2',
        'tax_refund' => 'decimal:2',
        'initiated_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    /**
     * Relationship to ReturnRequest.
     */
    public function returnRequest()
    {
        return $this->belongsTo(ReturnRequest::class, 'return_id');
    }

    /**
     * Relationship to Order.
     */
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Relationship to User.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Process refund with payment gateway.
     * Returns: ['success' => bool, 'gateway_reference' => string, 'error' => string|null]
     */
    public function process()
    {
        // TODO: Implement payment gateway refund logic
        // This would call Razorpay/Stripe refund API

        $this->update([
            'status' => 'processing',
        ]);

        return ['success' => false, 'error' => 'Refund processing not yet implemented'];
    }

    /**
     * Mark refund as completed.
     */
    public function markCompleted($gatewayReference = null)
    {
        $this->update([
            'status' => 'completed',
            'completed_at' => now(),
            'gateway_reference' => $gatewayReference,
        ]);
    }

    /**
     * Mark refund as failed.
     */
    public function markFailed($reason)
    {
        $this->update([
            'status' => 'failed',
            'reason' => $reason,
        ]);
    }

    /**
     * Scope to pending refunds.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope to completed refunds.
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Get total refunded amount across all completed refunds for an order.
     */
    public static function getTotalRefundedForOrder($orderId)
    {
        return self::where('order_id', $orderId)
            ->where('status', 'completed')
            ->sum('amount');
    }
}
