<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class ShopeeEscrowDashboardController extends Controller
{
    public function __invoke(): View
    {
        $defaultTo = CarbonImmutable::now()->endOfDay();
        $defaultFrom = $defaultTo->subDays(7)->startOfDay();

        return view('admin.escrow.index', [
            'defaultFrom' => $defaultFrom->toDateString(),
            'defaultTo' => $defaultTo->toDateString(),
            'apiBaseUrl' => url('/api/escrow/payouts'),
        ]);
    }
}