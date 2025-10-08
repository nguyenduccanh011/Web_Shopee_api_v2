<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ShopeeOrderStatus;
use App\Http\Controllers\Controller;
use App\Models\ShopeeConfig;
use App\Models\ShopeeToken;
use App\Services\Shopee\ShopeeClient;
use App\Services\Shopee\ShopeeShopContext;
use App\Services\Shopee\ShopeeShopManager;
use App\Services\Shopee\ShopeeTokenManager;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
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
        $requestedEnv = $request->input('env');
        if (in_array($requestedEnv, ['sandbox', 'production'], true)) {
            config([
                'shopee.env' => $requestedEnv,
                'shopee.use_sandbox' => $requestedEnv === 'sandbox',
            ]);
            $this->loadDbConfigForEnv($requestedEnv);
        }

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

        $env = config('shopee.env', config('shopee.use_sandbox') ? 'sandbox' : 'production');
        $shops = $this->shopManager->listShopsByEnvironment($env);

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
            'currentEnv' => $env,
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
            'update-config' => $this->updateEnvironmentConfig($request),
            'shop-info' => $this->assertTokenPresent($token, $shopId, fn (ShopeeToken $validToken) =>
                $this->client->getShopInfo($validToken->access_token, $validToken->shop_id)
            ),
            'order-list' => $this->assertTokenPresent($token, $shopId, function (ShopeeToken $validToken) use ($request) {
                $timeRangeField = $request->input('time_range_field', 'update_time');
                $timeFrom = $this->resolveTimeInput($request->input('time_from'), $this->defaultFrom(), false);
                $timeTo = $this->resolveTimeInput($request->input('time_to'), $this->defaultTo(), true);
                $pageSize = max(1, min(100, (int) ($request->input('page_size') ?: 20)));
                $optionalFields = $request->input('response_optional_fields');
                $logisticsChannel = $request->filled('logistics_channel_id') ? (int) $request->input('logistics_channel_id') : null;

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
                    $logisticsChannel
                );
            }),
            default => ['status' => 'noop'],
        };
    }

    private function assertTokenPresent(?ShopeeToken $token, ?int $shopId, callable $callback): array
    {
        if (! $token instanceof ShopeeToken || empty($token->access_token) || $token->shop_id === null) {
            throw new \RuntimeException('No valid token found for the selected shop. Authorize first.');
        }

        return $callback($token);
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

    private function loadDbConfigForEnv(string $env): void
    {
        try {
            $conf = ShopeeConfig::query()->where('environment', $env)->first();
            if ($conf) {
                $overrides = [];
                if (!empty($conf->partner_id)) {
                    $overrides['shopee.partner_id'] = $conf->partner_id;
                }
                if (!empty($conf->partner_key_encrypted)) {
                    try {
                        $overrides['shopee.partner_key'] = Crypt::decryptString($conf->partner_key_encrypted);
                    } catch (Throwable) {
                        // ignore
                    }
                }
                if (!empty($conf->redirect_url)) {
                    $overrides['shopee.redirect_url'] = $conf->redirect_url;
                }
                if (!empty($overrides)) {
                    config($overrides);
                }
            }
        } catch (Throwable) {
            // ignore
        }
    }

    private function updateEnvironmentConfig(Request $request): array
    {
        $env = $request->input('env');
        if (!in_array($env, ['sandbox', 'production'], true)) {
            $env = config('shopee.env', config('shopee.use_sandbox') ? 'sandbox' : 'production');
        }

        $validated = $request->validate([
            'partner_id' => ['nullable', 'string'],
            'partner_key' => ['nullable', 'string'],
            'redirect_url' => ['nullable', 'url'],
        ]);

        $conf = ShopeeConfig::query()->firstOrNew(['environment' => $env]);
        if (isset($validated['partner_id']) && $validated['partner_id'] !== '') {
            $conf->partner_id = $validated['partner_id'];
        }
        if (isset($validated['partner_key']) && $validated['partner_key'] !== '') {
            $conf->partner_key_encrypted = Crypt::encryptString($validated['partner_key']);
        }
        if (array_key_exists('redirect_url', $validated)) {
            $conf->redirect_url = $validated['redirect_url'] ?: null;
        }
        $conf->environment = $env;
        $conf->save();

        $this->loadDbConfigForEnv($env);

        return ['status' => 'ok', 'message' => 'Configuration updated for ' . $env, 'env' => $env];
    }
}

