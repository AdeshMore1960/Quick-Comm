<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
    'name',
    'image',
    'description',
    'price',
    'stock',
    'seller_id',
    'category_id',
    'subcategory_id',
    'specifications',
    'rating',
    'status',
    'source',
];


    public function seller()
{
    return $this->belongsTo(User::class, 'seller_id');
}



    protected $casts = [
        'specifications' => 'array',
        'rating' => 'float',
    ];

    /**
     * All ads for this product.
     */
    public function ads()
    {
        return $this->hasMany(\App\Models\Ad::class);
    }

    /**
     * Active ad relation (returns one ad — highest priority/bid).
     * This is a computed helper, not a true relation.
     */
    public function activeAd()
    {
        return $this->hasOne(\App\Models\Ad::class)
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', now());
            })
            ->orderByDesc('priority')
            ->orderByDesc('bid');
    }

    /**
     * (Optional) Helper to directly get the active ad model (one-liner).
     */
    public function getTopActiveAdAttribute()
    {
        return $this->ads()
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', now());
            })
            ->orderByDesc('priority')
            ->orderByDesc('bid')
            ->first();
    }

   public function request()
    {
        return $this->hasOne(ProductRequest::class, 'product_id');
    }


    /**
     * Example usage: $product->top_active_ad
     */
    protected $appends = ['top_active_ad'];
}
