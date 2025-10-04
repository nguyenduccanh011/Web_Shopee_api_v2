<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\OrderController;

Route::get('/orders', [OrderController::class, 'index'])->name('api.orders.index');
Route::get('/orders/{order_sn}', [OrderController::class, 'show'])->name('api.orders.show');

