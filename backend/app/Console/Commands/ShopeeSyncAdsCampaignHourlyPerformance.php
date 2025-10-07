<?php

namespace App\Console\Commands;

use App\Services\Shopee\ShopeeAdsService;
use App\Services\Shopee\ShopeeShopContext;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Symfony\Component\Console\Attribute\AsCommand;
use Throwable;

#[AsCommand(name: 'shopee:ads-sync-campaign-hourly-performance', description: 'Fetch Shopee campaign-level hourly performance and persist it.')]
class ShopeeSyncAdsCampaignHourlyPerformance extends Command
{
    protected $signature = 'shopee:ads-sync-campaign-hourly-performance
        {--campaign-ids= : CSV list of campaign IDs (optional; defaults to recent campaigns)}
        {--date= : Date (YYYY-MM-DD), defaults to yesterday}
        {--shop-id= : Shopee shop ID (defaults to active shop)}';

    protected $description = 'Fetch Shopee campaign-level hourly performance and persist it.';

    public function handle(ShopeeAdsService $adsService, ShopeeShopContext $shopContext): int
    {
        $shopIdOption = $this->option('shop-id');
        $shopId = $shopIdOption !== null && $shopIdOption !== '' ? (int) $shopIdOption : $shopContext->getActiveShopId();

        $campaignIds = $this->parseCsv($this->option('campaign-ids'));
        $campaignIds = array_values(array_filter(array_map('intval', $campaignIds), fn ($v) => $v > 0));

        try {
            $date = $this->parseDateOrDefault($this->option('date'), CarbonImmutable::now()->subDay());
            $result = $adsService->syncCampaignHourlyPerformance(
                empty($campaignIds) ? null : $campaignIds,
                $date,
                $shopId
            );
        } catch (Throwable $exception) {
            $this->error('Failed to sync campaign hourly performance: ' . $exception->getMessage());
            return self::FAILURE;
        }

        $this->info(sprintf(
            'Synced %d campaign hourly performance row(s) for %s.',
            $result['synced'],
            $date->toDateString()
        ));

        if ($shopId !== null) {
            $shopContext->setActiveShopId($shopId);
        }

        return self::SUCCESS;
    }

    private function parseCsv(?string $value): array
    {
        if ($value === null || trim($value) === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $value))));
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

