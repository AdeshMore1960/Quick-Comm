<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RequestMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'request_id',
        'user_id',
        'comment',
    ];

    // Each message belongs to a request
    public function request()
    {
        return $this->belongsTo(ProductRequest::class, 'request_id');
    }

    // Each message is sent by a user (admin or seller)
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
