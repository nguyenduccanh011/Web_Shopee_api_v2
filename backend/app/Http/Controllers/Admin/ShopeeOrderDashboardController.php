<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ShopeeOrderStatus;
use App\Http\Controllers\Controller;
use App\Services\Shopee\ShopeeShopContext;
use App\Services\Shopee\ShopeeShopManager;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShopeeOrderDashboardController extends Controller
{
    public function __construct(
        private readonly ShopeeShopManager $shopManager,
        private readonly ShopeeShopContext $shopContext,
    ) {
    }

    public function __invoke(Request $request): View
    {
        $defaultTo = CarbonImmutable::now()->endOfDay();
        $defaultFrom = CarbonImmutable::now()->subDays(14)->startOfDay();
        $activeShopId = $this->shopContext->getActiveShopId();

        $env = config('shopee.env', config('shopee.use_sandbox') ? 'sandbox' : 'production');
        return view('admin.orders.index', [
            'statuses' => ShopeeOrderStatus::cases(),
            'defaultFrom' => $defaultFrom->toDateString(),
            'defaultTo' => $defaultTo->toDateString(),
            'apiBaseUrl' => url('/api/orders'),
            'detailBaseUrl' => url('/admin/orders'),
            'shops' => $this->shopManager->listShopsByEnvironment($env),
            'activeShopId' => $activeShopId,
            'status' => $request->session()->get('status'),
        ]);
    }

    public function sync(Request $request): RedirectResponse
    {
        $status = strtoupper((string) ($request->input('status') ?: '')) ?: null;
        $fromInput = $request->input('from');
        $toInput = $request->input('to');
        $shopId = $request->input('shop_id');
        $shopId = $shopId !== null && $shopId !== '' ? (int) $shopId : $this->shopContext->getActiveShopId();

        $from = $this->parseDateOrDefault($fromInput, CarbonImmutable::now()->subDays(14)->startOfDay());
        $to = $this->parseDateOrDefault($toInput, CarbonImmutable::now()->endOfDay());
        if ($from->greaterThan($to)) {
            [$from, $to] = [$to->startOfDay(), $from->endOfDay()];
        }

        $args = [
            '--from' => $from->startOfDay()->timestamp,
            '--to' => $to->endOfDay()->timestamp,
            '--range-field' => 'update_time',
            '--page-size' => 50,
        ];

        if ($shopId !== null) {
            $args['--shop-id'] = (string) $shopId;
        }
        if ($status) {
            $args['--status'] = $status;
        }

        try {
            $exitCode = Artisan::call('shopee:fetch-orders', $args);
            $ok = ($exitCode === 0);
            $message = $ok
                ? sprintf('Order sync started for shop %s (%s → %s).', $shopId ?? 'n/a', $from->toDateString(), $to->toDateString())
                : 'Order sync encountered an error. Check logs for details.';
            $statusArr = ['success' => $ok, 'message' => $message];
        } catch (\Throwable $e) {
            $statusArr = ['success' => false, 'message' => $e->getMessage()];
        }

        if ($shopId !== null) {
            $this->shopContext->setActiveShopId($shopId);
        }

        return redirect()->route('admin.orders.index')->with('status', $statusArr);
    }

    private function parseDateOrDefault(?string $value, CarbonImmutable $default): CarbonImmutable
    {
        if ($value === null || trim($value) === '') {
            return $default;
        }
        try {
            return CarbonImmutable::parse($value);
        } catch (\Throwable) {
            return $default;
        }
    }
}

