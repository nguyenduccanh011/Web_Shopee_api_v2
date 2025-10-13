<?php

namespace App\Services\Shopee;

use App\Models\ShopeeShop;
use App\Models\ShopeeToken;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

class ShopeeShopContext
{
    private const SESSION_KEY_BASE = 'shopee_active_shop_id';

    private ?int $cachedShopId = null;

    public function __construct(private readonly ShopeeShopManager $shopManager)
    {
    }

    public function getActiveShopId(): ?int
    {
        if (App::runningInConsole()) {
            return $this->cachedShopId;
        }
        $env = config('shopee.env', config('shopee.use_sandbox') ? 'sandbox' : 'production');
        $sessionKey = $this->keyForEnv($env);
        $sessionValue = Session::get($sessionKey);

        if ($sessionValue !== null) {
            return (int) $sessionValue;
        }

        // Pick latest authorized shop within current environment scope
        $token = ShopeeToken::query()
            ->where('environment', $env)
            ->whereNotNull('shop_id')
            ->orderByDesc('updated_at')
            ->first();

        if ($token?->shop_id) {
            return (int) $token->shop_id;
        }

        // Fallback: latest shop record
        $shop = ShopeeShop::query()->orderByDesc('last_authorized_at')->orderByDesc('updated_at')->first();
        return $shop?->shop_id;
    }

    public function setActiveShopId(?int $shopId): void
    {
        $this->cachedShopId = $shopId;

        if (App::runningInConsole()) {
            return;
        }

        $env = config('shopee.env', config('shopee.use_sandbox') ? 'sandbox' : 'production');
        $sessionKey = $this->keyForEnv($env);

        if ($shopId === null) {
            Session::forget($sessionKey);
            return;
        }

        Session::put($sessionKey, $shopId);
    }

    private function keyForEnv(string $env): string
    {
        $suffix = strtolower($env) === 'sandbox' ? 'sandbox' : 'production';
        return self::SESSION_KEY_BASE . ':' . $suffix;
    }
}
