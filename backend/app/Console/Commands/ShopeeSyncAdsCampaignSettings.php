<?php

namespace App\Console\Commands;

use App\Services\Shopee\ShopeeAdsService;
use App\Services\Shopee\ShopeeShopContext;
use Illuminate\Console\Command;
use Symfony\Component\Console\Attribute\AsCommand;
use Throwable;

#[AsCommand(name: 'shopee:ads-sync-campaign-settings', description: 'Fetch Shopee campaign settings and persist them.')]
class ShopeeSyncAdsCampaignSettings extends Command
{
    protected $signature = 'shopee:ads-sync-campaign-settings
        {--campaign-ids= : Comma separated campaign IDs to sync (defaults to all stored campaigns)}
        {--info-types=1,2,3,4 : Comma separated info type list (1=common,2=manual,3=auto,4=auto product)}
        {--shop-id= : Shopee shop ID (defaults to active shop)}';

    protected $description = 'Fetch Shopee campaign settings and persist them.';

    public function handle(ShopeeAdsService $adsService, ShopeeShopContext $shopContext): int
    {
        $campaignIds = $this->parseCsv($this->option('campaign-ids'));
        $infoTypes = $this->parseCsv($this->option('info-types')) ?: ['1', '2', '3', '4'];
        $shopIdOption = $this->option('shop-id');
        $shopId = $shopIdOption !== null && $shopIdOption !== '' ? (int) $shopIdOption : $shopContext->getActiveShopId();

        try {
            $result = $adsService->syncCampaignSettings($campaignIds ?: null, $infoTypes, $shopId);
        } catch (Throwable $exception) {
            $this->error('Failed to sync campaign settings: ' . $exception->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf('Synced settings for %d campaign(s) in shop %s.', $result['synced'], $shopId ?? 'n/a'));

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
}
