<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShopeeAdsCampaignHourlyPerformance extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'date' => 'date',
        'ctr' => 'decimal:4',
        'expense' => 'decimal:2',
        'broad_gmv' => 'decimal:2',
        'broad_roi' => 'decimal:4',
        'broad_cir' => 'decimal:4',
        'cr' => 'decimal:4',
        'cpc' => 'decimal:2',
        'direct_gmv' => 'decimal:2',
        'direct_roi' => 'decimal:4',
        'direct_cir' => 'decimal:4',
        'direct_cr' => 'decimal:4',
        'cpdc' => 'decimal:2',
        'payload' => 'array',
    ];
}

