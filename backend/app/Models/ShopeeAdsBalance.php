<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShopeeAdsBalance extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'payload' => 'array',
        'fetched_at' => 'datetime',
        'data_timestamp' => 'integer',
        'total_balance' => 'decimal:2',
    ];
}
