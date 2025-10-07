<?php

namespace App\Services\Shopee;

use App\Models\ShopeeAdsBalance;
use App\Models\ShopeeAdsCampaign;
use App\Models\ShopeeAdsDailyPerformance;
use App\Models\ShopeeToken;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use App\Services\Shopee\ShopeeShopManager;
use App\Services\Shopee\ShopeeShopContext;
use RuntimeException;

class ShopeeAdsService
{
    public function __construct(
        private readonly ShopeeClient $client,
        private readonly ShopeeTokenManager $tokenManager,
        private readonly ShopeeShopManager $shopManager,
        private readonly ShopeeShopContext $shopContext,
    ) {
    }

    public function syncBalance(?int $shopId = null): ShopeeAdsBalance
    {
        $token = $this->resolveActiveToken($shopId);

        $response = $this->client->getAdsTotalBalance($token->access_token, $token->shop_id);

        if (($response['error'] ?? null) === 'error_auth') {
            $token = $this->tokenManager->refresh($token);
            $response = $this->client->getAdsTotalBalance($token->access_token, $token->shop_id);
        }

        if (isset($response['error']) && $response['error']) {
            throw new RuntimeException(sprintf(
                'Shopee ads balance error: %s (%s)',
                $response['message'] ?? 'unknown error',
                $response['error']
            ));
        }

        $payload = $response['response'] ?? [];

        $snapshot = ShopeeAdsBalance::query()->create([
            'shop_id' => $token->shop_id,
            'total_balance' => $this->normalizeAmount(Arr::get($payload, 'total_balance')),
            'data_timestamp' => Arr::get($payload, 'data_timestamp'),
            'fetched_at' => CarbonImmutable::now(),
            'payload' => $payload,
        ]);

        $this->shopManager->touchLastSync($token->shop_id);

        return $snapshot;
    }

    public function getRecentBalances(int $limit = 10, ?int $shopId = null)
    {
        $shopId = $shopId ?? $this->shopContext->getActiveShopId();

        return ShopeeAdsBalance::query()
            ->when($shopId !== null, fn ($query) => $query->where('shop_id', $shopId))
            ->orderByDesc('fetched_at')
            ->orderByDesc('id')
            ->limit(max(1, $limit))
            ->get();
    }

    public function syncCampaigns(?string $adType = null, ?int $shopId = null): array
    {
        $token = $this->resolveActiveToken($shopId);

        $offset = 0;
        $limit = 500;
        $synced = 0;
        $campaignIds = [];
        $attemptedRefresh = false;

        while (true) {
            $response = $this->client->getProductLevelCampaignIdList(
                $token->access_token,
                $token->shop_id,
                $adType,
                $offset,
                $limit
            );

            if (($response['error'] ?? null) === 'error_auth' && ! $attemptedRefresh) {
                $token = $this->tokenManager->refresh($token);
                $attemptedRefresh = true;
                continue;
            }

            if (isset($response['error']) && $response['error']) {
                throw new RuntimeException(sprintf(
                    'Shopee ads campaign list error: %s (%s)',
                    $response['message'] ?? 'unknown error',
                    $response['error']
                ));
            }

            $payload = $response['response'] ?? [];
            $campaignList = $payload['campaign_list'] ?? [];
            $region = Arr::get($payload, 'region');

            if (empty($campaignList)) {
                if (empty($payload['has_next_page'])) {
                    break;
                }

                $offset += $limit;
                $attemptedRefresh = false;

                continue;
            }

            foreach ($campaignList as $campaign) {
                $campaignId = (int) Arr::get($campaign, 'campaign_id');

                if ($campaignId === 0) {
                    continue;
                }

                ShopeeAdsCampaign::query()->updateOrCreate(
                    [
                        'shop_id' => $token->shop_id,
                        'campaign_id' => $campaignId,
                    ],
                    [
                        'ad_type' => Arr::get($campaign, 'ad_type'),
                        'region' => $region,
                        'last_synced_at' => CarbonImmutable::now(),
                        'payload' => $campaign,
                    ]
                );

                $campaignIds[] = $campaignId;
                $synced++;
            }

            if (empty($payload['has_next_page'])) {
                break;
            }

            $offset += $limit;
            $attemptedRefresh = false;
        }

        $this->shopManager->touchLastSync($token->shop_id);

        return [
            'synced' => $synced,
            'campaign_ids' => array_values(array_unique($campaignIds)),
        ];
    }

    public function syncCampaignSettings(
        ?array $campaignIds = null,
        array $infoTypeList = ['1', '2', '3', '4'],
        ?int $shopId = null
    ): array {
        $token = $this->resolveActiveToken($shopId);

        $campaignIds = $campaignIds !== null
            ? array_values(array_filter($campaignIds))
            : ShopeeAdsCampaign::query()
                ->where('shop_id', $token->shop_id)
                ->pluck('campaign_id')
                ->all();

        $campaignIds = array_values(array_unique(array_map('intval', $campaignIds)));

        if (empty($campaignIds) || empty($infoTypeList)) {
            return ['synced' => 0];
        }

        $normalizedInfoTypes = array_values(array_filter($infoTypeList, static fn ($value) => $value !== null && $value !== '')) ?: ['1'];

        $synced = 0;
        $attemptedRefresh = false;

        foreach (array_chunk($campaignIds, 100) as $chunk) {
            $response = $this->client->getProductLevelCampaignSettingInfo(
                $token->access_token,
                $token->shop_id,
                $chunk,
                $normalizedInfoTypes
            );

            if (($response['error'] ?? null) === 'error_auth' && ! $attemptedRefresh) {
                $token = $this->tokenManager->refresh($token);
                $attemptedRefresh = true;
                continue;
            }

            if (isset($response['error']) && $response['error']) {
                throw new RuntimeException(sprintf(
                    'Shopee ads campaign setting error: %s (%s)',
                    $response['message'] ?? 'unknown error',
                    $response['error']
                ));
            }

            $payload = $response['response'] ?? [];
            $campaignList = $payload['campaign_list'] ?? [];

            if (empty($campaignList)) {
                continue;
            }

            foreach ($campaignList as $campaign) {
                $campaignId = (int) Arr::get($campaign, 'campaign_id');

                if ($campaignId === 0) {
                    continue;
                }

                $common = Arr::get($campaign, 'common_info', []);
                $manual = Arr::get($campaign, 'manual_bidding_info');
                $auto = Arr::get($campaign, 'auto_bidding_info');
                $autoProducts = Arr::get($campaign, 'auto_product_ads_info');
                $duration = Arr::get($common, 'campaign_duration', []);

                $model = ShopeeAdsCampaign::query()->firstOrNew([
                    'shop_id' => $token->shop_id,
                    'campaign_id' => $campaignId,
                ]);

                $model->fill([
                    'ad_type' => Arr::get($campaign, 'ad_type', Arr::get($common, 'ad_type', $model->ad_type)),
                    'region' => Arr::get($payload, 'region', $model->region),
                    'name' => Arr::get($common, 'ad_name'),
                    'status' => Arr::get($common, 'campaign_status'),
                    'bidding_method' => Arr::get($common, 'bidding_method'),
                    'placement' => Arr::get($common, 'campaign_placement'),
                    'budget' => $this->normalizeAmount(Arr::get($common, 'campaign_budget')),
                    'start_time' => $this->timestampToCarbon(Arr::get($duration, 'start_time')),
                    'end_time' => $this->timestampToCarbon(Arr::get($duration, 'end_time')),
                    'enhanced_cpc' => Arr::get($manual, 'enhanced_cpc'),
                    'roas_target' => $this->normalizeAmount(Arr::get($auto, 'roas_target')),
                    'common_info' => $common ?: null,
                    'manual_bidding_info' => $manual ?: null,
                    'auto_bidding_info' => $auto ?: null,
                    'auto_product_ads_info' => $autoProducts ?: null,
                    'last_synced_at' => CarbonImmutable::now(),
                ]);

                $existingPayload = $model->payload ?? [];
                $existingPayload['settings'] = $campaign;
                $model->payload = $existingPayload;

                $model->save();

                $synced++;
            }

            $attemptedRefresh = false;
        }

        $this->shopManager->touchLastSync($token->shop_id);

        return ['synced' => $synced];
    }

    public function syncDailyPerformance(CarbonImmutable $startDate, CarbonImmutable $endDate, ?int $shopId = null): array
    {
        if ($startDate->greaterThan($endDate)) {
            throw new RuntimeException('Start date must be before or equal to end date.');
        }

        if ($startDate->diffInDays($endDate) > 30) {
            throw new RuntimeException('Date range cannot exceed 31 days as per Shopee limits.');
        }

        $today = CarbonImmutable::now()->endOfDay();

        if ($endDate->greaterThan($today)) {
            throw new RuntimeException('End date cannot be in the future.');
        }

        $lowerBound = $today->subMonths(6);

        if ($startDate->lessThan($lowerBound)) {
            throw new RuntimeException('Start date cannot be earlier than 6 months ago.');
        }

        $token = $this->resolveActiveToken($shopId);

        $startString = $this->formatShopeeDate($startDate);
        $endString = $this->formatShopeeDate($endDate);

        $attemptedRefresh = false;

        $response = $this->client->getAllCpcAdsDailyPerformance(
            $token->access_token,
            $token->shop_id,
            $startString,
            $endString
        );

        if (($response['error'] ?? null) === 'error_auth' && ! $attemptedRefresh) {
            $token = $this->tokenManager->refresh($token);
            $attemptedRefresh = true;

            $response = $this->client->getAllCpcAdsDailyPerformance(
                $token->access_token,
                $token->shop_id,
                $startString,
                $endString
            );
        }

        if (isset($response['error']) && $response['error']) {
            throw new RuntimeException(sprintf(
                'Shopee ads daily performance error: %s (%s)',
                $response['message'] ?? 'unknown error',
                $response['error']
            ));
        }

        $payload = $response['response'] ?? [];

        $synced = 0;

        foreach ($payload as $entry) {
            $dateString = Arr::get($entry, 'date');
            $date = $this->parseDate($dateString);

            if (! $date instanceof CarbonImmutable) {
                continue;
            }

            ShopeeAdsDailyPerformance::query()->updateOrCreate(
                [
                    'shop_id' => $token->shop_id,
                    'date' => $date->toDateString(),
                ],
                [
                    'impression' => $this->toInt(Arr::get($entry, 'impression')),
                    'clicks' => $this->toInt(Arr::get($entry, 'clicks')),
                    'ctr' => $this->toDecimal(Arr::get($entry, 'ctr'), 4),
                    'direct_order' => $this->toInt(Arr::get($entry, 'direct_order')),
                    'broad_order' => $this->toInt(Arr::get($entry, 'broad_order')),
                    'direct_conversions' => $this->toDecimal(Arr::get($entry, 'direct_conversions'), 4),
                    'broad_conversions' => $this->toDecimal(Arr::get($entry, 'broad_conversions'), 4),
                    'direct_item_sold' => $this->toInt(Arr::get($entry, 'direct_item_sold')),
                    'broad_item_sold' => $this->toInt(Arr::get($entry, 'broad_item_sold')),
                    'direct_gmv' => $this->toDecimal(Arr::get($entry, 'direct_gmv')),
                    'broad_gmv' => $this->toDecimal(Arr::get($entry, 'broad_gmv')),
                    'expense' => $this->toDecimal(Arr::get($entry, 'expense')),
                    'cost_per_conversion' => $this->toDecimal(Arr::get($entry, 'cost_per_conversion')),
                    'direct_roas' => $this->toDecimal(Arr::get($entry, 'direct_roas'), 4),
                    'broad_roas' => $this->toDecimal(Arr::get($entry, 'broad_roas'), 4),
                    'payload' => $entry,
                ]
            );

            $synced++;
        }

        $this->shopManager->touchLastSync($token->shop_id);

        return ['synced' => $synced];
    }

    public function getDailyPerformance(int $days = 14, ?int $shopId = null): Collection
    {
        $days = max(1, min(90, $days));
        $from = CarbonImmutable::now()->subDays($days - 1)->startOfDay();
        $shopId = $shopId ?? $this->shopContext->getActiveShopId();

        return ShopeeAdsDailyPerformance::query()
            ->when($shopId !== null, fn ($query) => $query->where('shop_id', $shopId))
            ->orderByDesc('date')
            ->where('date', '>=', $from->toDateString())
            ->get();
    }

    public function getCampaigns(int $limit = 50, ?int $shopId = null): Collection
    {
        $shopId = $shopId ?? $this->shopContext->getActiveShopId();

        return ShopeeAdsCampaign::query()
            ->when($shopId !== null, fn ($query) => $query->where('shop_id', $shopId))
            ->orderByDesc('last_synced_at')
            ->orderByDesc('updated_at')
            ->limit(max(1, $limit))
            ->get();
    }

    public function syncCampaignDailyPerformance(
        ?array $campaignIds,
        CarbonImmutable $startDate,
        CarbonImmutable $endDate,
        ?int $shopId = null
    ): array {
        if ($startDate->diffInDays($endDate) > 30) {
            throw new RuntimeException('Date range cannot exceed 31 days as per Shopee limits.');
        }

        $today = CarbonImmutable::now()->endOfDay();
        if ($endDate->greaterThan($today)) {
            throw new RuntimeException('End date cannot be in the future.');
        }

        $lowerBound = $today->subMonths(6);
        if ($startDate->lessThan($lowerBound)) {
            throw new RuntimeException('Start date cannot be earlier than 6 months ago.');
        }

        $token = $this->resolveActiveToken($shopId);
        $startString = $this->formatShopeeDate($startDate);
        $endString = $this->formatShopeeDate($endDate);

        if ($campaignIds === null || empty($campaignIds)) {
            $campaignIds = ShopeeAdsCampaign::query()
                ->where('shop_id', $token->shop_id)
                ->pluck('campaign_id')
                ->map(fn ($id) => (int) $id)
                ->filter()
                ->values()
                ->all();
        }

        $synced = 0;

        foreach ($campaignIds as $cid) {
            $campaignId = (int) $cid;
            if ($campaignId <= 0) {
                continue;
            }

            $attemptedRefresh = false;
            $response = $this->client->getProductCampaignDailyPerformance(
                $token->access_token,
                $token->shop_id,
                $campaignId,
                $startString,
                $endString
            );

            if (($response['error'] ?? null) === 'error_auth' && ! $attemptedRefresh) {
                $token = $this->tokenManager->refresh($token);
                $attemptedRefresh = true;

                $response = $this->client->getProductCampaignDailyPerformance(
                    $token->access_token,
                    $token->shop_id,
                    $campaignId,
                    $startString,
                    $endString
                );
            }

            if (isset($response['error']) && $response['error']) {
                throw new RuntimeException(sprintf(
                    'Shopee ads campaign daily performance error: %s (%s) for campaign %s',
                    $response['message'] ?? 'unknown error',
                    $response['error'],
                    $campaignId
                ));
            }

            $payload = $response['response'] ?? [];
            foreach ($payload as $entry) {
                $dateString = Arr::get($entry, 'date');
                $date = $this->parseDate($dateString);
                if (! $date instanceof CarbonImmutable) {
                    continue;
                }

                $cidFromPayload = (int) ($entry['campaign_id'] ?? $campaignId);

                \App\Models\ShopeeAdsCampaignDailyPerformance::query()->updateOrCreate(
                    [
                        'shop_id' => $token->shop_id,
                        'campaign_id' => $cidFromPayload,
                        'date' => $date->toDateString(),
                    ],
                    [
                        'impression' => $this->toInt(Arr::get($entry, 'impression')),
                        'clicks' => $this->toInt(Arr::get($entry, 'clicks')),
                        'ctr' => $this->toDecimal(Arr::get($entry, 'ctr'), 4),
                        'direct_order' => $this->toInt(Arr::get($entry, 'direct_order')),
                        'broad_order' => $this->toInt(Arr::get($entry, 'broad_order')),
                        'direct_conversions' => $this->toDecimal(Arr::get($entry, 'direct_conversions'), 4),
                        'broad_conversions' => $this->toDecimal(Arr::get($entry, 'broad_conversions'), 4),
                        'direct_item_sold' => $this->toInt(Arr::get($entry, 'direct_item_sold')),
                        'broad_item_sold' => $this->toInt(Arr::get($entry, 'broad_item_sold')),
                        'direct_gmv' => $this->toDecimal(Arr::get($entry, 'direct_gmv')),
                        'broad_gmv' => $this->toDecimal(Arr::get($entry, 'broad_gmv')),
                        'expense' => $this->toDecimal(Arr::get($entry, 'expense')),
                        'cost_per_conversion' => $this->toDecimal(Arr::get($entry, 'cost_per_conversion')),
                        'direct_roas' => $this->toDecimal(Arr::get($entry, 'direct_roas'), 4),
                        'broad_roas' => $this->toDecimal(Arr::get($entry, 'broad_roas'), 4),
                        'payload' => $entry,
                    ]
                );

                $synced++;
            }
        }

        $this->shopManager->touchLastSync($token->shop_id);

        return ['synced' => $synced];
    }

    public function getCampaignDailyPerformanceSummary(int $days = 14, ?int $shopId = null, int $limit = 20): Collection
    {
        $days = max(1, min(90, $days));
        $from = CarbonImmutable::now()->subDays($days - 1)->startOfDay()->toDateString();
        $shopId = $shopId ?? $this->shopContext->getActiveShopId();

        $rows = \App\Models\ShopeeAdsCampaignDailyPerformance::query()
            ->when($shopId !== null, fn ($q) => $q->where('shop_id', $shopId))
            ->where('date', '>=', $from)
            ->get();

        $byCampaign = [];
        foreach ($rows as $r) {
            $cid = (int) $r->campaign_id;
            $agg = $byCampaign[$cid] ?? [
                'campaign_id' => $cid,
                'impressions' => 0,
                'clicks' => 0,
                'expense' => 0.0,
                'direct_gmv' => 0.0,
                'broad_gmv' => 0.0,
                'direct_orders' => 0,
                'broad_orders' => 0,
                'direct_items' => 0,
                'broad_items' => 0,
            ];

            $agg['impressions'] += (int) ($r->impression ?? 0);
            $agg['clicks'] += (int) ($r->clicks ?? 0);
            $agg['expense'] += (float) ($r->expense ?? 0);
            $agg['direct_gmv'] += (float) ($r->direct_gmv ?? 0);
            $agg['broad_gmv'] += (float) ($r->broad_gmv ?? 0);
            $agg['direct_orders'] += (int) ($r->direct_order ?? 0);
            $agg['broad_orders'] += (int) ($r->broad_order ?? 0);
            $agg['direct_items'] += (int) ($r->direct_item_sold ?? 0);
            $agg['broad_items'] += (int) ($r->broad_item_sold ?? 0);

            $byCampaign[$cid] = $agg;
        }

        // Attach campaign names if available
        $campaigns = ShopeeAdsCampaign::query()
            ->when($shopId !== null, fn ($q) => $q->where('shop_id', $shopId))
            ->pluck('name', 'campaign_id');

        $collection = collect($byCampaign)
            ->map(function ($row) use ($campaigns) {
                $row['name'] = (string) ($campaigns[$row['campaign_id']] ?? 'n/a');
                $row['ctr'] = $row['impressions'] > 0 ? round(($row['clicks'] / $row['impressions']) * 100, 2) : null;
                $row['direct_roas'] = $row['expense'] > 0 ? round($row['direct_gmv'] / $row['expense'], 2) : null;
                $row['broad_roas'] = $row['expense'] > 0 ? round($row['broad_gmv'] / $row['expense'], 2) : null;
                return $row;
            })
            ->sortByDesc(fn ($r) => (float) ($r['direct_gmv'] ?? 0))
            ->values();

        return $collection->take(max(1, $limit));
    }

    public function getHourlyPerformance(CarbonImmutable $date, ?int $shopId = null): Collection
    {
        $shopId = $shopId ?? $this->shopContext->getActiveShopId();

        return \App\Models\ShopeeAdsHourlyPerformance::query()
            ->when($shopId !== null, fn ($q) => $q->where('shop_id', $shopId))
            ->whereDate('date', $date->toDateString())
            ->orderBy('hour')
            ->get();
    }

    public function getCampaignHourlySummary(CarbonImmutable $date, ?int $shopId = null, int $limit = 20): Collection
    {
        $shopId = $shopId ?? $this->shopContext->getActiveShopId();

        $rows = \App\Models\ShopeeAdsCampaignHourlyPerformance::query()
            ->when($shopId !== null, fn ($q) => $q->where('shop_id', $shopId))
            ->whereDate('date', $date->toDateString())
            ->get();

        $byCampaign = [];
        foreach ($rows as $r) {
            $cid = (int) $r->campaign_id;
            $agg = $byCampaign[$cid] ?? [
                'campaign_id' => $cid,
                'impressions' => 0,
                'clicks' => 0,
                'expense' => 0.0,
                'direct_gmv' => 0.0,
                'broad_gmv' => 0.0,
            ];
            $agg['impressions'] += (int) ($r->impression ?? 0);
            $agg['clicks'] += (int) ($r->clicks ?? 0);
            $agg['expense'] += (float) ($r->expense ?? 0);
            $agg['direct_gmv'] += (float) ($r->direct_gmv ?? 0);
            $agg['broad_gmv'] += (float) ($r->broad_gmv ?? 0);
            $byCampaign[$cid] = $agg;
        }

        $campaigns = ShopeeAdsCampaign::query()
            ->when($shopId !== null, fn ($q) => $q->where('shop_id', $shopId))
            ->pluck('name', 'campaign_id');

        $collection = collect($byCampaign)
            ->map(function ($row) use ($campaigns) {
                $row['name'] = (string) ($campaigns[$row['campaign_id']] ?? 'n/a');
                $row['ctr'] = $row['impressions'] > 0 ? round(($row['clicks'] / $row['impressions']) * 100, 2) : null;
                $row['direct_roas'] = $row['expense'] > 0 ? round($row['direct_gmv'] / $row['expense'], 2) : null;
                $row['broad_roas'] = $row['expense'] > 0 ? round($row['broad_gmv'] / $row['expense'], 2) : null;
                return $row;
            })
            ->sortByDesc(fn ($r) => (float) ($r['direct_gmv'] ?? 0))
            ->values();

        return $collection->take(max(1, $limit));
    }

    public function syncHourlyPerformance(CarbonImmutable $date, ?int $shopId = null): array
    {
        $today = CarbonImmutable::now()->endOfDay();
        if ($date->greaterThan($today)) {
            throw new RuntimeException('Date cannot be in the future.');
        }

        $lowerBound = $today->subMonths(6);
        if ($date->lessThan($lowerBound)) {
            throw new RuntimeException('Date cannot be earlier than 6 months ago.');
        }

        $token = $this->resolveActiveToken($shopId);
        $dateString = $this->formatShopeeDate($date);

        $response = $this->client->getAllCpcAdsHourlyPerformance(
            $token->access_token,
            $token->shop_id,
            $dateString
        );

        if (($response['error'] ?? null) === 'error_auth') {
            $token = $this->tokenManager->refresh($token);
            $response = $this->client->getAllCpcAdsHourlyPerformance(
                $token->access_token,
                $token->shop_id,
                $dateString
            );
        }

        if (isset($response['error']) && $response['error']) {
            throw new RuntimeException(sprintf(
                'Shopee ads hourly performance error: %s (%s)',
                $response['message'] ?? 'unknown error',
                $response['error']
            ));
        }

        $payload = $response['response'] ?? [];
        $synced = 0;

        foreach ($payload as $entry) {
            $hour = (int) ($entry['hour'] ?? -1);
            $dateParsed = $this->parseDate($entry['date'] ?? null);
            if ($hour < 0 || $hour > 23 || ! $dateParsed instanceof CarbonImmutable) {
                continue;
            }

            \App\Models\ShopeeAdsHourlyPerformance::query()->updateOrCreate(
                [
                    'shop_id' => $token->shop_id,
                    'date' => $dateParsed->toDateString(),
                    'hour' => $hour,
                ],
                [
                    'impression' => $this->toInt($entry['impression'] ?? null),
                    'clicks' => $this->toInt($entry['clicks'] ?? null),
                    'ctr' => $this->toDecimal($entry['ctr'] ?? null, 4),
                    'direct_order' => $this->toInt($entry['direct_order'] ?? null),
                    'broad_order' => $this->toInt($entry['broad_order'] ?? null),
                    'direct_conversions' => $this->toDecimal($entry['direct_conversions'] ?? null, 4),
                    'broad_conversions' => $this->toDecimal($entry['broad_conversions'] ?? null, 4),
                    'direct_item_sold' => $this->toInt($entry['direct_item_sold'] ?? null),
                    'broad_item_sold' => $this->toInt($entry['broad_item_sold'] ?? null),
                    'direct_gmv' => $this->toDecimal($entry['direct_gmv'] ?? null),
                    'broad_gmv' => $this->toDecimal($entry['broad_gmv'] ?? null),
                    'expense' => $this->toDecimal($entry['expense'] ?? null),
                    'cost_per_conversion' => $this->toDecimal($entry['cost_per_conversion'] ?? null),
                    'direct_roas' => $this->toDecimal($entry['direct_roas'] ?? null, 4),
                    'broad_roas' => $this->toDecimal($entry['broad_roas'] ?? null, 4),
                    'payload' => $entry,
                ]
            );

            $synced++;
        }

        $this->shopManager->touchLastSync($token->shop_id);

        return ['synced' => $synced];
    }

    public function syncCampaignHourlyPerformance(
        ?array $campaignIds,
        CarbonImmutable $date,
        ?int $shopId = null
    ): array {
        $today = CarbonImmutable::now()->endOfDay();
        if ($date->greaterThan($today)) {
            throw new RuntimeException('Date cannot be in the future.');
        }

        $lowerBound = $today->subMonths(6);
        if ($date->lessThan($lowerBound)) {
            throw new RuntimeException('Date cannot be earlier than 6 months ago.');
        }

        $token = $this->resolveActiveToken($shopId);
        $dateString = $this->formatShopeeDate($date);

        if ($campaignIds === null || empty($campaignIds)) {
            $campaignIds = ShopeeAdsCampaign::query()
                ->where('shop_id', $token->shop_id)
                ->limit(100)
                ->pluck('campaign_id')
                ->map(fn ($id) => (int) $id)
                ->filter()
                ->values()
                ->all();
        }

        // chunk to 100 as per API limit
        $chunks = array_chunk(array_values($campaignIds), 100);
        $synced = 0;

        foreach ($chunks as $chunk) {
            $response = $this->client->getProductCampaignHourlyPerformance(
                $token->access_token,
                $token->shop_id,
                $chunk,
                $dateString
            );

            if (($response['error'] ?? null) === 'error_auth') {
                $token = $this->tokenManager->refresh($token);
                $response = $this->client->getProductCampaignHourlyPerformance(
                    $token->access_token,
                    $token->shop_id,
                    $chunk,
                    $dateString
                );
            }

            if (isset($response['error']) && $response['error']) {
                throw new RuntimeException(sprintf(
                    'Shopee ads campaign hourly performance error: %s (%s)',
                    $response['message'] ?? 'unknown error',
                    $response['error']
                ));
            }

            $root = $response['response'][0] ?? [];
            $campaignList = $root['campaign_list'] ?? [];

            foreach ($campaignList as $campaign) {
                $campaignId = (int) ($campaign['campaign_id'] ?? 0);
                $metricsList = $campaign['metrics_list'] ?? [];

                foreach ($metricsList as $metric) {
                    $hour = (int) ($metric['hour'] ?? -1);
                    $dateParsed = $this->parseDate($metric['date'] ?? null);
                    if ($hour < 0 || $hour > 23 || ! $dateParsed instanceof CarbonImmutable) {
                        continue;
                    }

                    \App\Models\ShopeeAdsCampaignHourlyPerformance::query()->updateOrCreate(
                        [
                            'shop_id' => $token->shop_id,
                            'campaign_id' => $campaignId,
                            'date' => $dateParsed->toDateString(),
                            'hour' => $hour,
                        ],
                        [
                            'impression' => $this->toInt($metric['impression'] ?? null),
                            'clicks' => $this->toInt($metric['clicks'] ?? null),
                            'ctr' => $this->toDecimal($metric['ctr'] ?? null, 4),
                            'expense' => $this->toDecimal($metric['expense'] ?? null),
                            'broad_gmv' => $this->toDecimal($metric['broad_gmv'] ?? null),
                            'broad_order' => $this->toInt($metric['broad_order'] ?? null),
                            'broad_order_amount' => $this->toInt($metric['broad_order_amount'] ?? null),
                            'broad_roi' => $this->toDecimal($metric['broad_roi'] ?? null, 4),
                            'broad_cir' => $this->toDecimal($metric['broad_cir'] ?? null, 4),
                            'cr' => $this->toDecimal($metric['cr'] ?? null, 4),
                            'cpc' => $this->toDecimal($metric['cpc'] ?? null),
                            'direct_order' => $this->toInt($metric['direct_order'] ?? null),
                            'direct_order_amount' => $this->toInt($metric['direct_order_amount'] ?? null),
                            'direct_gmv' => $this->toDecimal($metric['direct_gmv'] ?? null),
                            'direct_roi' => $this->toDecimal($metric['direct_roi'] ?? null, 4),
                            'direct_cir' => $this->toDecimal($metric['direct_cir'] ?? null, 4),
                            'direct_cr' => $this->toDecimal($metric['direct_cr'] ?? null, 4),
                            'cpdc' => $this->toDecimal($metric['cpdc'] ?? null),
                            'payload' => $metric,
                        ]
                    );

                    $synced++;
                }
            }
        }

        $this->shopManager->touchLastSync($token->shop_id);

        return ['synced' => $synced];
    }

    private function resolveActiveToken(?int $shopId = null): ShopeeToken
    {
        $token = $this->tokenManager->getLatestToken($shopId);

        if (! $token instanceof ShopeeToken || empty($token->access_token) || $token->shop_id === null) {
            $token = $this->tokenManager->getLatestToken();
        }

        if (! $token instanceof ShopeeToken || empty($token->access_token) || $token->shop_id === null) {
            throw new RuntimeException('Shopee access token is missing. Authorize at least one shop and try again.');
        }

        $this->shopContext->setActiveShopId($token->shop_id);
        $this->shopManager->ensureShop($token->shop_id, [
            'main_account_id' => $token->main_account_id,
        ]);

        return $token;
    }

    private function normalizeAmount(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_numeric($value)) {
            return null;
        }

        return number_format((float) $value, 2, '.', '');
    }

    private function formatShopeeDate(CarbonImmutable $date): string
    {
        return $date->format('d-m-Y');
    }

    private function parseDate(?string $value): ?CarbonImmutable
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        try {
            return CarbonImmutable::createFromFormat('d-m-Y', $value);
        } catch (\Throwable) {
            try {
                return CarbonImmutable::parse($value);
            } catch (\Throwable) {
                return null;
            }
        }
    }

    private function toInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_numeric($value)) {
            return null;
        }

        return (int) $value;
    }

    private function toDecimal(mixed $value, int $scale = 2): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_numeric($value)) {
            return null;
        }

        return number_format((float) $value, $scale, '.', '');
    }

    private function timestampToCarbon(mixed $value): ?CarbonImmutable
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return null;
        }

        $intValue = (int) $value;

        if ($intValue <= 0) {
            return null;
        }

        return CarbonImmutable::createFromTimestamp($intValue);
    }
}
