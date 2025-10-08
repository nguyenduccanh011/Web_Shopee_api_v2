<?php

namespace App\Services\Shopee;

use App\Models\ShopeeShop;
use App\Models\ShopeeToken;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;

class ShopeeShopManager
{
    public function ensureShop(int $shopId, array $attributes = []): ShopeeShop
    {
        $payload = [
            'main_account_id' => Arr::get($attributes, 'main_account_id'),
            'region' => Arr::get($attributes, 'region'),
            'name' => Arr::get($attributes, 'name'),
            'status' => Arr::get($attributes, 'status'),
            'last_authorized_at' => Arr::get($attributes, 'last_authorized_at') ?: CarbonImmutable::now(),
        ];

        if ($metadata = Arr::get($attributes, 'metadata')) {
            $payload['metadata'] = $metadata;
        }

        if ($lastSyncedAt = Arr::get($attributes, 'last_synchronized_at')) {
            $payload['last_synchronized_at'] = $lastSyncedAt;
        }

        return ShopeeShop::query()->updateOrCreate(
            ['shop_id' => $shopId],
            array_filter($payload, static fn ($value) => $value !== null)
        );
    }

    public function touchLastSync(int $shopId): void
    {
        ShopeeShop::query()
            ->where('shop_id', $shopId)
            ->update(['last_synchronized_at' => CarbonImmutable::now()]);
    }

    public function listShops()
    {
        return ShopeeShop::query()->orderBy('name')->orderBy('shop_id')->get();
    }

    public function listShopsByEnvironment(string $environment)
    {
        $env = strtolower($environment) === 'sandbox' ? 'sandbox' : 'production';

        return ShopeeShop::query()
            ->whereIn('shop_id', function ($q) use ($env) {
                $q->select('shop_id')
                    ->from((new ShopeeToken())->getTable())
                    ->where('environment', $env)
                    ->whereNotNull('shop_id');
            })
            ->orderBy('name')
            ->orderBy('shop_id')
            ->get();
    }
}
