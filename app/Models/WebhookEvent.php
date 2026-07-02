<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebhookEvent extends Model
{
    protected $fillable = [
        'source',
        'external_event_id',
        'event_type',
        'payload',
        'signature',
        'status',
        'retry_count',
        'error_message',
        'last_error',
        'ip_address',
        'processed_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'processed_at' => 'datetime',
    ];

    /**
     * Scope to processed events.
     */
    public function scopeProcessed($query)
    {
        return $query->where('status', 'processed');
    }

    /**
     * Scope to failed events.
     */
    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    /**
     * Scope to pending events.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'received');
    }

    /**
     * Check if event processing succeeded.
     */
    public function wasProcessed(): bool
    {
        return $this->status === 'processed';
    }

    /**
     * Check if event failed.
     */
    public function hasFailed(): bool
    {
        return $this->status === 'failed' && $this->retry_count >= 5;
    }
}
