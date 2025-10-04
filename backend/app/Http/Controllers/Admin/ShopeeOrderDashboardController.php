<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ShopeeOrderStatus;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShopeeOrderDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $defaultTo = CarbonImmutable::now()->endOfDay();
        $defaultFrom = CarbonImmutable::now()->subDays(14)->startOfDay();

        return view('admin.orders.index', [
            'statuses' => ShopeeOrderStatus::cases(),
            'defaultFrom' => $defaultFrom->toDateString(),
            'defaultTo' => $defaultTo->toDateString(),
            'apiBaseUrl' => url('/api/orders'),
        ]);
    }
}
