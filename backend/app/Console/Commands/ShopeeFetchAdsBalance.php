<?php

namespace App\Console\Commands;

use App\Services\Shopee\ShopeeAdsService;
use App\Services\Shopee\ShopeeShopContext;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Symfony\Component\Console\Attribute\AsCommand;
use Throwable;

#[AsCommand(name: 'shopee:ads-balance', description: 'Fetch Shopee ads total balance and persist a snapshot.')]
class ShopeeFetchAdsBalance extends Command
{
    protected $signature = 'shopee:ads-balance {--shop-id= : Shopee shop ID (defaults to active shop)}';

    protected $description = 'Fetch Shopee ads total balance and persist a snapshot.';

    public function handle(ShopeeAdsService $adsService, ShopeeShopContext $shopContext): int
    {
        $shopIdOption = $this->option('shop-id');
        $shopId = $shopIdOption !== null && $shopIdOption !== '' ? (int) $shopIdOption : $shopContext->getActiveShopId();

        try {
            $snapshot = $adsService->syncBalance($shopId);
            $shopContext->setActiveShopId($snapshot->shop_id);
        } catch (Throwable $exception) {
            $this->error('Failed to fetch Shopee ads balance: ' . $exception->getMessage());

            return self::FAILURE;
        }

        $dataTimestamp = $snapshot->data_timestamp
            ? CarbonImmutable::createFromTimestamp($snapshot->data_timestamp)->toIso8601String()
            : 'n/a';

        $this->info(sprintf(
            'Ads total balance: %s (data timestamp: %s, fetched_at: %s, shop_id: %s)',
            $snapshot->total_balance ?? 'n/a',
            $dataTimestamp,
            $snapshot->fetched_at?->toIso8601String() ?? 'n/a',
            $snapshot->shop_id ?? 'n/a'
        ));

        return self::SUCCESS;
    }
}
