<?php

namespace App\Console\Commands;

use App\Enums\ShopeeOrderStatus;
use App\Models\ShopeeToken;
use App\Services\Shopee\ShopeeClient;
use App\Services\Shopee\ShopeeOrderPersister;
use App\Services\Shopee\ShopeeTokenManager;
use App\Services\Shopee\ShopeeShopContext;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'shopee:fetch-orders', description: 'Fetch Shopee orders using stored access token, persist them, and dump summary to console.')]
class ShopeeFetchOrders extends Command
{
    protected $signature = 'shopee:fetch-orders
        {--from= : Unix timestamp for start of the range (defaults to 24h ago)}
        {--to= : Unix timestamp for end of the range (defaults to now)}
        {--range-field=update_time : Field to filter by (create_time|update_time)}
        {--page-size=50 : Number of orders per page (1-100)}
        {--cursor= : Pagination cursor from previous response}
        {--status= : Optional order status filter}
        {--request-pending : Include pending order status flag (request_order_status_pending=true)}
        {--optional-fields= : Comma-separated optional fields for order list response}
        {--logistics-channel= : Logistics channel ID filter (BR only)}
        {--detail-fields= : Comma-separated optional fields for order detail response}
        {--detail-batch-size=50 : Number of orders to request per detail call (1-50)}
        {--shop-id= : Shopee shop ID to sync (defaults to active shop)}';

    protected $description = 'Fetch Shopee orders using stored access token, persist them, and dump summary to console.';

    public function handle(
        ShopeeTokenManager $tokenManager,
        ShopeeClient $client,
        ShopeeOrderPersister $orderPersister,
        ShopeeShopContext $shopContext
    ): int {
        $shopIdOption = $this->option('shop-id');
        $shopId = $shopIdOption !== null && $shopIdOption !== '' ? (int) $shopIdOption : $shopContext->getActiveShopId();

        $token = $tokenManager->getLatestToken($shopId);

        if (! $token instanceof ShopeeToken || empty($token->access_token)) {
            $this->error('No Shopee token found for the selected shop. Complete the authorization flow first.');

            return self::FAILURE;
        }

        if ($token->willAccessTokenExpireWithin(CarbonImmutable::now()->addMinutes(5))) {
            $this->info('Refreshing access token...');
            $token = $tokenManager->refresh($token);
        }

        $shopId = $token->shop_id ?? $shopId;

        if (! $shopId) {
            $this->error('Unable to resolve shop ID from token or configuration.');

            return self::FAILURE;
        }

        $shopContext->setActiveShopId($shopId);

        $timeFrom = $this->resolveTimestampOption('from', CarbonImmutable::now()->subDay()->startOfDay());
        $timeTo = $this->resolveTimestampOption('to', CarbonImmutable::now());

        if ($timeFrom >= $timeTo) {
            $this->error('`--from` must be less than `--to`.');

            return self::FAILURE;
        }

        $rangeField = $this->option('range-field') ?: 'update_time';
        $pageSize = $this->resolvePageSize($this->option('page-size'));
        $cursor = $this->option('cursor') ?: null;
        $statusOption = $this->option('status');
        $status = $statusOption ? strtoupper((string) $statusOption) : null;

        if ($status !== null && ! in_array($status, ShopeeOrderStatus::values(), true)) {
            $this->warn(sprintf('Unknown order status `%s`. Continuing without status filter.', $statusOption));
            $status = null;
        }

        $requestPending = $this->option('request-pending') ? true : false;
        $optionalFields = $this->parseOptionalFields($this->option('optional-fields'));
        $logisticsChannel = $this->option('logistics-channel');
        $detailFields = $this->parseOptionalFields($this->option('detail-fields')) ?? $this->defaultDetailFields();
        $detailBatchSize = $this->resolveDetailBatchSize($this->option('detail-batch-size'));

        $this->info(sprintf(
            'Fetching orders for shop %s between %s and %s (%s)...',
            $shopId,
            CarbonImmutable::createFromTimestamp($timeFrom)->toIso8601String(),
            CarbonImmutable::createFromTimestamp($timeTo)->toIso8601String(),
            $rangeField
        ));

        // Prepare time windows respecting Shopee's 15-day limit
        $maxWindowSeconds = 15 * 24 * 60 * 60; // 15 days in seconds
        $windows = [];
        $cursorApplied = false;
        $startTs = $timeFrom;
        while ($startTs < $timeTo) {
            $endTs = min($timeTo, $startTs + $maxWindowSeconds - 1);
            $windows[] = [$startTs, $endTs];
            $startTs = $endTs + 1;
        }

        $totalFetched = 0;
        $newOrders = 0;
        $updatedOrders = 0;
        $syncedOrders = collect();

        foreach ($windows as $index => [$winFrom, $winTo]) {
            $this->line(sprintf(
                'Processing window %d/%d: %s -> %s',
                $index + 1,
                count($windows),
                CarbonImmutable::createFromTimestamp($winFrom)->toIso8601String(),
                CarbonImmutable::createFromTimestamp($winTo)->toIso8601String(),
            ));

            $page = 0;
            $more = true;
            $currentCursor = (!$cursorApplied && $cursor) ? $cursor : null;
            $cursorApplied = true;

            while ($more) {
                $page++;

                $response = $client->getOrderList(
                $token->access_token,
                $shopId,
                $rangeField,
                $winFrom,
                $winTo,
                $pageSize,
                $currentCursor,
                $status,
                $requestPending,
                $optionalFields,
                $logisticsChannel ? (int) $logisticsChannel : null
                );

            if (isset($response['error']) && $response['error']) {
                $this->error('Shopee API error (order list): ' . $response['error'] . ' - ' . ($response['message'] ?? ''));

                return self::FAILURE;
            }

            $payload = $response['response'] ?? $response;

            $orders = $payload['order_list'] ?? [];
            $more = (bool) ($payload['more'] ?? false);
            $nextCursor = $payload['next_cursor'] ?? null;

            if ($nextCursor === '' || $nextCursor === false) {
                $nextCursor = null;
            }

                $orderSnBatch = collect($orders)
                ->map(static fn ($order) => Arr::get($order, 'order_sn'))
                ->filter()
                ->values();

                if ($orderSnBatch->isEmpty()) {
                    $this->info(sprintf('No orders returned on page %d.', $page));

                    if (! $more || $nextCursor === null) {
                        break;
                    }

                    if ($currentCursor !== null && $currentCursor === $nextCursor) {
                        $this->warn('Next cursor is identical to current cursor; stopping to avoid infinite loop.');
                        break;
                    }

                    $currentCursor = $nextCursor;
                    continue;
                }

                $this->line(sprintf('Page %d returned %d orders. Fetching details...', $page, $orderSnBatch->count()));

                $totalFetched += $orderSnBatch->count();

                foreach ($orderSnBatch->chunk($detailBatchSize) as $detailChunk) {
                    $detailResponse = $client->getOrderDetail(
                        $token->access_token,
                        $shopId,
                        $detailChunk->all(),
                        $detailFields,
                        $requestPending
                    );

                    if (isset($detailResponse['error']) && $detailResponse['error']) {
                        $this->error('Shopee API error (order detail): ' . $detailResponse['error'] . ' - ' . ($detailResponse['message'] ?? ''));

                        return self::FAILURE;
                    }

                    $orderDetails = Arr::get($detailResponse, 'response.order_list', []);

                    if (empty($orderDetails)) {
                        $this->warn(sprintf('Detail endpoint returned no payload for chunk (%s).', $detailChunk->implode(', ')));
                        continue;
                    }

                    $packageNumbers = collect();

                    foreach ($orderDetails as $orderDetail) {
                        try {
                            [$model, $created] = $orderPersister->persist($orderDetail, $shopId, $token->main_account_id);
                            $syncedOrders->push([
                                'order_sn' => $model->order_sn,
                                'status' => $model->order_status,
                                'total' => $model->total_amount,
                            ]);

                            $packageNumbers = $packageNumbers->merge(
                                collect(Arr::get($orderDetail, 'package_list', []))
                                    ->map(static fn ($package) => Arr::get($package, 'package_number'))
                                    ->filter()
                            );

                            if ($created) {
                                $newOrders++;
                            } else {
                                $updatedOrders++;
                            }
                        } catch (\Throwable $exception) {
                            $this->error(sprintf('Failed to persist order %s: %s', Arr::get($orderDetail, 'order_sn', 'unknown'), $exception->getMessage()));

                            return self::FAILURE;
                        }
                    }

                    if ($packageNumbers->isNotEmpty()) {
                        $uniquePackageNumbers = $packageNumbers->unique()->values();

                        $this->line(sprintf(
                            'Syncing package details for %d package(s)...',
                            $uniquePackageNumbers->count()
                        ));

                        foreach ($uniquePackageNumbers->chunk(50) as $packageChunk) {
                            $packageResponse = $client->getPackageDetail(
                                $token->access_token,
                                $shopId,
                                $packageChunk->all()
                            );

                            if (isset($packageResponse['error']) && $packageResponse['error']) {
                                $this->error('Shopee API error (package detail): ' . $packageResponse['error'] . ' - ' . ($packageResponse['message'] ?? ''));

                                return self::FAILURE;
                            }

                            $packagePayloads = Arr::get($packageResponse, 'response.package_list', []);

                            if (empty($packagePayloads)) {
                                $this->warn(sprintf(
                                    'Package detail endpoint returned no payload for chunk (%s).',
                                    implode(', ', $packageChunk->all())
                                ));

                                continue;
                            }

                            $orderPersister->syncPackageDetails($packagePayloads);
                        }
                    }
                }

                if (! $more || $nextCursor === null) {
                    break;
                }

                if ($currentCursor !== null && $currentCursor === $nextCursor) {
                    $this->warn('Next cursor is identical to current cursor; stopping to avoid infinite loop.');
                    break;
                }

                $currentCursor = $nextCursor;
            }
        }

        if ($syncedOrders->isNotEmpty()) {
            $token->last_synchronized_at = CarbonImmutable::now();
            $token->save();
        }

        $this->newLine();
        $this->info(sprintf(
            'Synchronization completed. Total fetched: %d | New: %d | Updated: %d',
            $totalFetched,
            $newOrders,
            $updatedOrders
        ));

        if ($syncedOrders->isNotEmpty()) {
            $this->table(
                ['order_sn', 'status', 'total_amount'],
                $syncedOrders
                    ->take(10)
                    ->map(fn ($order) => [
                        $order['order_sn'],
                        $order['status'] ?: '-',
                        $order['total'] !== null ? (string) $order['total'] : '-',
                    ])
                    ->toArray()
            );
        }

        return self::SUCCESS;
    }

    private function resolveTimestampOption(string $name, CarbonImmutable $default): int
    {
        $value = $this->option($name);

        if ($value === null) {
            return $default->timestamp;
        }

        if (! ctype_digit((string) $value)) {
            $this->warn(sprintf('Invalid value for --%s, falling back to default.', $name));

            return $default->timestamp;
        }

        return (int) $value;
    }

    private function parseOptionalFields(?string $option): ?array
    {
        if ($option === null || trim($option) === '') {
            return null;
        }

        return array_values(array_filter(array_map('trim', explode(',', $option))));
    }

    private function resolvePageSize(mixed $value): int
    {
        $pageSize = (int) ($value ?: 50);
        $pageSize = max(1, min(100, $pageSize));

        if ($pageSize !== (int) ($value ?: 50)) {
            $this->warn('Page size adjusted to Shopee limits (1-100).');
        }

        return $pageSize;
    }

    private function resolveDetailBatchSize(mixed $value): int
    {
        $batchSize = (int) ($value ?: 50);
        $batchSize = max(1, min(50, $batchSize));

        if ($batchSize !== (int) ($value ?: 50)) {
            $this->warn('Detail batch size adjusted to Shopee limits (1-50).');
        }

        return $batchSize;
    }

    private function defaultDetailFields(): array
    {
        return [
            'buyer_user_id',
            'buyer_username',
            'note',
            'recipient_address',
            'item_list',
            'package_list',
            'payment_method',
            'price_info',
        ];
    }
}
