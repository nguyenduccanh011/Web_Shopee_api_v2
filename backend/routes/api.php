<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\OrderEscrowController;
use App\Http\Controllers\Api\EscrowPayoutController;
use App\Http\Controllers\Api\OrderTrackingController;
use App\Http\Controllers\Api\ItemController;
use App\Http\Controllers\Api\FlashSaleController;

Route::get('/orders', [OrderController::class, 'index'])->name('api.orders.index');
Route::get('/orders/{order_sn}', [OrderController::class, 'show'])->name('api.orders.show');
Route::get('/orders/{order_sn}/escrow', OrderEscrowController::class)->name('api.orders.escrow');
Route::get('/orders/{order_sn}/tracking', OrderTrackingController::class)->name('api.orders.tracking');
Route::get('/escrow/payouts', EscrowPayoutController::class)->name('api.escrow.payouts');
Route::get('/items', [ItemController::class, 'index'])->name('api.items.index');
Route::get('/items/{item_id}', [ItemController::class, 'show'])->name('api.items.show');
// Flash sale endpoints
Route::get('/flash-sale/orders', [FlashSaleController::class, 'orders'])->name('api.flashsale.orders');
Route::get('/flash-sale/items', [FlashSaleController::class, 'items'])->name('api.flashsale.items');
