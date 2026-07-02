<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SellerProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'store_name',
        'seller_name',
        'phone',
        'gst_number',
        'address',
        'description',
        'store_logo'
    ];

    protected $casts = [
        'phone' => 'string',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Convert store_logo path to full URL
     */
    public function getStoreLogoAttribute($value)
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

        // Convert store_logo to full URL
        if (isset($array['store_logo']) && $array['store_logo'] && !str_starts_with($array['store_logo'], 'http')) {
            $array['store_logo'] = config('app.url') . '/storage/' . $array['store_logo'];
        }

        return $array;
    }

}
