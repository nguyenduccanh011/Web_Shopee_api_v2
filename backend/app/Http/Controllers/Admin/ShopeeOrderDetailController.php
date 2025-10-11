<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Shopee\ShopeeShopContext;
use App\Services\Shopee\ShopeeShopManager;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShopeeOrderDetailController extends Controller
{
    public function __construct(
        private readonly ShopeeShopManager $shopManager,
        private readonly ShopeeShopContext $shopContext,
    ) {
    }

    public function __invoke(string $order_sn, Request $request): View
    {
        $activeShopId = $this->shopContext->getActiveShopId();

        $env = config('shopee.env', config('shopee.use_sandbox') ? 'sandbox' : 'production');
        return view('admin.orders.show_v2', [
            'orderSn' => $order_sn,
            'apiBaseUrl' => url('/api/orders'),
            'shops' => $this->shopManager->listShopsByEnvironment($env),
            'activeShopId' => $activeShopId,
        ]);
    }
}
