<?php

namespace App\Services\Shopee;

use App\Models\ShopeeToken;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use RuntimeException;

class ShopeeTokenManager
{
    public function __construct(
        private readonly ShopeeClient $client,
        private readonly ShopeeShopManager $shopManager
    ) {
    }

    public function getLatestToken(?int $shopId = null): ?ShopeeToken
    {
        $query = ShopeeToken::query();

        // Scope to current Shopee environment
        $env = config('shopee.env', config('shopee.use_sandbox') ? 'sandbox' : 'production');
        $query->where('environment', $env);

        if ($shopId !== null) {
            $query->where('shop_id', $shopId);
        }

        return $query->latest('updated_at')->first();
    }

    public function storeFromExchangeResponse(
        array $payload,
        ?int $shopId = null,
        ?int $mainAccountId = null,
        ?string $authorizationCode = null
    ): ShopeeToken {
        $resolvedShopId = $shopId ?? Arr::get($payload, 'shop_id');
        $resolvedMainAccountId = $mainAccountId ?? Arr::get($payload, 'main_account_id');

        $resolvedShopId = $resolvedShopId ?: null;
        $resolvedMainAccountId = $resolvedMainAccountId ?: null;

        $attributes = array_merge(
            $this->mapTokenAttributes($payload),
            [
                'environment' => config('shopee.env', config('shopee.use_sandbox') ? 'sandbox' : 'production'),
                'shop_id' => $resolvedShopId,
                'main_account_id' => $resolvedMainAccountId,
                'authorization_code' => $authorizationCode ?? Arr::get($payload, 'code'),
            ]
        );

        // Upsert key: prefer (env, shop_id) when shop_id present; else (env, main_account_id)
        $env = config('shopee.env', config('shopee.use_sandbox') ? 'sandbox' : 'production');
        $upsertKeys = ['environment' => $env];
        if ($resolvedShopId !== null) {
            $upsertKeys['shop_id'] = $resolvedShopId;
        } else {
            $upsertKeys['main_account_id'] = $resolvedMainAccountId;
        }

        $token = ShopeeToken::query()->updateOrCreate(
            $upsertKeys,
            $attributes
        );

        if ($resolvedShopId !== null) {
            $this->shopManager->ensureShop($resolvedShopId, [
                'main_account_id' => $resolvedMainAccountId,
                'last_authorized_at' => CarbonImmutable::now(),
            ]);
        }

        return $token;
    }

    public function refresh(ShopeeToken $token): ShopeeToken
    {
        $response = $this->client->refreshToken(
            $token->refresh_token,
            $token->shop_id ?: null,
            $token->main_account_id ?: null
        );

        if (isset($response['error']) && $response['error']) {
            throw new RuntimeException(sprintf(
                'Failed to refresh Shopee token: %s (%s)',
                $response['message'] ?? 'unknown error',
                $response['error']
            ));
        }

        $token->fill($this->mapTokenAttributes($response));
        $token->save();

        return $token->fresh();
    }

    private function mapTokenAttributes(array $payload): array
    {
        $accessExpiresIn = Arr::get($payload, 'expire_in');
        $refreshExpiresIn = Arr::get($payload, 'refresh_token_expire_in');

        return [
            'access_token' => Arr::get($payload, 'access_token'),
            'refresh_token' => Arr::get($payload, 'refresh_token'),
            'access_token_expires_at' => $accessExpiresIn ? CarbonImmutable::now()->addSeconds($accessExpiresIn) : null,
            'refresh_token_expires_at' => $refreshExpiresIn ? CarbonImmutable::now()->addSeconds($refreshExpiresIn) : null,
        ];
    }
}