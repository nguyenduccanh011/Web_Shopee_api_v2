<?php

namespace App\Services\Shopee;

use Illuminate\Support\Facades\Http;

class ShopeeClient
{
    private const PRODUCTION_HOST = 'https://partner.shopeemobile.com';
    private const SANDBOX_HOST = 'https://openplatform.sandbox.test-stable.shopee.sg';

    public function __construct(private readonly ShopeeSignature $signature)
    {
    }

    public function getAuthorizationUrl(string $redirectUrl, ?int $timestamp = null): string
    {
        $timestamp ??= time();
        $path = '/api/v2/shop/auth_partner';
        $query = $this->signedQuery($path, $timestamp);
        $env = config('shopee.env', config('shopee.use_sandbox') ? 'sandbox' : 'production');
        $query['redirect'] = $this->appendQuery($redirectUrl, ['env' => $env]);

        return $this->host() . $path . '?' . http_build_query($query);
    }

    public function exchangeToken(string $code, ?int $shopId = null, ?int $mainAccountId = null): array
    {
        $timestamp = time();
        $path = '/api/v2/auth/token/get';
        $query = $this->signedQuery($path, $timestamp);
        $body = array_filter([
            'code' => $code,
            'shop_id' => $shopId,
            'main_account_id' => $mainAccountId,
            'partner_id' => (int) config('shopee.partner_id'),
        ], static fn ($value) => $value !== null);

        $response = Http::timeout(config('shopee.timeout', 30))
            ->withHeaders($this->commonHeaders())
            ->post($this->host() . $path . '?' . http_build_query($query), $body);

        return $response->json();
    }

    public function refreshToken(string $refreshToken, ?int $shopId = null, ?int $merchantId = null): array
    {
        $timestamp = time();
        $path = '/api/v2/auth/access_token/get';
        $query = $this->signedQuery($path, $timestamp);
        $body = array_filter([
            'refresh_token' => $refreshToken,
            'partner_id' => (int) config('shopee.partner_id'),
            'shop_id' => $shopId,
            'merchant_id' => $merchantId,
        ], static fn ($value) => $value !== null);

        $response = Http::timeout(config('shopee.timeout', 30))
            ->withHeaders($this->commonHeaders())
            ->post($this->host() . $path . '?' . http_build_query($query), $body);

        return $response->json();
    }

    public function getShopInfo(string $accessToken, int $shopId): array
    {
        $timestamp = time();
        $path = '/api/v2/shop/get_shop_info';
        $query = array_merge(
            $this->signedQuery($path, $timestamp, [
                ShopeeSignature::CONTEXT_ACCESS_TOKEN => $accessToken,
                ShopeeSignature::CONTEXT_SHOP_ID => $shopId,
            ]),
            [
                'access_token' => $accessToken,
                'shop_id' => $shopId,
            ]
        );

        $response = Http::timeout(config('shopee.timeout', 30))
            ->withHeaders($this->commonHeaders())
            ->get($this->host() . $path, $query);

        return $response->json();
    }

    public function getProductLevelCampaignIdList(string $accessToken, int $shopId, ?string $adType = null, int $offset = 0, int $limit = 500): array
    {
        $timestamp = time();
        $path = '/api/v2/ads/get_product_level_campaign_id_list';
        $limit = max(1, min(5000, $limit));
        $query = array_filter(
            array_merge(
                $this->signedQuery($path, $timestamp, [
                    ShopeeSignature::CONTEXT_ACCESS_TOKEN => $accessToken,
                    ShopeeSignature::CONTEXT_SHOP_ID => $shopId,
                ]),
                [
                    'access_token' => $accessToken,
                    'shop_id' => $shopId,
                    'ad_type' => $adType,
                    'offset' => $offset,
                    'limit' => $limit,
                ]
            ),
            static fn ($value) => $value !== null && $value !== ''
        );

        $response = Http::timeout(config('shopee.timeout', 30))
            ->withHeaders($this->commonHeaders())
            ->get($this->host() . $path, $query);

        return $response->json();
    }

    public function getProductLevelCampaignSettingInfo(string $accessToken, int $shopId, array $campaignIdList, array $infoTypeList): array
    {
        if (empty($campaignIdList) || empty($infoTypeList)) {
            return [];
        }

        $timestamp = time();
        $path = '/api/v2/ads/get_product_level_campaign_setting_info';
        $query = array_merge(
            $this->signedQuery($path, $timestamp, [
                ShopeeSignature::CONTEXT_ACCESS_TOKEN => $accessToken,
                ShopeeSignature::CONTEXT_SHOP_ID => $shopId,
            ]),
            [
                'access_token' => $accessToken,
                'shop_id' => $shopId,
                'campaign_id_list' => implode(',', $campaignIdList),
                'info_type_list' => implode(',', $infoTypeList),
            ]
        );

        $response = Http::timeout(config('shopee.timeout', 30))
            ->withHeaders($this->commonHeaders())
            ->get($this->host() . $path, $query);

        return $response->json();
    }

    public function getProductCampaignDailyPerformance(string $accessToken, int $shopId, int $campaignId, string $startDate, string $endDate): array
    {
        $timestamp = time();
        $path = '/api/v2/ads/get_product_campaign_daily_performance';
        $query = array_merge(
            $this->signedQuery($path, $timestamp, [
                ShopeeSignature::CONTEXT_ACCESS_TOKEN => $accessToken,
                ShopeeSignature::CONTEXT_SHOP_ID => $shopId,
            ]),
            [
                'access_token' => $accessToken,
                'shop_id' => $shopId,
                'campaign_id' => $campaignId,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ]
        );

        $response = Http::timeout(config('shopee.timeout', 60))
            ->withHeaders($this->commonHeaders())
            ->get($this->host() . $path, $query);

        return $response->json();
    }

    public function getAllCpcAdsHourlyPerformance(string $accessToken, int $shopId, string $performanceDate): array
    {
        $timestamp = time();
        $path = '/api/v2/ads/get_all_cpc_ads_hourly_performance';
        $query = array_merge(
            $this->signedQuery($path, $timestamp, [
                ShopeeSignature::CONTEXT_ACCESS_TOKEN => $accessToken,
                ShopeeSignature::CONTEXT_SHOP_ID => $shopId,
            ]),
            [
                'access_token' => $accessToken,
                'shop_id' => $shopId,
                'performance_date' => $performanceDate,
            ]
        );

        $response = Http::timeout(config('shopee.timeout', 60))
            ->withHeaders($this->commonHeaders())
            ->get($this->host() . $path, $query);

        return $response->json();
    }

    public function getProductCampaignHourlyPerformance(string $accessToken, int $shopId, array $campaignIdList, string $performanceDate): array
    {
        if (empty($campaignIdList)) {
            return [];
        }

        $timestamp = time();
        $path = '/api/v2/ads/get_product_campaign_hourly_performance';
        $query = array_merge(
            $this->signedQuery($path, $timestamp, [
                ShopeeSignature::CONTEXT_ACCESS_TOKEN => $accessToken,
                ShopeeSignature::CONTEXT_SHOP_ID => $shopId,
            ]),
            [
                'access_token' => $accessToken,
                'shop_id' => $shopId,
                'campaign_id_list' => implode(',', array_map('intval', $campaignIdList)),
                'performance_date' => $performanceDate,
            ]
        );

        $response = Http::timeout(config('shopee.timeout', 60))
            ->withHeaders($this->commonHeaders())
            ->get($this->host() . $path, $query);

        return $response->json();
    }

    public function getAllCpcAdsDailyPerformance(string $accessToken, int $shopId, string $startDate, string $endDate): array
    {
        $timestamp = time();
        $path = '/api/v2/ads/get_all_cpc_ads_daily_performance';
        $query = array_merge(
            $this->signedQuery($path, $timestamp, [
                ShopeeSignature::CONTEXT_ACCESS_TOKEN => $accessToken,
                ShopeeSignature::CONTEXT_SHOP_ID => $shopId,
            ]),
            [
                'access_token' => $accessToken,
                'shop_id' => $shopId,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ]
        );

        $response = Http::timeout(config('shopee.timeout', 60))
            ->withHeaders($this->commonHeaders())
            ->get($this->host() . $path, $query);

        return $response->json();
    }

    public function getAdsTotalBalance(string $accessToken, int $shopId): array
    {
        $timestamp = time();
        $path = '/api/v2/ads/get_total_balance';
        $query = array_merge(
            $this->signedQuery($path, $timestamp, [
                ShopeeSignature::CONTEXT_ACCESS_TOKEN => $accessToken,
                ShopeeSignature::CONTEXT_SHOP_ID => $shopId,
            ]),
            [
                'access_token' => $accessToken,
                'shop_id' => $shopId,
            ]
        );

        $response = Http::timeout(config('shopee.timeout', 30))
            ->withHeaders($this->commonHeaders())
            ->get($this->host() . $path, $query);

        return $response->json();
    }

    public function getOrderList(string $accessToken, int $shopId, string $timeRangeField, int $timeFrom, int $timeTo, int $pageSize = 50, ?string $cursor = null, ?string $orderStatus = null, bool $requestOrderStatusPending = false, array|string|null $responseOptionalFields = null, ?int $logisticsChannelId = null): array
    {
        $timestamp = time();
        $path = '/api/v2/order/get_order_list';
        $optionalFields = is_array($responseOptionalFields)
            ? implode(',', array_filter($responseOptionalFields))
            : $responseOptionalFields;

        $query = array_filter(
            array_merge(
                $this->signedQuery($path, $timestamp, [
                    ShopeeSignature::CONTEXT_ACCESS_TOKEN => $accessToken,
                    ShopeeSignature::CONTEXT_SHOP_ID => $shopId,
                ]),
                [
                    'access_token' => $accessToken,
                    'shop_id' => $shopId,
                    'time_range_field' => $timeRangeField,
                    'time_from' => $timeFrom,
                    'time_to' => $timeTo,
                    'page_size' => $pageSize,
                    'cursor' => $cursor,
                    'order_status' => $orderStatus,
                    'response_optional_fields' => $optionalFields,
                    'request_order_status_pending' => $requestOrderStatusPending ? 'true' : null,
                    'logistics_channel_id' => $logisticsChannelId,
                ]
            ),
            static fn ($value) => $value !== null && $value !== ''
        );

        $response = Http::timeout(config('shopee.timeout', 30))
            ->withHeaders($this->commonHeaders())
            ->get($this->host() . $path, $query);

        return $response->json();
    }

    public function getOrderDetail(string $accessToken, int $shopId, array $orderSnList, array|string|null $responseOptionalFields = null, bool $requestOrderStatusPending = false): array
    {
        if (empty($orderSnList)) {
            return [];
        }

        $timestamp = time();
        $path = '/api/v2/order/get_order_detail';
        $optionalFields = is_array($responseOptionalFields)
            ? implode(',', array_filter($responseOptionalFields))
            : $responseOptionalFields;

        $query = array_filter(
            array_merge(
                $this->signedQuery($path, $timestamp, [
                    ShopeeSignature::CONTEXT_ACCESS_TOKEN => $accessToken,
                    ShopeeSignature::CONTEXT_SHOP_ID => $shopId,
                ]),
                [
                    'access_token' => $accessToken,
                    'shop_id' => $shopId,
                    'order_sn_list' => implode(',', $orderSnList),
                    'response_optional_fields' => $optionalFields,
                    'request_order_status_pending' => $requestOrderStatusPending ? 'true' : null,
                ]
            ),
            static fn ($value) => $value !== null && $value !== ''
        );

        $response = Http::timeout(config('shopee.timeout', 30))
            ->withHeaders($this->commonHeaders())
            ->get($this->host() . $path, $query);

        return $response->json();
    }

    public function getItemList(string $accessToken, int $shopId, int $offset = 0, int $pageSize = 50, array $itemStatus = ['NORMAL'], ?int $updateTimeFrom = null, ?int $updateTimeTo = null): array
    {
        $timestamp = time();
        $path = '/api/v2/product/get_item_list';
        $normalizedOffset = max(0, $offset);
        $normalizedPageSize = max(1, min(100, $pageSize));
        $statuses = array_values(array_filter(array_map(
            static fn ($status) => strtoupper((string) $status),
            $itemStatus
        ), static fn ($status) => $status !== ''));

        if (empty($statuses)) {
            $statuses = ['NORMAL'];
        }

        $baseQuery = array_merge(
            $this->signedQuery($path, $timestamp, [
                ShopeeSignature::CONTEXT_ACCESS_TOKEN => $accessToken,
                ShopeeSignature::CONTEXT_SHOP_ID => $shopId,
            ]),
            array_filter([
                'access_token' => $accessToken,
                'shop_id' => $shopId,
                'offset' => $normalizedOffset,
                'page_size' => $normalizedPageSize,
                'update_time_from' => $updateTimeFrom,
                'update_time_to' => $updateTimeTo,
            ], static fn ($value) => $value !== null)
        );

        $querySegments = [];
        foreach ($baseQuery as $key => $value) {
            $querySegments[] = sprintf('%s=%s', rawurlencode((string) $key), rawurlencode((string) $value));
        }
        foreach ($statuses as $status) {
            $querySegments[] = 'item_status=' . rawurlencode($status);
        }

        $url = $this->host() . $path . '?' . implode('&', $querySegments);
        $response = Http::timeout(config('shopee.timeout', 30))
            ->withHeaders($this->commonHeaders())
            ->get($url);

        return $response->json();
    }

    public function getItemBaseInfo(string $accessToken, int $shopId, array $itemIds, bool $needTaxInfo = false, bool $needComplaintPolicy = false): array
    {
        if (empty($itemIds)) {
            return [];
        }

        $timestamp = time();
        $path = '/api/v2/product/get_item_base_info';
        $query = array_merge(
            $this->signedQuery($path, $timestamp, [
                ShopeeSignature::CONTEXT_ACCESS_TOKEN => $accessToken,
                ShopeeSignature::CONTEXT_SHOP_ID => $shopId,
            ]),
            array_filter([
                'access_token' => $accessToken,
                'shop_id' => $shopId,
                'item_id_list' => $this->buildItemIdList($itemIds),
                'need_tax_info' => $needTaxInfo ? 'true' : null,
                'need_complaint_policy' => $needComplaintPolicy ? 'true' : null,
            ], static fn ($value) => $value !== null)
        );

        $response = Http::timeout(config('shopee.timeout', 30))
            ->withHeaders($this->commonHeaders())
            ->get($this->host() . $path, $query);

        return $response->json();
    }

    public function getItemExtraInfo(string $accessToken, int $shopId, array $itemIds): array
    {
        if (empty($itemIds)) {
            return [];
        }

        $timestamp = time();
        $path = '/api/v2/product/get_item_extra_info';
        $query = array_merge(
            $this->signedQuery($path, $timestamp, [
                ShopeeSignature::CONTEXT_ACCESS_TOKEN => $accessToken,
                ShopeeSignature::CONTEXT_SHOP_ID => $shopId,
            ]),
            [
                'access_token' => $accessToken,
                'shop_id' => $shopId,
                'item_id_list' => $this->buildItemIdList($itemIds),
            ]
        );

        $response = Http::timeout(config('shopee.timeout', 30))
            ->withHeaders($this->commonHeaders())
            ->get($this->host() . $path, $query);

        return $response->json();
    }

    public function getModelList(string $accessToken, int $shopId, int|string $itemId): array
    {
        $timestamp = time();
        $path = '/api/v2/product/get_model_list';
        $query = array_merge(
            $this->signedQuery($path, $timestamp, [
                ShopeeSignature::CONTEXT_ACCESS_TOKEN => $accessToken,
                ShopeeSignature::CONTEXT_SHOP_ID => $shopId,
            ]),
            [
                'access_token' => $accessToken,
                'shop_id' => $shopId,
                'item_id' => (string) $itemId,
            ]
        );

        $response = Http::timeout(config('shopee.timeout', 30))
            ->withHeaders($this->commonHeaders())
            ->get($this->host() . $path, $query);

        return $response->json();
    }

    public function getPackageDetail(string $accessToken, int $shopId, array $packageNumberList): array
    {
        if (empty($packageNumberList)) {
            return [];
        }

        $timestamp = time();
        $path = '/api/v2/order/get_package_detail';
        $query = array_merge(
            $this->signedQuery($path, $timestamp, [
                ShopeeSignature::CONTEXT_ACCESS_TOKEN => $accessToken,
                ShopeeSignature::CONTEXT_SHOP_ID => $shopId,
            ]),
            [
                'access_token' => $accessToken,
                'shop_id' => $shopId,
                'package_number_list' => implode(',', $packageNumberList),
            ]
        );

        $response = Http::timeout(config('shopee.timeout', 30))
            ->withHeaders($this->commonHeaders())
            ->get($this->host() . $path, $query);

        return $response->json();
    }

    public function getEscrowDetail(string $accessToken, int $shopId, string $orderSn): array
    {
        $timestamp = time();
        $path = '/api/v2/payment/get_escrow_detail';
        $query = array_merge(
            $this->signedQuery($path, $timestamp, [
                ShopeeSignature::CONTEXT_ACCESS_TOKEN => $accessToken,
                ShopeeSignature::CONTEXT_SHOP_ID => $shopId,
            ]),
            [
                'access_token' => $accessToken,
                'shop_id' => $shopId,
                'order_sn' => $orderSn,
            ]
        );

        $response = Http::timeout(config('shopee.timeout', 30))
            ->withHeaders($this->commonHeaders())
            ->get($this->host() . $path, $query);

        return $response->json();
    }

    public function getChannelList(string $accessToken, int $shopId): array
    {
        $timestamp = time();
        $path = '/api/v2/logistics/get_channel_list';
        $query = array_merge(
            $this->signedQuery($path, $timestamp, [
                ShopeeSignature::CONTEXT_ACCESS_TOKEN => $accessToken,
                ShopeeSignature::CONTEXT_SHOP_ID => $shopId,
            ]),
            [
                'access_token' => $accessToken,
                'shop_id' => $shopId,
            ]
        );

        $response = Http::timeout(config('shopee.timeout', 30))
            ->withHeaders($this->commonHeaders())
            ->get($this->host() . $path, $query);

        return $response->json();
    }

    public function getEscrowList(string $accessToken, int $shopId, int $releaseTimeFrom, int $releaseTimeTo, int $pageSize = 40, int $pageNo = 1): array
    {
        $timestamp = time();
        $path = '/api/v2/payment/get_escrow_list';
        $query = array_merge(
            $this->signedQuery($path, $timestamp, [
                ShopeeSignature::CONTEXT_ACCESS_TOKEN => $accessToken,
                ShopeeSignature::CONTEXT_SHOP_ID => $shopId,
            ]),
            array_filter([
                'access_token' => $accessToken,
                'shop_id' => $shopId,
                'release_time_from' => $releaseTimeFrom,
                'release_time_to' => $releaseTimeTo,
                'page_size' => $pageSize,
                'page_no' => $pageNo,
            ], static fn ($value) => $value !== null)
        );

        $response = Http::timeout(config('shopee.timeout', 30))
            ->withHeaders($this->commonHeaders())
            ->get($this->host() . $path, $query);

        return $response->json();
    }

    public function getShopFlashSaleList(string $accessToken, int $shopId, int $type, ?int $startTime = null, ?int $endTime = null, int $offset = 0, int $limit = 20): array
    {
        $timestamp = time();
        $path = '/api/v2/shop_flash_sale/get_shop_flash_sale_list';
        $limit = max(1, min(100, $limit));
        $offset = max(0, min(1000, $offset));

        $query = array_filter(
            array_merge(
                $this->signedQuery($path, $timestamp, [
                    ShopeeSignature::CONTEXT_ACCESS_TOKEN => $accessToken,
                    ShopeeSignature::CONTEXT_SHOP_ID => $shopId,
                ]),
                [
                    'access_token' => $accessToken,
                    'shop_id' => $shopId,
                    'type' => $type,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'offset' => $offset,
                    'limit' => $limit,
                ]
            ),
            static fn ($v) => $v !== null && $v !== ''
        );

        $response = Http::timeout(config('shopee.timeout', 30))
            ->withHeaders($this->commonHeaders())
            ->get($this->host() . $path, $query);

        return $response->json();
    }

    public function getShopFlashSaleItems(string $accessToken, int $shopId, int $flashSaleId, int $offset = 0, int $limit = 20): array
    {
        $timestamp = time();
        $path = '/api/v2/shop_flash_sale/get_shop_flash_sale_items';
        $limit = max(1, min(100, $limit));
        $offset = max(0, min(1000, $offset));
        $query = array_merge(
            $this->signedQuery($path, $timestamp, [
                ShopeeSignature::CONTEXT_ACCESS_TOKEN => $accessToken,
                ShopeeSignature::CONTEXT_SHOP_ID => $shopId,
            ]),
            [
                'access_token' => $accessToken,
                'shop_id' => $shopId,
                'flash_sale_id' => $flashSaleId,
                'offset' => $offset,
                'limit' => $limit,
            ]
        );

        $response = Http::timeout(config('shopee.timeout', 30))
            ->withHeaders($this->commonHeaders())
            ->get($this->host() . $path, $query);

        return $response->json();
    }

    private function appendQuery(string $url, array $params): string
    {
        $parts = parse_url($url);
        $existing = [];
        if (!empty($parts['query'])) {
            parse_str($parts['query'], $existing);
        }

        $merged = array_merge($existing, $params);
        $scheme = $parts['scheme'] ?? null;
        $host = $parts['host'] ?? null;
        $port = isset($parts['port']) ? ':' . $parts['port'] : '';
        $user = $parts['user'] ?? null;
        $pass = isset($parts['pass']) ? ':' . $parts['pass'] : '';
        $pass = ($user || $pass) ? "$pass@" : '';
        $path = $parts['path'] ?? '';
        $fragment = isset($parts['fragment']) ? '#' . $parts['fragment'] : '';
        $queryStr = http_build_query($merged);
        $authority = ($host !== null) ? ($host . $port) : '';

        $prefix = '';
        if ($scheme !== null) {
            $prefix .= $scheme . '://';
        }
        if ($user !== null) {
            $prefix .= $user . $pass;
        }

        return $prefix . $authority . $path . ($queryStr ? ('?' . $queryStr) : '') . $fragment;
    }

    private function host(): string
    {
        return config('shopee.use_sandbox') ? self::SANDBOX_HOST : self::PRODUCTION_HOST;
    }

    private function signedQuery(string $path, int $timestamp, array $context = []): array
    {
        return [
            'partner_id' => config('shopee.partner_id'),
            'timestamp' => $timestamp,
            'sign' => $this->signature->generate($path, $timestamp, $context),
        ];
    }

    private function commonHeaders(): array
    {
        return [
            'Content-Type' => 'application/json',
        ];
    }

    private function buildItemIdList(array $itemIds): ?string
    {
        $normalized = array_values(array_filter(array_map(
            static fn ($itemId) => is_numeric($itemId)
                ? (string) (int) $itemId
                : trim((string) $itemId),
            $itemIds
        ), static fn ($itemId) => $itemId !== ''));

        if (empty($normalized)) {
            return null;
        }

        return implode(',', $normalized);
    }

    public function getTrackingInfo(string $accessToken, int $shopId, string $orderSn, ?string $packageNumber = null): array
    {
        $timestamp = time();
        $path = '/api/v2/logistics/get_tracking_info';
        $query = array_filter(
            array_merge(
                $this->signedQuery($path, $timestamp, [
                    ShopeeSignature::CONTEXT_ACCESS_TOKEN => $accessToken,
                    ShopeeSignature::CONTEXT_SHOP_ID => $shopId,
                ]),
                [
                    'access_token' => $accessToken,
                    'shop_id' => $shopId,
                    'order_sn' => $orderSn,
                    'package_number' => $packageNumber,
                ]
            ),
            static fn ($v) => $v !== null && $v !== ''
        );

        $response = Http::timeout(config('shopee.timeout', 30))
            ->withHeaders($this->commonHeaders())
            ->get($this->host() . $path, $query);

        return $response->json();
    }
}
