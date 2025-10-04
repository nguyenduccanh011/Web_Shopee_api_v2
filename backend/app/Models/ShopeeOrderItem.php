<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShopeeOrderItem extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'model_original_price' => 'decimal:2',
        'model_discounted_price' => 'decimal:2',
        'model_total_price' => 'decimal:2',
        'payload' => 'array',
    ];

    public function order()
    {
        return $this->belongsTo(ShopeeOrder::class, 'shopee_order_id');
    }
}
