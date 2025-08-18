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
        'category_id',
        'subcategory_id',
        'specifications',
        'rating',
    ];

    protected $casts = [
        'specifications' => 'array',
        'rating' => 'float',
    ];

    public function cartItems()
    {
        return $this->hasMany(CartItem::class);
    }
}
