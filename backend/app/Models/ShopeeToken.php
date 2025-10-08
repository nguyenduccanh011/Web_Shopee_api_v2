<?php

namespace App\Models;

use Carbon\CarbonInterface;
use App\Models\ShopeeShop;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShopeeToken extends Model
{
    use HasFactory;

    protected $fillable = [
        'environment',
        'shop_id',
        'main_account_id',
        'access_token',
        'refresh_token',
        'authorization_code',
        'access_token_expires_at',
        'refresh_token_expires_at',
        'last_synchronized_at',
    ];

    protected $casts = [
        'environment' => 'string',
        'shop_id' => 'integer',
        'main_account_id' => 'integer',
        'access_token_expires_at' => 'datetime',
        'refresh_token_expires_at' => 'datetime',
        'last_synchronized_at' => 'datetime',
    ];

    public function isAccessTokenExpired(): bool
    {
        $expiresAt = $this->access_token_expires_at;

        if ($expiresAt === null) {
            return true;
        }

        return $expiresAt->lessThanOrEqualTo(now());
    }

    public function willAccessTokenExpireWithin(CarbonInterface $threshold): bool
    {
        $expiresAt = $this->access_token_expires_at;

        if ($expiresAt === null) {
            return true;
        }

        return $expiresAt->lessThanOrEqualTo($threshold);
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(ShopeeShop::class, 'shop_id', 'shop_id');
    }
}
