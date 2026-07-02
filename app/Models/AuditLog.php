<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $fillable = [
        'user_id',
        'user_email',
        'user_role',
        'ip_address',
        'user_agent',
        'action',
        'entity_type',
        'entity_id',
        'status',
        'old_values',
        'new_values',
        'description',
        'error_message',
        'metadata',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'metadata' => 'array',
    ];

    /**
     * Relationship to user (if still exists).
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Create an audit log entry.
     *
     * @param string $action
     * @param string $entityType
     * @param int|null $entityId
     * @param array $oldValues
     * @param array $newValues
     * @param string $description
     */
    public static function log(
        $action,
        $entityType,
        $entityId = null,
        $oldValues = [],
        $newValues = [],
        $description = null,
        $metadata = []
    ) {
        $user = auth()->user();

        return self::create([
            'user_id' => $user?->id,
            'user_email' => $user?->email,
            'user_role' => $user?->role,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'status' => 'success',
            'old_values' => $oldValues ?: null,
            'new_values' => $newValues ?: null,
            'description' => $description,
            'metadata' => $metadata ?: null,
        ]);
    }

    /**
     * Log a failed action.
     */
    public static function logError(
        $action,
        $entityType,
        $errorMessage,
        $entityId = null,
        $metadata = []
    ) {
        $user = auth()->user();

        return self::create([
            'user_id' => $user?->id,
            'user_email' => $user?->email,
            'user_role' => $user?->role,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'status' => 'failed',
            'error_message' => $errorMessage,
            'metadata' => $metadata ?: null,
        ]);
    }

    /**
     * Get all actions for a specific entity.
     */
    public static function forEntity($entityType, $entityId)
    {
        return self::where('entity_type', $entityType)
            ->where('entity_id', $entityId)
            ->orderBy('created_at', 'desc');
    }

    /**
     * Scope to a specific user's actions.
     */
    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope to a specific action.
     */
    public function scopeAction($query, $action)
    {
        return $query->where('action', $action);
    }

    /**
     * Scope to failed actions.
     */
    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    /**
     * Scope to recent logs.
     */
    public function scopeRecent($query, $days = 7)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }
}
