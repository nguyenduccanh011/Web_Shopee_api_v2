<?php

namespace App\Services\Shopee;

use App\Models\ShopeeToken;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;

class ShopeeTokenManager
{
    public function __construct(private readonly ShopeeClient $client)
    {
    }

    public function getLatestToken(): ?ShopeeToken
    {
        return ShopeeToken::query()->latest('updated_at')->first();
    }

    public function storeFromExchangeResponse(
        array $payload,
        ?int $shopId = null,
        ?int $mainAccountId = null,
        ?string $authorizationCode = null
    ): ShopeeToken {
        $resolvedShopId = $shopId ?? Arr::get($payload, 'shop_id');
        $resolvedMainAccountId = $mainAccountId ?? Arr::get($payload, 'main_account_id');

        $attributes = array_merge(
            $this->mapTokenAttributes($payload),
            [
                'shop_id' => $resolvedShopId,
                'main_account_id' => $resolvedMainAccountId,
                'authorization_code' => $authorizationCode ?? Arr::get($payload, 'code'),
            ]
        );

        return ShopeeToken::query()->updateOrCreate(
            [
                'shop_id' => $resolvedShopId,
                'main_account_id' => $resolvedMainAccountId,
            ],
            $attributes
        );
    }

    public function refresh(ShopeeToken $token): ShopeeToken
    {
        $response = $this->client->refreshToken(
            $token->refresh_token,
            $token->shop_id,
            $token->main_account_id
        );

        if (isset($response['error']) && $response['error']) {
            // TODO: log or raise specific exception based on Shopee error payload.
            return $token;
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
