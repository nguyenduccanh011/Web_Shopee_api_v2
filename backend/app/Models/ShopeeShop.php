<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShopeeShop extends Model
{
    use HasFactory;

    protected $fillable = [
        'shop_id',
        'main_account_id',
        'region',
        'name',
        'status',
        'last_authorized_at',
        'last_synchronized_at',
        'metadata',
    ];

    protected $casts = [
        'shop_id' => 'integer',
        'main_account_id' => 'integer',
        'last_authorized_at' => 'datetime',
        'last_synchronized_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function tokens()
    {
        return $this->hasMany(ShopeeToken::class, 'shop_id', 'shop_id');
    }
}
