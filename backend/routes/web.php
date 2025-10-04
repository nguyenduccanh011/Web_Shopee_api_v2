<?php

use App\Http\Controllers\Admin\ShopeeDiagnosticsController;
use App\Http\Controllers\ShopeeAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::match(['get', 'post'], '/admin/shopee/diagnostics', [ShopeeDiagnosticsController::class, 'index'])
    ->name('shopee.diagnostics'); // TODO: protect with authentication before production

Route::get('/shopee/callback', [ShopeeAuthController::class, 'callback']);
