<?php

namespace App\Console\Commands;

use App\Services\Shopee\ShopeeAdsService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Symfony\Component\Console\Attribute\AsCommand;
use Throwable;

#[AsCommand(name: 'shopee:ads-balance', description: 'Fetch Shopee ads total balance and persist a snapshot.')]
class ShopeeFetchAdsBalance extends Command
{
    protected $signature = 'shopee:ads-balance';

    protected $description = 'Fetch Shopee ads total balance and persist a snapshot.';

    public function handle(ShopeeAdsService $adsService): int
    {
        try {
            $snapshot = $adsService->syncBalance();
        } catch (Throwable $exception) {
            $this->error('Failed to fetch Shopee ads balance: ' . $exception->getMessage());

            return self::FAILURE;
        }

        $dataTimestamp = $snapshot->data_timestamp
            ? CarbonImmutable::createFromTimestamp($snapshot->data_timestamp)->toIso8601String()
            : 'n/a';

        $this->info(sprintf(
            'Ads total balance: %s (data timestamp: %s, fetched_at: %s)',
            $snapshot->total_balance ?? 'n/a',
            $dataTimestamp,
            $snapshot->fetched_at?->toIso8601String() ?? 'n/a'
        ));

        return self::SUCCESS;
    }
}
