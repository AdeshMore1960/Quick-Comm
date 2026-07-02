<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;

class User extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_main_admin',
        'is_banned',
        'banned_at',
        'email_verified_at',
        'phone',
        'gender',
        'dob',
        'country',
        'state',
        'city',
        'postal_code',
        'address',
        'profile_image',
        'is_seller_approved',
        'seller_applied_at',
        'seller_rejected_at',
        'seller_rejection_reason',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'phone' => 'string',
        'is_main_admin' => 'boolean',
        'is_banned' => 'boolean',
        'is_seller_approved' => 'boolean',
        'dob' => 'date',
        'email_verified_at' => 'datetime',
        'banned_at' => 'datetime',
        'seller_applied_at' => 'datetime',
        'seller_rejected_at' => 'datetime',
    ];

    // JWTSubject methods
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }
    public function getJWTCustomClaims()
    {
        return [];
    }

    public function productRequests()
    {
        return $this->hasMany(ProductRequest::class, 'seller_id');
    }

    public function requestMessages()
    {
        return $this->hasMany(RequestMessage::class, 'user_id');
    }

    public function sellerProfile()
    {
        return $this->hasOne(SellerProfile::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class, 'seller_id');
    }

    /**
     * Convert profile_image path to full URL
     */
    public function getProfileImageAttribute($value)
    {
        if (!$value) {
            return null;
        }

        // If it's already a URL, return as-is
        if (str_starts_with($value, 'http')) {
            return $value;
        }

        // Convert relative path to full URL using the current request host when available.
        return $this->storageUrl($value);
    }

    private function storageUrl(string $path): string
    {
        $normalizedPath = ltrim($path, '/');
        if (Str::startsWith($normalizedPath, 'storage/')) {
            $normalizedPath = substr($normalizedPath, strlen('storage/'));
        }

        $baseUrl = request()?->getSchemeAndHttpHost() ?: rtrim((string) config('app.url'), '/');

        return rtrim($baseUrl, '/') . '/storage/' . $normalizedPath;
    }

    /**
     * Convert model to array with image URLs
     */
    public function toArray()
    {
        $array = parent::toArray();

        // Convert profile_image to full URL
        if (isset($array['profile_image']) && $array['profile_image'] && !str_starts_with($array['profile_image'], 'http')) {
            $array['profile_image'] = $this->storageUrl((string) $array['profile_image']);
        }

        // Convert seller_profile store_logo if present
        if (isset($array['seller_profile']) && is_array($array['seller_profile'])) {
            if (isset($array['seller_profile']['store_logo']) && $array['seller_profile']['store_logo']) {
                $logo = $array['seller_profile']['store_logo'];
                if (!str_starts_with($logo, 'http')) {
                    $array['seller_profile']['store_logo'] = $this->storageUrl((string) $logo);
                }
            }
        }

        return $array;
    }

}
