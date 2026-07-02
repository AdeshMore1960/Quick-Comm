<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductVariant extends Model
{
    protected $fillable = [
        'product_id',
        'sku',
        'attributes',
        'price',
        'stock',
        'image',
        'is_active',
    ];

    protected $casts = [
        'attributes' => 'array',
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /**
     * Relationship to Product.
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the effective price (variant override or product base price).
     */
    public function getEffectivePrice()
    {
        return $this->price ?? $this->product->price;
    }

    /**
     * Get a human-readable variant name (e.g., "Size: L, Color: Red").
     */
    public function getVariantLabel(): string
    {
        if (empty($this->attributes)) {
            return 'Default';
        }

        return collect($this->attributes)
            ->map(fn($value, $key) => ucfirst($key) . ': ' . $value)
            ->join(', ');
    }

    /**
     * Get the variant-specific image or product image.
     */
    public function getImageUrl(): string
    {
        if ($this->image) {
            return config('app.url') . '/storage/' . $this->image;
        }
        return $this->product->image_url ?? '';
    }

    /**
     * Scope to active variants only.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to in-stock variants.
     */
    public function scopeInStock($query)
    {
        return $query->where('stock', '>', 0);
    }
}
