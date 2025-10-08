<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Shopee\ShopeeShopContext;
use App\Services\Shopee\ShopeeShopManager;
use App\Services\Shopee\ShopeeClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShopeeShopController extends Controller
{
    public function __construct(
        private readonly ShopeeShopManager $shopManager,
        private readonly ShopeeShopContext $shopContext,
        private readonly ShopeeClient $shopeeClient,
    ) {
    }

    public function index(): View
    {
        $env = config('shopee.env', config('shopee.use_sandbox') ? 'sandbox' : 'production');
        return view('admin.shops.index', [
            'shops' => $this->shopManager->listShopsByEnvironment($env),
            'activeShopId' => $this->shopContext->getActiveShopId(),
            'redirectUrl' => config('shopee.redirect_url'),
            'currentEnv' => $env,
        ]);
    }

    public function authorize(Request $request): RedirectResponse
    {
        $redirectUrl = (string) $request->input('redirect_url', (string) config('shopee.redirect_url'));

        if ($redirectUrl === '') {
            return redirect()->back()->with('status', [
                'success' => false,
                'message' => 'Missing Shopee redirect URL. Set SHOPEE_REDIRECT_URL in .env before authorizing.',
            ]);
        }

        $authorizationUrl = $this->shopeeClient->getAuthorizationUrl($redirectUrl);

        return redirect()->away($authorizationUrl);
    }

    public function switch(Request $request): RedirectResponse
    {
        $request->validate([
            'shop_id' => ['required', 'integer'],
        ]);

        $shopId = (int) $request->input('shop_id');

        $shop = $this->shopManager->listShops()->firstWhere('shop_id', $shopId);

        if ($shop === null) {
            return redirect()->back()->with('status', [
                'success' => false,
                'message' => 'Shop not found. Authorize the shop before selecting it.',
            ]);
        }

        $this->shopContext->setActiveShopId($shopId);

        return redirect()->back()->with('status', [
            'success' => true,
            'message' => sprintf('Active shop switched to %s (%s).', $shop->name ?: $shopId, $shopId),
        ]);
    }
}


