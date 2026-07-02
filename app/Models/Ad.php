<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class Ad extends Model
{
    protected $fillable = [
        'type',
        'product_id',
        'title',
        'tagline',
        'image',
        'target_url',
        'bid',
        'price',
        'offer_price',
        'starts_at',
        'ends_at',
        'is_active',
        'priority',
        'meta',
    ];


    protected $casts = [
        'is_active' => 'boolean',
        'meta' => 'array',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'bid' => 'float',
        'price' => 'float',
        'offer_price' => 'float',
    ];


    /**
     * Scope: only currently active ads.
     */
    public function scopeActive(Builder $query): Builder
    {
        $now = now();
        return $query->where('is_active', true)
            ->where(function ($q) use ($now) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            });
    }

    /**
     * Scope by type (product|banner)
     */
    public function scopeType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    /**
     * Relation: product this ad is promoting.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Product::class);
    }

    /**
     * Convert image path to full URL
     */
    public function getImageAttribute($value)
    {
        if (!$value) {
            return null;
        }

        // If it's already a URL, return as-is
        if (str_starts_with($value, 'http')) {
            return $value;
        }

        // Convert relative path to full URL
        return config('app.url') . '/storage/' . $value;
    }

    /**
     * Convert model to array with image URLs
     */
    public function toArray()
    {
        $array = parent::toArray();

        // Convert image to full URL
        if (isset($array['image']) && $array['image'] && !str_starts_with($array['image'], 'http')) {
            $array['image'] = config('app.url') . '/storage/' . $array['image'];
        }

        return $array;
    }
}
