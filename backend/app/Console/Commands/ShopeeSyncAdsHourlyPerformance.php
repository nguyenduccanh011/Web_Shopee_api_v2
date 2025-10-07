<?php

namespace App\Console\Commands;

use App\Services\Shopee\ShopeeAdsService;
use App\Services\Shopee\ShopeeShopContext;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Symfony\Component\Console\Attribute\AsCommand;
use Throwable;

#[AsCommand(name: 'shopee:ads-sync-hourly-performance', description: 'Fetch Shopee shop-level hourly performance and persist it.')]
class ShopeeSyncAdsHourlyPerformance extends Command
{
    protected $signature = 'shopee:ads-sync-hourly-performance
        {--date= : Date (YYYY-MM-DD), defaults to yesterday}
        {--shop-id= : Shopee shop ID (defaults to active shop)}';

    protected $description = 'Fetch Shopee shop-level hourly performance and persist it.';

    public function handle(ShopeeAdsService $adsService, ShopeeShopContext $shopContext): int
    {
        $shopIdOption = $this->option('shop-id');
        $shopId = $shopIdOption !== null && $shopIdOption !== '' ? (int) $shopIdOption : $shopContext->getActiveShopId();

        try {
            $date = $this->parseDateOrDefault($this->option('date'), CarbonImmutable::now()->subDay());
            $result = $adsService->syncHourlyPerformance($date, $shopId);
        } catch (Throwable $exception) {
            $this->error('Failed to sync hourly performance: ' . $exception->getMessage());
            return self::FAILURE;
        }

        $this->info(sprintf(
            'Synced %d hourly performance row(s) for %s.',
            $result['synced'],
            $date->toDateString()
        ));

        if ($shopId !== null) {
            $shopContext->setActiveShopId($shopId);
        }

        return self::SUCCESS;
    }

    private function parseDateOrDefault(?string $value, CarbonImmutable $default): CarbonImmutable
    {
        if ($value === null || trim($value) === '') {
            return $default;
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (Throwable) {
            return $default;
        }
    }
}

