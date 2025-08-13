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
        'category',
        'subcategory',
        'specifications',
    ];

    protected $casts = [
        'specifications' => 'array',
    ];

    public function cartItems()
    {
        return $this->hasMany(CartItem::class);
    }
}
