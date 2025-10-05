<?php

namespace App\Http\Controllers;

use App\Services\Shopee\ShopeeClient;
use App\Services\Shopee\ShopeeShopContext;
use App\Services\Shopee\ShopeeTokenManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ShopeeAuthController extends Controller
{
    public function __construct(
        private readonly ShopeeClient $client,
        private readonly ShopeeTokenManager $tokenManager,
        private readonly ShopeeShopContext $shopContext,
    ) {
    }

    public function callback(Request $request): JsonResponse|RedirectResponse
    {
        $expectsJson = $request->expectsJson() || $request->wantsJson();

        $code = $request->query('code');

        if (! $code) {
            if ($expectsJson) {
                return response()->json([
                    'message' => 'Missing authorization code.',
                ], 422);
            }

            return redirect()->route('admin.shopee.shops.index')->with('status', [
                'success' => false,
                'message' => 'Missing authorization code.',
            ]);
        }

        $shopId = $request->integer('shop_id');
        $mainAccountId = $request->integer('main_account_id');

        $response = $this->client->exchangeToken($code, $shopId, $mainAccountId);

        if (! empty($response['error'])) {
            if ($expectsJson) {
                return response()->json([
                    'message' => 'Unable to exchange token.',
                    'details' => $response,
                ], 400);
            }

            return redirect()->route('admin.shopee.shops.index')->with('status', [
                'success' => false,
                'message' => 'Unable to exchange token. Please retry authorization.',
            ]);
        }

        $token = $this->tokenManager->storeFromExchangeResponse($response, $shopId, $mainAccountId, $code);

        if ($token->shop_id !== null) {
            $this->shopContext->setActiveShopId($token->shop_id);
        }

        if ($expectsJson) {
            return response()->json([
                'message' => 'Authorization successful.',
                'shop_id' => $token->shop_id,
                'main_account_id' => $token->main_account_id,
                'authorization_code' => $token->authorization_code,
                'token_expires_at' => optional($token->access_token_expires_at)->toIso8601String(),
                'request_id' => $response['request_id'] ?? null,
            ]);
        }

        $shopLabel = $token->shop_id ?? $token->main_account_id ?? 'shop';

        return redirect()->route('admin.shopee.shops.index')->with('status', [
            'success' => true,
            'message' => sprintf('Authorization successful for %s.', $shopLabel),
        ]);
    }
}
