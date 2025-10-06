<?php

namespace App\Console\Commands;

use App\Services\Shopee\ShopeeInventoryService;
use App\Services\Shopee\ShopeeShopContext;
use Illuminate\Console\Command;
use RuntimeException;

class ShopeeSyncInventory extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'shopee:inventory-sync
        {--statuses=NORMAL : Comma-separated list of item statuses to include}
        {--page-size=50 : Number of items per API page (1-100)}
        {--offset=0 : Offset to start from}
        {--update-from= : Optional update_time_from (Unix timestamp)}
        {--update-to= : Optional update_time_to (Unix timestamp)}
        {--shop-id= : Shopee shop ID to sync (defaults to active shop)}
        {--without-extra : Skip fetching extra metrics (sale/views/likes)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync Shopee product inventory (base info, metrics, models) for the active shop.';

    public function handle(ShopeeInventoryService $inventoryService, ShopeeShopContext $shopContext): int
    {
        $shopOption = $this->option('shop-id');
        $shopId = $shopOption !== null && $shopOption !== '' ? (int) $shopOption : $shopContext->getActiveShopId();

        $statuses = $this->parseStatuses($this->option('statuses'));
        $pageSize = $this->normalizeIntOption('page-size', 50, 1, 100);
        $offset = max(0, (int) ($this->option('offset') ?? 0));
        $updateFrom = $this->parseTimestampOption('update-from');
        $updateTo = $this->parseTimestampOption('update-to');
        $includeExtra = ! $this->option('without-extra');

        try {
            $summary = $inventoryService->sync(
                $statuses,
                $updateFrom,
                $updateTo,
                $pageSize,
                $offset,
                $shopId,
                $includeExtra
            );
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Inventory sync finished: fetched %d, persisted %d (created %d, models %d).',
            $summary['fetched'],
            $summary['persisted'],
            $summary['created'],
            $summary['models_upserted']
        ));

        if ($summary['has_next_page'] ?? false) {
            $this->line('Next offset: ' . ($summary['next_offset'] ?? 0));
        }

        return self::SUCCESS;
    }

    /**
     * @return array<int, string>
     */
    private function parseStatuses(?string $value): array
    {
        if ($value === null || trim($value) === '') {
            return ['NORMAL'];
        }

        return array_values(array_filter(array_map(static function (string $status): string {
            return strtoupper(trim($status));
        }, explode(',', $value)), static fn (string $status) => $status !== ''));
    }

    private function parseTimestampOption(string $name): ?int
    {
        $value = $this->option($name);

        if ($value === null || $value === '') {
            return null;
        }

        if (! ctype_digit((string) $value)) {
            $this->warn(sprintf('Invalid value for --%s; ignoring.', $name));

            return null;
        }

        return (int) $value;
    }

    private function normalizeIntOption(string $name, int $default, int $min, int $max): int
    {
        $raw = $this->option($name);
        $value = $raw === null || $raw === '' ? $default : (int) $raw;

        $bounded = max($min, min($max, $value));

        if ($bounded !== $value) {
            $this->warn(sprintf('%s adjusted to %d (allowed %d-%d).', $name, $bounded, $min, $max));
        }

        return $bounded;
    }
}

