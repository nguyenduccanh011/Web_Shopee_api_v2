<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShopeeOrderPackage extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'payload' => 'array',
        'allow_self_design_awb' => 'boolean',
        'is_split_up' => 'boolean',
        'pending_terms' => 'array',
        'status_updated_at' => 'datetime',
        'package_ship_by_date' => 'datetime',
        'pickup_done_time' => 'datetime',
        'tracking_number_expiration_at' => 'datetime',
        'recipient_address_snapshot' => 'array',
    ];

    public function order()
    {
        return $this->belongsTo(ShopeeOrder::class, 'shopee_order_id');
    }
}
