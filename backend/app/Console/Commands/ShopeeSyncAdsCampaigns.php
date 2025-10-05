<?php

namespace App\Console\Commands;

use App\Services\Shopee\ShopeeAdsService;
use App\Services\Shopee\ShopeeShopContext;
use Illuminate\Console\Command;
use Symfony\Component\Console\Attribute\AsCommand;
use Throwable;

#[AsCommand(name: 'shopee:ads-sync-campaigns', description: 'Fetch Shopee product-level campaign list and persist it.')]
class ShopeeSyncAdsCampaigns extends Command
{
    protected $signature = 'shopee:ads-sync-campaigns
        {--ad-type= : Filter campaign type (all|auto|manual)}
        {--shop-id= : Shopee shop ID (defaults to active shop)}';

    protected $description = 'Fetch Shopee product-level campaign list and persist it.';

    public function handle(ShopeeAdsService $adsService, ShopeeShopContext $shopContext): int
    {
        $adType = $this->option('ad-type');
        $shopIdOption = $this->option('shop-id');
        $shopId = $shopIdOption !== null && $shopIdOption !== '' ? (int) $shopIdOption : $shopContext->getActiveShopId();

        try {
            $result = $adsService->syncCampaigns($adType ?: null, $shopId);
        } catch (Throwable $exception) {
            $this->error('Failed to sync Shopee ads campaigns: ' . $exception->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Synced %d campaign(s) for shop %s.',
            $result['synced'],
            $shopId ?? 'n/a'
        ));

        if (! empty($result['campaign_ids'])) {
            if ($shopId !== null) {
                $shopContext->setActiveShopId($shopId);
            }
            $this->line('Campaign IDs: ' . implode(', ', array_slice($result['campaign_ids'], 0, 20)));
            if (count($result['campaign_ids']) > 20) {
                $this->line('... (truncated)');
            }
        }

        return self::SUCCESS;
    }
}
