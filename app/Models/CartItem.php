<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CartItem extends Model
{
    protected $table = 'cart_items';

    protected $fillable = [
        'user_id',
        'product_id',
        'quantity',
    ];

    protected $attributes = [
        'quantity' => 1,
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    // Subtotal (price × qty)
    public function getSubtotalAttribute()
    {
        return $this->product ? $this->product->price * $this->quantity : 0;
    }
}
