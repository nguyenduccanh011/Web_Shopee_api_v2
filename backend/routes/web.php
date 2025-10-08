<?php

use App\Http\Controllers\Admin\ShopeeDiagnosticsController;
use App\Http\Controllers\Admin\ShopeeShopController;
use App\Http\Controllers\Admin\ShopeeAdsDashboardController;
use App\Http\Controllers\Admin\ShopeeOrderDashboardController;
use App\Http\Controllers\Admin\ShopeeOrderDetailController;
use App\Http\Controllers\Admin\ShopeeEscrowDashboardController;
use App\Http\Controllers\Admin\ShopeeItemDashboardController;
use App\Http\Controllers\Admin\ShopeeItemDetailController;
use App\Http\Controllers\Admin\ShopeeFlashDealsController;
use App\Http\Controllers\ShopeeAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::match(['get', 'post'], '/admin/shopee/diagnostics', [ShopeeDiagnosticsController::class, 'index'])
    ->name('shopee.diagnostics'); // TODO: protect with authentication before production

Route::get('/admin/orders', ShopeeOrderDashboardController::class)
    ->name('admin.orders.index'); // TODO: protect with authentication before production

Route::post('/admin/orders/sync', [ShopeeOrderDashboardController::class, 'sync'])
    ->name('admin.orders.sync'); // TODO: protect with authentication before production

Route::get('/admin/orders/{order_sn}', ShopeeOrderDetailController::class)
    ->name('admin.orders.show'); // TODO: protect with authentication before production

Route::get('/admin/shops', [ShopeeShopController::class, 'index'])
    ->name('admin.shopee.shops.index'); // TODO: protect with authentication before production

Route::match(['get', 'post'], '/admin/shops/authorize', [ShopeeShopController::class, 'authorize'])
    ->name('admin.shopee.shops.authorize'); // TODO: protect with authentication before production

Route::post('/admin/shops/switch', [ShopeeShopController::class, 'switch'])
    ->name('admin.shopee.shops.switch'); // TODO: protect with authentication before production

Route::get('/admin/ads', [ShopeeAdsDashboardController::class, 'index'])
    ->name('admin.ads.index'); // TODO: protect with authentication before production

Route::post('/admin/ads/sync', [ShopeeAdsDashboardController::class, 'sync'])
    ->name('admin.ads.sync'); // TODO: protect with authentication before production

Route::get('/admin/escrow', ShopeeEscrowDashboardController::class)
    ->name('admin.escrow.index'); // TODO: protect with authentication before production

Route::get('/admin/items', ShopeeItemDashboardController::class)
    ->name('admin.items.index'); // TODO: protect with authentication before production

Route::post('/admin/items/sync-run', [ShopeeItemDashboardController::class, 'sync'])
    ->name('admin.items.sync'); // TODO: protect with authentication before production
Route::get('/admin/items/{item_id}', ShopeeItemDetailController::class)
    ->name('admin.items.show'); // TODO: protect with authentication before production

// Flash deals dashboard
Route::get('/admin/flash', [ShopeeFlashDealsController::class, 'index'])
    ->name('admin.flash.index'); // TODO: protect with authentication before production

Route::get('/shopee/callback', [ShopeeAuthController::class, 'callback']);
