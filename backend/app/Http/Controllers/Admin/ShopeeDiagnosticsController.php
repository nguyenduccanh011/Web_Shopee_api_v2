<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ShopeeOrderStatus;
use App\Http\Controllers\Controller;
use App\Models\ShopeeToken;
use App\Services\Shopee\ShopeeClient;
use App\Services\Shopee\ShopeeShopContext;
use App\Services\Shopee\ShopeeShopManager;
use App\Services\Shopee\ShopeeTokenManager;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\View\View;
use Throwable;

class ShopeeDiagnosticsController extends Controller
{
    private ?ShopeeToken $activeToken = null;

    public function __construct(
        private readonly ShopeeClient $client,
        private readonly ShopeeTokenManager $tokenManager,
        private readonly ShopeeShopManager $shopManager,
        private readonly ShopeeShopContext $shopContext,
    ) {
    }

    public function index(Request $request): View|RedirectResponse
    {
        $requestedShopId = $request->input('shop_id');
        $selectedShopId = $requestedShopId !== null && $requestedShopId !== ''
            ? (int) $requestedShopId
            : $this->shopContext->getActiveShopId();

        $latestToken = $this->tokenManager->getLatestToken($selectedShopId);

        if (! $latestToken instanceof ShopeeToken && $selectedShopId === null) {
            $latestToken = $this->tokenManager->getLatestToken();
        }

        $this->activeToken = $latestToken;
        $action = $request->input('action');
        $result = null;
        $error = null;

        if ($latestToken instanceof ShopeeToken) {
            try {
                $latestToken = $this->ensureFreshToken($latestToken);
                $this->activeToken = $latestToken;
                $selectedShopId = $latestToken->shop_id ?? $selectedShopId;
                if ($latestToken->shop_id !== null) {
                    $this->shopContext->setActiveShopId($latestToken->shop_id);
                }
            } catch (Throwable $exception) {
                $error = $exception->getMessage();
            }
        }

        if ($request->isMethod('post') && $error === null) {
            try {
                $result = $this->handleAction($request, $action, $latestToken, $selectedShopId);
            } catch (Throwable $exception) {
                $error = $exception->getMessage();
            }
        }

        $inputs = $this->buildInputDefaults($request);

        if ($this->activeToken instanceof ShopeeToken) {
            $latestToken = $this->activeToken;
            $selectedShopId = $latestToken->shop_id ?? $selectedShopId;
            if ($latestToken->shop_id !== null) {
                $this->shopContext->setActiveShopId($latestToken->shop_id);
            }
        }

        $shops = $this->shopManager->listShops();

        return view('shopee.diagnostics', [
            'latestToken' => $latestToken,
            'action' => $action,
            'result' => $result,
            'error' => $error,
            'inputs' => $inputs,
            'redirectUrl' => config('shopee.redirect_url'),
            'orderStatuses' => ShopeeOrderStatus::cases(),
            'shops' => $shops,
            'activeShopId' => $selectedShopId,
        ]);
    }

    private function handleAction(Request $request, ?string $action, ?ShopeeToken $token, ?int $shopId): array
    {
        return match ($action) {
            'generate-auth-link' => [
                'authorization_link' => $this->client->getAuthorizationUrl(
                    $request->input('redirect_url', (string) config('shopee.redirect_url'))
                ),
            ],
            'shop-info' => $this->assertTokenPresent($token, $shopId, fn (ShopeeToken $validToken) =>
                $this->client->getShopInfo($validToken->access_token, $validToken->shop_id)
            ),
            'order-list' => $this->assertTokenPresent($token, $shopId, function (ShopeeToken $validToken) use ($request) {
                $timeRangeField = $request->input('time_range_field', 'update_time');
                $timeFrom = $this->resolveTimeInput($request->input('time_from'), $this->defaultFrom(), false);
                $timeTo = $this->resolveTimeInput($request->input('time_to'), $this->defaultTo(), true);
                $pageSize = max(1, min(100, (int) ($request->input('page_size') ?: 20)));
                $optionalFields = $this->parseOptionalFields($request->input('response_optional_fields'));
                $logisticsChannel = $request->filled('logistics_channel_id')
                    ? (int) $request->input('logistics_channel_id')
                    : null;

                return $this->client->getOrderList(
                    $validToken->access_token,
                    $validToken->shop_id,
                    $timeRangeField,
                    $timeFrom,
                    $timeTo,
                    $pageSize,
                    $request->input('cursor'),
                    $this->normalizeStatus($request->input('order_status')),
                    $request->boolean('request_order_status_pending'),
                    $optionalFields,
                    $logisticsChannel,
                );
            }),
'sync-orders' => $this->assertTokenPresent($token, $shopId, function (ShopeeToken $validToken) use ($request, $shopId) {
    $options = $this->buildOrderSyncOptions($request, $shopId ?? $validToken->shop_id);
    $options['--from'] = (string) $this->resolveTimeInput($request->input('sync_time_from'), $this->defaultFrom(), false);
    $options['--to'] = (string) $this->resolveTimeInput($request->input('sync_time_to'), $this->defaultTo(), true);

    $exitCode = Artisan::call('shopee:fetch-orders', $options);

    return [
        'command' => 'shopee:fetch-orders',
        'options' => $options,
        'exit_code' => $exitCode,
        'output' => Artisan::output(),
    ];
}),
'sync-inventory' => $this->assertTokenPresent($token, $shopId, function (ShopeeToken $validToken) use ($request, $shopId) {
    $options = $this->buildInventorySyncOptions($request, $shopId ?? $validToken->shop_id);

    $exitCode = Artisan::call('shopee:inventory-sync', $options);

    return [
        'command' => 'shopee:inventory-sync',
        'options' => $options,
        'exit_code' => $exitCode,
        'output' => Artisan::output(),
    ];
}),
default => [
    'message' => 'No action performed. Select an action and submit the form.',
],
        };
    }

    private function assertTokenPresent(?ShopeeToken $token, ?int $shopId, callable $callback): array
    {
        if (! $token instanceof ShopeeToken || empty($token->access_token) || $token->shop_id === null) {
            $token = $this->tokenManager->getLatestToken($shopId);
        }

        if (! $token instanceof ShopeeToken || empty($token->access_token) || $token->shop_id === null) {
            return [
                'message' => 'Shopee token missing or incomplete. Authorize the integration first.',
            ];
        }

        $this->shopContext->setActiveShopId($token->shop_id);

        $response = $callback($token);

        if (($response['error'] ?? null) === 'error_auth') {
            $token = $this->tokenManager->refresh($token);
            $this->activeToken = $token;
            $this->shopContext->setActiveShopId($token->shop_id);
            $response = $callback($token);
        }

        return $response;
    }

    private function parseOptionalFields(?string $fields): ?array
    {
        if ($fields === null || trim($fields) === '') {
            return null;
        }

        return array_filter(array_map('trim', explode(',', $fields)));
    }


private function buildInventorySyncOptions(Request $request, ?int $shopId): array
{
    $options = [
        '--page-size' => max(1, min(100, (int) ($request->input('inventory_page_size') ?: 50))),
        '--offset' => max(0, (int) ($request->input('inventory_offset') ?: 0)),
    ];

    $statuses = trim((string) ($request->input('inventory_statuses') ?: 'NORMAL'));
    if ($statuses !== '') {
        $options['--statuses'] = $statuses;
    }

    $updateFrom = $request->input('inventory_update_from');
    if ($updateFrom) {
        $options['--update-from'] = (string) $this->resolveTimeInput($updateFrom, $this->defaultFrom(), false);
    }

    $updateTo = $request->input('inventory_update_to');
    if ($updateTo) {
        $options['--update-to'] = (string) $this->resolveTimeInput($updateTo, $this->defaultTo(), true);
    }

    if ($request->boolean('inventory_without_extra')) {
        $options['--without-extra'] = true;
    }

    if ($shopId !== null) {
        $options['--shop-id'] = $shopId;
    }

    return $options;
}

    private function buildOrderSyncOptions(Request $request, ?int $shopId): array
    {
        $options = [
            '--range-field' => $request->input('sync_time_range_field', 'update_time'),
            '--page-size' => $request->input('sync_page_size', 20),
            '--detail-batch-size' => $request->input('sync_detail_batch_size', 50),
        ];

        if ($shopId !== null) {
            $options['--shop-id'] = $shopId;
        }

        if ($request->boolean('sync_request_order_status_pending')) {
            $options['--request-pending'] = true;
        }

        $optional = [
            '--cursor' => $request->input('sync_cursor'),
            '--status' => $this->normalizeStatus($request->input('sync_order_status')),
            '--optional-fields' => $request->input('sync_optional_fields'),
            '--detail-fields' => $request->input('sync_detail_fields'),
            '--logistics-channel' => $request->input('sync_logistics_channel_id'),
        ];

        foreach ($optional as $key => $value) {
            if ($value !== null && $value !== '') {
                $options[$key] = $value;
            }
        }

        return $options;
    }

    private function buildInputDefaults(Request $request): array
    {
        $inputs = $request->all();
        $defaultFrom = $this->defaultFrom();
        $defaultTo = $this->defaultTo();

        $inputs['time_from'] = $this->formatDateInput($inputs['time_from'] ?? null, $defaultFrom);
        $inputs['time_to'] = $this->formatDateInput($inputs['time_to'] ?? null, $defaultTo);
        $inputs['sync_time_from'] = $this->formatDateInput($inputs['sync_time_from'] ?? null, $defaultFrom);
        $inputs['sync_time_to'] = $this->formatDateInput($inputs['sync_time_to'] ?? null, $defaultTo);
        $inputs['inventory_update_from'] = $this->formatDateInput($inputs['inventory_update_from'] ?? null, $defaultFrom);
        $inputs['inventory_update_to'] = $this->formatDateInput($inputs['inventory_update_to'] ?? null, $defaultTo);

        return $inputs;
    }

    private function defaultFrom(): CarbonImmutable
    {
        return CarbonImmutable::now()->subDays(14)->startOfDay();
    }

    private function defaultTo(): CarbonImmutable
    {
        return CarbonImmutable::now()->endOfDay();
    }

    private function ensureFreshToken(ShopeeToken $token): ShopeeToken
    {
        if ($token->isAccessTokenExpired() || $token->willAccessTokenExpireWithin(CarbonImmutable::now()->addMinutes(5))) {
            $token = $this->tokenManager->refresh($token);
        }

        return $token;
    }

    private function resolveTimeInput(?string $value, CarbonImmutable $fallback, bool $endOfDay): int
    {
        if ($value === null || trim($value) === '') {
            $date = $fallback;
        } elseif (ctype_digit((string) $value)) {
            return (int) $value;
        } else {
            try {
                $date = CarbonImmutable::parse($value);
            } catch (Throwable) {
                $date = $fallback;
            }
        }

        $date = $endOfDay ? $date->endOfDay() : $date->startOfDay();

        return $date->timestamp;
    }

    private function normalizeStatus(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return strtoupper($value);
    }

    private function formatDateInput(?string $value, CarbonImmutable $fallback): string
    {
        if ($value === null || trim($value) === '') {
            return $fallback->format('Y-m-d');
        }

        if (ctype_digit((string) $value)) {
            return CarbonImmutable::createFromTimestamp((int) $value)->format('Y-m-d');
        }

        try {
            return CarbonImmutable::parse($value)->format('Y-m-d');
        } catch (Throwable) {
            return $fallback->format('Y-m-d');
        }
    }
}
