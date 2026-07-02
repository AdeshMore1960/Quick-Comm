<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentTransaction extends Model
{
    protected $fillable = [
        'order_id',
        'idempotency_key',
        'method',
        'gateway_reference',
        'status',
        'amount',
        'gateway_response',
        'error_message',
        'attempted_at',
        'completed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'attempted_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Find transaction by idempotency key (for idempotent requests)
     */
    public static function findByIdempotencyKey($key)
    {
        return self::where('idempotency_key', $key)->first();
    }

    /**
     * Check if this transaction succeeded
     */
    public function isSuccessful(): bool
    {
        return $this->status === 'success';
    }

    /**
     * Check if this transaction is still pending (awaiting gateway response)
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}
