<?php

namespace App\Http\Controllers;

use App\Services\Shopee\ShopeeClient;
use App\Services\Shopee\ShopeeTokenManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShopeeAuthController extends Controller
{
    public function __construct(
        private readonly ShopeeClient $client,
        private readonly ShopeeTokenManager $tokenManager
    ) {
    }

    public function callback(Request $request): JsonResponse
    {
        $code = $request->query('code');

        if (! $code) {
            return response()->json([
                'message' => 'Missing authorization code.',
            ], 422);
        }

        $shopId = $request->integer('shop_id');
        $mainAccountId = $request->integer('main_account_id');

        $response = $this->client->exchangeToken($code, $shopId, $mainAccountId);

        if (! empty($response['error'])) {
            return response()->json([
                'message' => 'Unable to exchange token.',
                'details' => $response,
            ], 400);
        }

        $token = $this->tokenManager->storeFromExchangeResponse($response, $shopId, $mainAccountId, $code);

        return response()->json([
            'message' => 'Authorization successful.',
            'shop_id' => $token->shop_id,
            'main_account_id' => $token->main_account_id,
            'authorization_code' => $token->authorization_code,
            'token_expires_at' => optional($token->access_token_expires_at)->toIso8601String(),
            'request_id' => $response['request_id'] ?? null,
        ]);
    }
}
