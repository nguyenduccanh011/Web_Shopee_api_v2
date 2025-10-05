<?php

namespace App\Services\Shopee;

use App\Models\ShopeeToken;
use Carbon\CarbonImmutable;
use RuntimeException;
use App\Services\Shopee\ShopeeShopContext;
use App\Services\Shopee\ShopeeShopManager;

class ShopeeEscrowService
{
    public function __construct(
        private readonly ShopeeClient $client,
        private readonly ShopeeTokenManager $tokenManager,
        private readonly ShopeeShopContext $shopContext,
        private readonly ShopeeShopManager $shopManager,
    ) {
    }

    public function fetch(string $orderSn, ?int $shopId = null): array
    {
        $token = $this->resolveActiveToken($shopId);

        $token = $this->ensureFreshToken($token);

        $response = $this->client->getEscrowDetail($token->access_token, $token->shop_id, $orderSn);

        if (($response['error'] ?? null) === 'error_auth') {
            $token = $this->tokenManager->refresh($token);
            $response = $this->client->getEscrowDetail($token->access_token, $token->shop_id, $orderSn);
        }

        $this->shopManager->touchLastSync($token->shop_id);

        return $response;
    }

    public function listEscrow(int $releaseTimeFrom, int $releaseTimeTo, int $pageSize = 40, ?int $shopId = null): array
    {
        if ($releaseTimeFrom > $releaseTimeTo) {
            throw new RuntimeException('`release_time_from` must be less than or equal to `release_time_to`.');
        }

        $token = $this->resolveActiveToken($shopId);

        $token = $this->ensureFreshToken($token);

        $normalizedPageSize = max(1, min(100, $pageSize));
        $currentPage = 1;
        $entries = [];
        $attemptedRefresh = false;

        while (true) {
            $response = $this->client->getEscrowList(
                $token->access_token,
                $token->shop_id,
                $releaseTimeFrom,
                $releaseTimeTo,
                $normalizedPageSize,
                $currentPage
            );

            if (isset($response['error']) && $response['error']) {
                if ($response['error'] === 'error_auth' && ! $attemptedRefresh) {
                    $token = $this->tokenManager->refresh($token);
                    $attemptedRefresh = true;
                    continue;
                }

                throw new RuntimeException(sprintf(
                    'Shopee escrow list error: %s (%s)',
                    $response['message'] ?? 'unknown error',
                    $response['error']
                ));
            }

            $payload = $response['response'] ?? [];
            $list = $payload['escrow_list'] ?? [];

            foreach ($list as $entry) {
                $normalized = $this->normalizeEscrowEntry($entry);

                if ($normalized['order_sn'] === null) {
                    continue;
                }

                $entries[] = $normalized;
            }

            if (empty($payload['more'])) {
                break;
            }

            $currentPage++;

            if ($currentPage > 1000) {
                break;
            }
        }

        $this->shopManager->touchLastSync($token->shop_id);

        return [
            'shop_id' => $token->shop_id,
            'entries' => $entries,
        ];
    }

    private function normalizeEscrowEntry(array $entry): array
    {
        $orderSn = isset($entry['order_sn']) ? (string) $entry['order_sn'] : null;

        return [
            'order_sn' => $orderSn,
            'payout_amount' => isset($entry['payout_amount']) ? (float) $entry['payout_amount'] : null,
            'escrow_release_time' => isset($entry['escrow_release_time']) ? (int) $entry['escrow_release_time'] : null,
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
