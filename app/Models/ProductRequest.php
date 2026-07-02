<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'seller_id',
        'name',
        'image',
        'description',
        'price',
        'stock',
        'category_id',
        'subcategory_id',
        'specifications',
        'status',
        'admin_comment',
    ];



    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }


    protected $casts = [
        'specifications' => 'array',
    ];

    protected $appends = ['gallery'];

    // A product request belongs to one seller
    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    // A product request can have many messages (chat/comments)
    public function messages()
    {
        return $this->hasMany(RequestMessage::class, 'request_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function subcategory()
    {
        return $this->belongsTo(Subcategory::class, 'subcategory_id');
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
     * Get gallery images from specifications
     */
    public function getGalleryAttribute()
    {
        $specs = $this->specifications;
        if (!is_array($specs)) {
            $decoded = json_decode((string) $specs, true);
            $specs = is_array($decoded) ? $decoded : [];
        }

        // Seller requests often store specifications as an indexed list of
        // key/value rows: [{ key: '__gallery_images', value: '[]' }, ...].
        // Convert that structure to an associative array for gallery lookups.
        if (!empty($specs) && isset($specs[0]) && is_array($specs[0]) && array_key_exists('key', $specs[0])) {
            $assoc = [];
            foreach ($specs as $item) {
                if (is_array($item) && isset($item['key'])) {
                    $assoc[$item['key']] = $item['value'] ?? null;
                }
            }
            $specs = $assoc;
        }

        // Try to get gallery from various keys
        $gallery = $specs['gallery_images'] ?? $specs['__gallery_images'] ?? $specs['gallery'] ?? $specs['images'] ?? [];

        // Handle JSON-encoded gallery strings
        if (is_string($gallery)) {
            $decoded = json_decode($gallery, true);
            if (is_array($decoded)) {
                $gallery = $decoded;
            } else {
                // Try comma-separated format
                $gallery = array_filter(array_map('trim', explode(',', $gallery)));
            }
        }

        // Ensure gallery is an array
        if (!is_array($gallery)) {
            $gallery = [];
        }

        // Get the main image value (raw, not converted)
        $mainImage = $this->getAttributeValue('image');

        // Merge main image with gallery and remove duplicates
        $all = array_values(array_filter(array_unique(array_merge(
            $mainImage ? [$mainImage] : [],
            $gallery
        ))));

        // Convert all image paths to full URLs
        return array_map(function ($img) {
            if (!$img) {
                return null;
            }
            // If it's already a URL, return as-is
            if (str_starts_with($img, 'http')) {
                return $img;
            }
            // Otherwise convert storage path to URL
            return config('app.url') . '/storage/' . $img;
        }, $all);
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
