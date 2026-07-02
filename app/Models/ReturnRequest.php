<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReturnRequest extends Model
{
    protected $table = 'returns';

    protected $fillable = [
        'order_id',
        'user_id',
        'status',
        'resolution_preference',
        'reason',
        'description',
        'items',
        'approved_at',
        'rejected_at',
        'rejection_reason',
        'return_tracking_number',
        'return_courier',
        'shipped_back_at',
        'received_back_at',
        'completed_at',
    ];

    protected $casts = [
        'items' => 'array',
        'requested_at' => 'datetime',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'shipped_back_at' => 'datetime',
        'received_back_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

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
     * Relationship to Refund.
     */
    public function refund()
    {
        return $this->hasOne(Refund::class, 'return_id');
    }

    /**
     * Approve return request.
     */
    public function approve()
    {
        $this->update([
            'status' => 'approved',
            'approved_at' => now(),
        ]);
    }

    /**
     * Reject return request.
     */
    public function reject($reason)
    {
        $this->update([
            'status' => 'rejected',
            'rejected_at' => now(),
            'rejection_reason' => $reason,
        ]);
    }

    /**
     * Mark as shipped back to seller.
     */
    public function markShippedBack($trackingNumber, $courier)
    {
        $this->update([
            'status' => 'shipped_back',
            'shipped_back_at' => now(),
            'return_tracking_number' => $trackingNumber,
            'return_courier' => $courier,
        ]);
    }

    /**
     * Mark as received back by seller.
     */
    public function markReceivedBack()
    {
        $this->update([
            'received_back_at' => now(),
        ]);
    }

    /**
     * Complete return process.
     */
    public function complete()
    {
        $this->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);
    }

    /**
     * Check if return is still within window (30 days from order).
     */
    public function isWithinReturnWindow(): bool
    {
        $returnWindowDays = 30;
        return $this->order->created_at->addDays($returnWindowDays)->isFuture();
    }

    /**
     * Scope to pending returns.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope to approved returns.
     */
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }
}
