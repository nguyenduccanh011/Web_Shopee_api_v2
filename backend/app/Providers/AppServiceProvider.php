<?php

namespace App\Providers;

use App\Services\Shopee\ShopeeClient;
use App\Services\Shopee\ShopeeShopContext;
use App\Services\Shopee\ShopeeShopManager;
use App\Services\Shopee\ShopeeSignature;
use App\Models\ShopeeConfig;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ShopeeSignature::class, function () {
            // Signature reads partner key from config at call time.
            return new ShopeeSignature();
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
        // Load DB-stored Shopee credentials for the active environment, if available
        try {
            $env = config('shopee.env', config('shopee.use_sandbox') ? 'sandbox' : 'production');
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
                        // ignore decrypt error and keep env-based key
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
            // DB may be unavailable during early bootstrap or before migrations; ignore.
        }

        View::composer('layouts.admin', function ($view) {
            /** @var ShopeeShopManager $shopManager */
            $shopManager = App::make(ShopeeShopManager::class);
            /** @var ShopeeShopContext $shopContext */
            $shopContext = App::make(ShopeeShopContext::class);

            $env = config('shopee.env', config('shopee.use_sandbox') ? 'sandbox' : 'production');
            $shops = $shopManager->listShopsByEnvironment($env);

            $view->with('layoutShops', $shops);
            $view->with('layoutActiveShopId', $shopContext->getActiveShopId());
        });
    }
}
