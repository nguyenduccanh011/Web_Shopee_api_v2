<?php

namespace App\Services\Shopee;

use App\Models\ShopeeToken;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use RuntimeException;

class ShopeeFlashSaleService
{
    public function __construct(
        private readonly ShopeeClient $client,
        private readonly ShopeeTokenManager $tokenManager,
        private readonly ShopeeShopContext $shopContext,
        private readonly ShopeeShopManager $shopManager,
    ) {
    }

    public function listSales(int $type = 0, ?CarbonImmutable $start = null, ?CarbonImmutable $end = null, int $offset = 0, int $limit = 20, ?int $shopId = null): array
    {
        if (($start && $end) && $start->greaterThan($end)) {
            [$start, $end] = [$end, $start];
        }

        $token = $this->resolveActiveToken($shopId);
        $token = $this->ensureFreshToken($token);

        $attemptedRefresh = false;

        $response = $this->client->getShopFlashSaleList(
            $token->access_token,
            $token->shop_id,
            $type,
            $start?->getTimestamp(),
            $end?->getTimestamp(),
            max(0, $offset),
            max(1, min(100, $limit))
        );

        if (($response['error'] ?? null) === 'error_auth' && ! $attemptedRefresh) {
            $token = $this->tokenManager->refresh($token);
            $attemptedRefresh = true;
            $response = $this->client->getShopFlashSaleList(
                $token->access_token,
                $token->shop_id,
                $type,
                $start?->getTimestamp(),
                $end?->getTimestamp(),
                max(0, $offset),
                max(1, min(100, $limit))
            );
        }

        if (isset($response['error']) && $response['error']) {
            throw new RuntimeException(sprintf(
                'Shopee flash sale list error: %s (%s)',
                $response['message'] ?? 'unknown error',
                $response['error']
            ));
        }

        $this->shopManager->touchLastSync($token->shop_id);

        $payload = $response['response'] ?? [];
        $list = $payload['flash_sale_list'] ?? [];

        return [
            'shop_id' => $token->shop_id,
            'total_count' => (int) ($payload['total_count'] ?? 0),
            'sales' => array_map(fn ($s) => [
                'flash_sale_id' => (int) Arr::get($s, 'flash_sale_id'),
                'timeslot_id' => (int) Arr::get($s, 'timeslot_id'),
                'status' => (int) Arr::get($s, 'status'),
                'type' => (int) Arr::get($s, 'type'),
                'start_time' => (int) Arr::get($s, 'start_time'),
                'end_time' => (int) Arr::get($s, 'end_time'),
                'enabled_item_count' => (int) Arr::get($s, 'enabled_item_count', 0),
                'item_count' => (int) Arr::get($s, 'item_count', 0),
                'click_count' => (int) Arr::get($s, 'click_count', 0),
                'remindme_count' => (int) Arr::get($s, 'remindme_count', 0),
            ], $list),
        ];
    }

    public function listSaleItems(int $flashSaleId, int $offset = 0, int $limit = 50, ?int $shopId = null): array
    {
        $token = $this->resolveActiveToken($shopId);
        $token = $this->ensureFreshToken($token);

        $attemptedRefresh = false;

        $response = $this->client->getShopFlashSaleItems(
            $token->access_token,
            $token->shop_id,
            $flashSaleId,
            max(0, $offset),
            max(1, min(100, $limit))
        );

        if (($response['error'] ?? null) === 'error_auth' && ! $attemptedRefresh) {
            $token = $this->tokenManager->refresh($token);
            $attemptedRefresh = true;
            $response = $this->client->getShopFlashSaleItems(
                $token->access_token,
                $token->shop_id,
                $flashSaleId,
                max(0, $offset),
                max(1, min(100, $limit))
            );
        }

        if (isset($response['error']) && $response['error']) {
            throw new RuntimeException(sprintf(
                'Shopee flash sale items error: %s (%s)',
                $response['message'] ?? 'unknown error',
                $response['error']
            ));
        }

        $this->shopManager->touchLastSync($token->shop_id);

        $payload = $response['response'] ?? [];

        return [
            'shop_id' => $token->shop_id,
            'total_count' => (int) ($payload['total_count'] ?? 0),
            'item_info' => $payload['item_info'] ?? [],
            'models' => $payload['models'] ?? [],
        ];
    }

    private function ensureFreshToken(ShopeeToken $token): ShopeeToken
    {
        if (
            $token->isAccessTokenExpired()
            || $token->willAccessTokenExpireWithin(CarbonImmutable::now()->addMinutes(5))
        ) {
            $token = $this->tokenManager->refresh($token);
        }
        return $token;
    }

    private function resolveActiveToken(?int $shopId = null): ShopeeToken
    {
        $token = $this->tokenManager->getLatestToken($shopId);

        if (! $token instanceof ShopeeToken || empty($token->access_token) || $token->shop_id === null) {
            throw new RuntimeException('Shopee access token is missing. Authorize the integration and try again.');
        }

        $this->shopContext->setActiveShopId($token->shop_id);
        $this->shopManager->ensureShop($token->shop_id, [
            'main_account_id' => $token->main_account_id,
        ]);

        return $token;
    }
}

