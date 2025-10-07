<?php

namespace App\Console\Commands;

use App\Services\Shopee\ShopeeAdsService;
use App\Services\Shopee\ShopeeShopContext;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Symfony\Component\Console\Attribute\AsCommand;
use Throwable;

#[AsCommand(name: 'shopee:ads-sync-campaign-daily-performance', description: 'Fetch Shopee campaign daily performance and persist it.')]
class ShopeeSyncAdsCampaignDailyPerformance extends Command
{
    protected $signature = 'shopee:ads-sync-campaign-daily-performance
        {--campaign-ids= : CSV list of campaign IDs (optional; defaults to all)}
        {--start= : Start date (YYYY-MM-DD), defaults to 14 days ago}
        {--end= : End date (YYYY-MM-DD), defaults to yesterday}
        {--shop-id= : Shopee shop ID (defaults to active shop)}';

    protected $description = 'Fetch Shopee campaign daily performance and persist it.';

    public function handle(ShopeeAdsService $adsService, ShopeeShopContext $shopContext): int
    {
        $shopIdOption = $this->option('shop-id');
        $shopId = $shopIdOption !== null && $shopIdOption !== '' ? (int) $shopIdOption : $shopContext->getActiveShopId();

        $campaignIds = $this->parseCsv($this->option('campaign-ids'));
        $campaignIds = array_values(array_filter(array_map('intval', $campaignIds), fn ($v) => $v > 0));

        try {
            $range = $this->resolveRange(
                $this->option('start'),
                $this->option('end')
            );

            $result = $adsService->syncCampaignDailyPerformance(
                empty($campaignIds) ? null : $campaignIds,
                $range['start'],
                $range['end'],
                $shopId
            );
        } catch (Throwable $exception) {
            $this->error('Failed to sync campaign daily performance: ' . $exception->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Synced %d campaign daily performance row(s) between %s and %s for shop %s.',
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

