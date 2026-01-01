<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;
use Illuminate\Database\Eloquent\Factories\HasFactory;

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
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'is_main_admin' => 'boolean',
        'is_banned' => 'boolean',
        'dob' => 'date',
        'email_verified_at' => 'datetime',
        'banned_at' => 'datetime',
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


}
