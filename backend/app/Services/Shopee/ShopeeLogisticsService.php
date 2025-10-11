<?php

namespace App\Services\Shopee;

use App\Models\ShopeeToken;
use Carbon\CarbonImmutable;
use RuntimeException;

class ShopeeLogisticsService
{
    public function __construct(
        private readonly ShopeeClient $client,
        private readonly ShopeeTokenManager $tokenManager,
        private readonly ShopeeShopContext $shopContext,
        private readonly ShopeeShopManager $shopManager,
    ) {
    }

    public function getTrackingInfo(string $orderSn, ?string $packageNumber = null, ?int $shopId = null): array
    {
        if (trim($orderSn) === '') {
            throw new RuntimeException('Order number is required.');
        }

        $token = $this->resolveActiveToken($shopId);
        $token = $this->ensureFreshToken($token);

        $response = $this->client->getTrackingInfo($token->access_token, $token->shop_id, $orderSn, $packageNumber);

        if (($response['error'] ?? null) === 'error_auth') {
            $token = $this->tokenManager->refresh($token);
            $response = $this->client->getTrackingInfo($token->access_token, $token->shop_id, $orderSn, $packageNumber);
        }

        $this->shopManager->touchLastSync($token->shop_id);

        return $response;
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

