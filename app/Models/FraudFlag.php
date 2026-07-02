<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FraudFlag extends Model
{
    protected $fillable = [
        'entity_type',
        'entity_id',
        'rule_name',
        'risk_level',
        'reason',
        'evidence',
        'status',
        'admin_notes',
        'action',
        'reviewed_at',
        'reviewed_by',
    ];

    protected $casts = [
        'evidence' => 'array',
        'reviewed_at' => 'datetime',
    ];

    /**
     * Relationship to reviewer (admin user).
     */
    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Create a fraud flag.
     */
    public static function raise(
        $entityType,
        $entityId,
        $ruleName,
        $reason,
        $riskLevel = 'medium',
        $evidence = [],
        $action = 'none'
    ) {
        return self::create([
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'rule_name' => $ruleName,
            'risk_level' => $riskLevel,
            'reason' => $reason,
            'evidence' => $evidence,
            'action' => $action,
            'status' => 'flagged',
        ]);
    }

    /**
     * Mark as verified safe.
     */
    public function verifySafe($notes = null)
    {
        $this->update([
            'status' => 'verified_safe',
            'reviewed_at' => now(),
            'reviewed_by' => auth()->id(),
            'admin_notes' => $notes,
        ]);
    }

    /**
     * Mark as verified fraud.
     */
    public function verifyFraud($notes = null)
    {
        $this->update([
            'status' => 'verified_fraud',
            'reviewed_at' => now(),
            'reviewed_by' => auth()->id(),
            'admin_notes' => $notes,
        ]);
    }

    /**
     * Scope to active flags.
     */
    public function scopeActive($query)
    {
        return $query->where('status', '!=', 'verified_safe');
    }

    /**
     * Scope to high-risk flags.
     */
    public function scopeHighRisk($query)
    {
        return $query->whereIn('risk_level', ['high', 'critical']);
    }

    /**
     * Get flags for a specific entity.
     */
    public static function forEntity($entityType, $entityId)
    {
        return self::where('entity_type', $entityType)
            ->where('entity_id', $entityId);
    }
}
