<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShopeeItemModel extends Model
{
    use HasFactory;

    protected $fillable = [
        'model_id',
        'item_id',
        'shop_id',
        'model_name',
        'model_sku',
        'model_status',
        'promotion_id',
        'tier_index',
        'price_info',
        'stock_info',
        'weight',
        'package_length',
        'package_width',
        'package_height',
        'is_fulfillment_by_shopee',
        'model_payload',
    ];

    protected $casts = [
        'model_id' => 'string',
        'item_id' => 'string',
        'shop_id' => 'integer',
        'promotion_id' => 'integer',
        'tier_index' => 'array',
        'price_info' => 'array',
        'stock_info' => 'array',
        'weight' => 'decimal:3',
        'package_length' => 'integer',
        'package_width' => 'integer',
        'package_height' => 'integer',
        'is_fulfillment_by_shopee' => 'boolean',
        'model_payload' => 'array',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(ShopeeItem::class, 'item_id', 'item_id');
    }
}
