<?php

namespace App\Services\Shopee;

use App\Models\ShopeeShop;
use App\Models\ShopeeToken;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

class ShopeeShopContext
{
    private const SESSION_KEY = 'shopee_active_shop_id';

    private ?int $cachedShopId = null;

    public function __construct(private readonly ShopeeShopManager $shopManager)
    {
    }

    public function getActiveShopId(): ?int
    {
        if (App::runningInConsole()) {
            return $this->cachedShopId;
        }

        $sessionValue = Session::get(self::SESSION_KEY);

        if ($sessionValue !== null) {
            return (int) $sessionValue;
        }

        $shop = ShopeeShop::query()->orderByDesc('last_authorized_at')->orderByDesc('updated_at')->first();

        if ($shop instanceof ShopeeShop) {
            return $shop->shop_id;
        }

        $token = ShopeeToken::query()->orderByDesc('updated_at')->first();

        return $token?->shop_id;
    }

    public function setActiveShopId(?int $shopId): void
    {
        $this->cachedShopId = $shopId;

        if (App::runningInConsole()) {
            return;
        }

        if ($shopId === null) {
            Session::forget(self::SESSION_KEY);
            return;
        }

        Session::put(self::SESSION_KEY, $shopId);
    }
}
