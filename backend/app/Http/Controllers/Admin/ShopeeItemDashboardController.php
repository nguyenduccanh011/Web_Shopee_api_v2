<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Shopee\ShopeeShopContext;
use App\Services\Shopee\ShopeeShopManager;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShopeeItemDashboardController extends Controller
{
    public function __construct(
        private readonly ShopeeShopManager $shopManager,
        private readonly ShopeeShopContext $shopContext,
    ) {
    }

    public function __invoke(Request $request): View
    {
        $defaultTo = CarbonImmutable::now()->endOfDay();
        $defaultFrom = CarbonImmutable::now()->subDays(14)->startOfDay();
        $activeShopId = $this->shopContext->getActiveShopId();

        return view('admin.items.index', [
            'defaultFrom' => $defaultFrom->toDateString(),
            'defaultTo' => $defaultTo->toDateString(),
            'apiBaseUrl' => url('/api/items'),
            'shops' => $this->shopManager->listShops(),
            'activeShopId' => $activeShopId,
        ]);
    }
}

