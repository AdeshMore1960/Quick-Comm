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

    public function user()
    {
        return $this->belongsTo(User::class);
    }

}
