<?php

namespace App\Console\Commands;

use App\Services\Shopee\ShopeeAdsService;
use App\Services\Shopee\ShopeeShopContext;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Symfony\Component\Console\Attribute\AsCommand;
use Throwable;

#[AsCommand(name: 'shopee:ads-sync-daily-performance', description: 'Fetch Shopee CPC ads daily performance and persist it.')]
class ShopeeSyncAdsDailyPerformance extends Command
{
    protected $signature = 'shopee:ads-sync-daily-performance
        {--start= : Start date (YYYY-MM-DD), defaults to 14 days ago}
        {--end= : End date (YYYY-MM-DD), defaults to yesterday}
        {--shop-id= : Shopee shop ID (defaults to active shop)}';

    protected $description = 'Fetch Shopee CPC ads daily performance and persist it.';

    public function handle(ShopeeAdsService $adsService, ShopeeShopContext $shopContext): int
    {
        $shopIdOption = $this->option('shop-id');
        $shopId = $shopIdOption !== null && $shopIdOption !== '' ? (int) $shopIdOption : $shopContext->getActiveShopId();

        try {
            $range = $this->resolveRange(
                $this->option('start'),
                $this->option('end')
            );

            $result = $adsService->syncDailyPerformance($range['start'], $range['end'], $shopId);
        } catch (Throwable $exception) {
            $this->error('Failed to sync daily performance: ' . $exception->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Synced %d daily performance row(s) between %s and %s for shop %s.',
            $result['synced'],
            $range['start']->toDateString(),
            $range['end']->toDateString(),
            $shopId ?? 'n/a'
        ));

        if ($shopId !== null) {
            $shopContext->setActiveShopId($shopId);
        }

        return self::SUCCESS;
    }

    private function resolveRange(?string $start, ?string $end): array
    {
        $endDate = $this->parseDateOrDefault($end, CarbonImmutable::now()->subDay()->endOfDay());
        $startDate = $this->parseDateOrDefault($start, $endDate->subDays(13)->startOfDay());

        if ($startDate->greaterThan($endDate)) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        return ['start' => $startDate->startOfDay(), 'end' => $endDate->endOfDay()];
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
