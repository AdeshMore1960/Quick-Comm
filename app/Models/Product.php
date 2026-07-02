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

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function subcategory()
    {
        return $this->belongsTo(Subcategory::class, 'subcategory_id');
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
     * Product variants (size, color, etc.)
     */
    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    /**
     * Active variants only.
     */
    public function activeVariants()
    {
        return $this->variants()->where('is_active', true);
    }

    /**
     * Get total stock across all variants.
     */
    public function getTotalVariantStock(): int
    {
        return $this->variants()->sum('stock');
    }

    /**
     * Check if product has any variants defined.
     */
    public function hasVariants(): bool
    {
        return $this->variants()->exists();
    }


    /**
     * Example usage: $product->top_active_ad
     */
    protected $appends = ['top_active_ad', 'gallery', 'images', 'thumbnails'];

    public function getGalleryAttribute()
    {
        $specs = $this->specifications;
        if (!is_array($specs)) {
            $decoded = json_decode((string) $specs, true);
            $specs = is_array($decoded) ? $decoded : [];
        }

        // Seller products store specs as indexed array: [{key:'__gallery_images', value:'[...]'}, ...]
        // Convert to associative so key lookups work correctly.
        if (!empty($specs) && isset($specs[0]) && is_array($specs[0]) && array_key_exists('key', $specs[0])) {
            $assoc = [];
            foreach ($specs as $item) {
                if (is_array($item) && isset($item['key'])) {
                    $assoc[$item['key']] = $item['value'] ?? null;
                }
            }
            $specs = $assoc;
        }

        // Try to get gallery from various keys (including __gallery_images for seller products)
        $gallery = $specs['gallery_images'] ?? $specs['__gallery_images'] ?? $specs['gallery'] ?? $specs['images'] ?? [];

        if (is_string($gallery)) {
            $decoded = json_decode($gallery, true);
            if (is_array($decoded)) {
                $gallery = $decoded;
            } else {
                $gallery = array_filter(array_map('trim', explode(',', $gallery)));
            }
        }

        if (!is_array($gallery)) {
            $gallery = [];
        }

        $all = array_values(array_filter(array_unique(array_merge([$this->getAttributeValue('image')], $gallery))));

        // Convert all image paths to full URLs
        return array_map(function ($img) {
            if (!$img) {
                return null;
            }
            if (str_starts_with($img, 'http')) {
                return $img;
            }
            return config('app.url') . '/storage/' . $img;
        }, $all);
    }

    public function getImagesAttribute()
    {
        return $this->gallery;
    }

    public function getThumbnailsAttribute()
    {
        return $this->gallery;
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

        // Convert gallery images to URLs
        if (isset($array['gallery']) && is_array($array['gallery'])) {
            $array['gallery'] = array_map(function ($img) {
                if (!$img) return null;
                if (str_starts_with($img, 'http')) return $img;
                return config('app.url') . '/storage/' . $img;
            }, $array['gallery']);
        }

        // Convert seller profile store_logo if present
        if (isset($array['seller']) && is_array($array['seller'])) {
            if (isset($array['seller']['seller_profile']) && is_array($array['seller']['seller_profile'])) {
                if (isset($array['seller']['seller_profile']['store_logo']) && $array['seller']['seller_profile']['store_logo']) {
                    $logo = $array['seller']['seller_profile']['store_logo'];
                    if (!str_starts_with($logo, 'http')) {
                        $array['seller']['seller_profile']['store_logo'] = config('app.url') . '/storage/' . $logo;
                    }
                }
            }
        }

        return $array;
    }
}
