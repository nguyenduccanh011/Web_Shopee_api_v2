<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Shopee\ShopeeShopContext;
use App\Services\Shopee\ShopeeShopManager;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class ShopeeEscrowDashboardController extends Controller
{
    public function __construct(
        private readonly ShopeeShopManager $shopManager,
        private readonly ShopeeShopContext $shopContext,
    ) {
    }

    public function __invoke(): View
    {
        $defaultTo = CarbonImmutable::now()->endOfDay();
        $defaultFrom = $defaultTo->subDays(7)->startOfDay();

        $env = config('shopee.env', config('shopee.use_sandbox') ? 'sandbox' : 'production');
        return view('admin.escrow.index', [
            'defaultFrom' => $defaultFrom->toDateString(),
            'defaultTo' => $defaultTo->toDateString(),
            'apiBaseUrl' => url('/api/escrow/payouts'),
            'shops' => $this->shopManager->listShopsByEnvironment($env),
            'activeShopId' => $this->shopContext->getActiveShopId(),
        ]);
    }
}
