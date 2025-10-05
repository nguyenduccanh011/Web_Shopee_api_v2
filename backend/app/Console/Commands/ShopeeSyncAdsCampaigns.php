<?php

namespace App\Console\Commands;

use App\Services\Shopee\ShopeeAdsService;
use Illuminate\Console\Command;
use Symfony\Component\Console\Attribute\AsCommand;
use Throwable;

#[AsCommand(name: 'shopee:ads-sync-campaigns', description: 'Fetch Shopee product-level campaign list and persist it.')]
class ShopeeSyncAdsCampaigns extends Command
{
    protected $signature = 'shopee:ads-sync-campaigns {--ad-type= : Filter campaign type (all|auto|manual)}';

    protected $description = 'Fetch Shopee product-level campaign list and persist it.';

    public function handle(ShopeeAdsService $adsService): int
    {
        $adType = $this->option('ad-type');

        try {
            $result = $adsService->syncCampaigns($adType ?: null);
        } catch (Throwable $exception) {
            $this->error('Failed to sync Shopee ads campaigns: ' . $exception->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Synced %d campaign(s).',
            $result['synced']
        ));

        if (! empty($result['campaign_ids'])) {
            $this->line('Campaign IDs: ' . implode(', ', array_slice($result['campaign_ids'], 0, 20)));
            if (count($result['campaign_ids']) > 20) {
                $this->line('... (truncated)');
            }
        }

        return self::SUCCESS;
    }
}
