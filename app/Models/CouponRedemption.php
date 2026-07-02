<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CouponRedemption extends Model
{
    protected $fillable = [
        'coupon_id',
        'user_id',
        'order_id',
        'discount_amount',
        'status',
        'reason',
    ];

    protected $casts = [
        'discount_amount' => 'decimal:2',
    ];

    /**
     * Relationship to Coupon.
     */
    public function coupon()
    {
        return $this->belongsTo(Coupon::class);
    }

    /**
     * Relationship to User.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relationship to Order.
     */
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Reverse a coupon redemption (e.g., when order is cancelled).
     */
    public function reverse($reason = null)
    {
        if ($this->status === 'applied') {
            $this->update([
                'status' => 'reversed',
                'reason' => $reason,
            ]);

            // Decrement coupon used_count
            $this->coupon->decrement('used_count');
        }
    }

    /**
     * Scope to applied redemptions only.
     */
    public function scopeApplied($query)
    {
        return $query->where('status', 'applied');
    }
}
