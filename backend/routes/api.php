<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\OrderEscrowController;
use App\Http\Controllers\Api\EscrowPayoutController;

Route::get('/orders', [OrderController::class, 'index'])->name('api.orders.index');
Route::get('/orders/{order_sn}', [OrderController::class, 'show'])->name('api.orders.show');
Route::get('/orders/{order_sn}/escrow', OrderEscrowController::class)->name('api.orders.escrow');
Route::get('/escrow/payouts', EscrowPayoutController::class)->name('api.escrow.payouts');
