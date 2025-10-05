<?php

namespace App\Providers;

use App\Services\Shopee\ShopeeClient;
use App\Services\Shopee\ShopeeShopContext;
use App\Services\Shopee\ShopeeShopManager;
use App\Services\Shopee\ShopeeSignature;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ShopeeSignature::class, function () {
            $partnerKey = config('shopee.partner_key');

            if (empty($partnerKey)) {
                // TODO: surface configuration error via health check/logging layer.
            }

            return new ShopeeSignature($partnerKey ?? '');
        });

        $this->app->singleton(ShopeeClient::class, function ($app) {
            return new ShopeeClient($app->make(ShopeeSignature::class));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.admin', function ($view) {
            /** @var ShopeeShopManager $shopManager */
            $shopManager = App::make(ShopeeShopManager::class);
            /** @var ShopeeShopContext $shopContext */
            $shopContext = App::make(ShopeeShopContext::class);

            $shops = $shopManager->listShops();

            $view->with('layoutShops', $shops);
            $view->with('layoutActiveShopId', $shopContext->getActiveShopId());
        });
    }
}
