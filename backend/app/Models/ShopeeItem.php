<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShopeeItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'item_id',
        'shop_id',
        'main_account_id',
        'category_id',
        'item_status',
        'item_name',
        'item_sku',
        'description_type',
        'description',
        'has_model',
        'is_fulfillment_by_shopee',
        'is_kit',
        'deboost',
        'is_preorder',
        'days_to_ship',
        'weight',
        'package_length',
        'package_width',
        'package_height',
        'price_info',
        'images',
        'promotion_images',
        'logistic_info',
        'stock_info',
        'tier_variation',
        'standardise_tier_variation',
        'attributes',
        'brand',
        'videos',
        'tags',
        'complaint_policy',
        'tax_info',
        'compatibility_info',
        'certification_info',
        'advance_stock',
        'sale',
        'views',
        'likes',
        'rating_star',
        'comment_count',
        'item_created_at',
        'item_updated_at',
        'scheduled_publish_time',
        'synced_at',
        'list_payload',
        'base_payload',
        'extra_payload',
    ];

    protected $casts = [
        'item_id' => 'string',
        'shop_id' => 'integer',
        'main_account_id' => 'integer',
        'category_id' => 'integer',
        'has_model' => 'boolean',
        'is_fulfillment_by_shopee' => 'boolean',
        'is_kit' => 'boolean',
        'deboost' => 'boolean',
        'is_preorder' => 'boolean',
        'days_to_ship' => 'integer',
        'weight' => 'decimal:3',
        'package_length' => 'integer',
        'package_width' => 'integer',
        'package_height' => 'integer',
        'price_info' => 'array',
        'images' => 'array',
        'promotion_images' => 'array',
        'logistic_info' => 'array',
        'stock_info' => 'array',
        'tier_variation' => 'array',
        'standardise_tier_variation' => 'array',
        'attributes' => 'array',
        'brand' => 'array',
        'videos' => 'array',
        'tags' => 'array',
        'complaint_policy' => 'array',
        'tax_info' => 'array',
        'compatibility_info' => 'array',
        'certification_info' => 'array',
        'advance_stock' => 'array',
        'sale' => 'integer',
        'views' => 'integer',
        'likes' => 'integer',
        'rating_star' => 'decimal:2',
        'comment_count' => 'integer',
        'item_created_at' => 'datetime',
        'item_updated_at' => 'datetime',
        'scheduled_publish_time' => 'datetime',
        'synced_at' => 'datetime',
        'list_payload' => 'array',
        'base_payload' => 'array',
        'extra_payload' => 'array',
    ];

    public function models(): HasMany
    {
        return $this->hasMany(ShopeeItemModel::class, 'item_id', 'item_id');
    }
}
