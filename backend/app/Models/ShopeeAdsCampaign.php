<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShopeeAdsCampaign extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'payload' => 'array',
        'last_synced_at' => 'datetime',
        'budget' => 'decimal:2',
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'enhanced_cpc' => 'boolean',
        'roas_target' => 'decimal:2',
        'common_info' => 'array',
        'manual_bidding_info' => 'array',
        'auto_bidding_info' => 'array',
        'auto_product_ads_info' => 'array',
    ];
}
