<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShopeeOrder extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'cod' => 'boolean',
        'total_amount' => 'decimal:2',
        'payload' => 'array',
        'placed_at' => 'datetime',
        'updated_at_remote' => 'datetime',
        'ship_by_date' => 'datetime',
        'last_synced_at' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(ShopeeOrderItem::class);
    }

    public function packages()
    {
        return $this->hasMany(ShopeeOrderPackage::class);
    }
}
