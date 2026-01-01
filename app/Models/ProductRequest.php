<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductRequest extends Model
{
    use HasFactory;

    protected $fillable = [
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

}
