<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Shopee\ShopeeShopContext;
use App\Services\Shopee\ShopeeShopManager;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShopeeItemDashboardController extends Controller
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
        return view('admin.items.index', [
            'defaultFrom' => $defaultFrom->toDateString(),
            'defaultTo' => $defaultTo->toDateString(),
            'apiBaseUrl' => url('/api/items'),
            'shops' => $this->shopManager->listShopsByEnvironment($env),
            'activeShopId' => $activeShopId,
            'status' => $request->session()->get('status'),
        ]);
    }

    public function sync(Request $request): RedirectResponse
    {
        $shopId = $request->input('shop_id');
        $shopId = $shopId !== null && $shopId !== '' ? (int) $shopId : $this->shopContext->getActiveShopId();
        $status = strtoupper((string) ($request->input('status') ?: ''));
        $fromInput = $request->input('from');
        $toInput = $request->input('to');
        $includeExtra = $request->boolean('include_extra', true);

        $from = $this->parseDateOrDefault($fromInput, CarbonImmutable::now()->subDays(14)->startOfDay());
        $to = $this->parseDateOrDefault($toInput, CarbonImmutable::now()->endOfDay());
        if ($from->greaterThan($to)) {
            [$from, $to] = [$to->startOfDay(), $from->endOfDay()];
        }

        $args = [
            '--page-size' => 50,
        ];
        if ($shopId !== null) {
            $args['--shop-id'] = (string) $shopId;
        }
        if ($status !== '') {
            $args['--statuses'] = $status;
        }
        if ($fromInput) {
            $args['--update-from'] = $from->startOfDay()->timestamp;
        }
        if ($toInput) {
            $args['--update-to'] = $to->endOfDay()->timestamp;
        }
        if (! $includeExtra) {
            $args['--without-extra'] = true;
        }

        try {
            $exit = Artisan::call('shopee:inventory-sync', $args);
            $ok = ($exit === 0);
            $msg = $ok
                ? sprintf('Inventory sync started for shop %s (%s → %s).', $shopId ?? 'n/a', $from->toDateString(), $to->toDateString())
                : 'Inventory sync encountered an error. Check logs.';
            $statusArr = ['success' => $ok, 'message' => $msg];
        } catch (\Throwable $e) {
            $statusArr = ['success' => false, 'message' => $e->getMessage()];
        }

        if ($shopId !== null) {
            $this->shopContext->setActiveShopId($shopId);
        }

        return redirect()->route('admin.items.index')->with('status', $statusArr);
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
