<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'product_name',
        'total_price',
        'currency',
        'external_ref',
        'md5_hash',
        'qr_payload',
        'deeplink',
        'status',
    ];
}
