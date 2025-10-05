<?php

namespace App\Services\Shopee;

use App\Models\ShopeeAdsBalance;
use App\Models\ShopeeAdsCampaign;
use App\Models\ShopeeToken;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use RuntimeException;

class ShopeeAdsService
{
    public function __construct(
        private readonly ShopeeClient $client,
        private readonly ShopeeTokenManager $tokenManager,
    ) {
    }

    public function syncBalance(): ShopeeAdsBalance
    {
        $token = $this->resolveActiveToken();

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

        return ShopeeAdsBalance::query()->create([
            'shop_id' => $token->shop_id,
            'total_balance' => $this->normalizeAmount(Arr::get($payload, 'total_balance')),
            'data_timestamp' => Arr::get($payload, 'data_timestamp'),
            'fetched_at' => CarbonImmutable::now(),
            'payload' => $payload,
        ]);
    }

    public function getRecentBalances(int $limit = 10)
    {
        return ShopeeAdsBalance::query()
            ->orderByDesc('fetched_at')
            ->orderByDesc('id')
            ->limit(max(1, $limit))
            ->get();
    }


    public function syncCampaigns(?string $adType = null): array
    {
        $token = $this->resolveActiveToken();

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
            $shopId = (int) ($payload['shop_id'] ?? $token->shop_id);
            $region = Arr::get($payload, 'region');

            if (empty($campaignList)) {
                break;
            }

            foreach ($campaignList as $campaign) {
                $campaignId = (int) Arr::get($campaign, 'campaign_id');

                if ($campaignId === 0) {
                    continue;
                }

                ShopeeAdsCampaign::query()->updateOrCreate(
                    [
                        'shop_id' => $shopId,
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

        return [
            'synced' => $synced,
            'campaign_ids' => array_values(array_unique($campaignIds)),
        ];
    }

    public function getCampaigns(int $limit = 50): Collection
    {
        return ShopeeAdsCampaign::query()
            ->orderByDesc('last_synced_at')
            ->orderByDesc('updated_at')
            ->limit(max(1, $limit))
            ->get();
    }

    private function resolveActiveToken(): ShopeeToken
    {
        $token = $this->tokenManager->getLatestToken();

        if (! $token instanceof ShopeeToken || empty($token->access_token) || $token->shop_id === null) {
            throw new RuntimeException('Shopee access token is missing. Authorize the integration and try again.');
        }

        return $this->ensureFreshToken($token);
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
}
