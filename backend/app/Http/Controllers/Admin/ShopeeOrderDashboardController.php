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
                // Prefill filters from query when available; fallback to defaults
        $fallbackTo = CarbonImmutable::now()->endOfDay();
        $fallbackFrom = CarbonImmutable::now()->subDays(14)->startOfDay();
        $from = $this->parseDateOrDefault($request->query('from'), $fallbackFrom);
        $to = $this->parseDateOrDefault($request->query('to'), $fallbackTo);
        if ($from->greaterThan($to)) {
            [$from, $to] = [$to->startOfDay(), $from->endOfDay()];
        }
        $activeShopId = $this->shopContext->getActiveShopId();

        $env = config('shopee.env', config('shopee.use_sandbox') ? 'sandbox' : 'production');
        return view('admin.orders.index', [
            'statuses' => ShopeeOrderStatus::cases(),
            'defaultFrom' => $from->toDateString(),
            'defaultTo' => $to->toDateString(),
            'apiBaseUrl' => url('/api/orders'),
            'detailBaseUrl' => url('/admin/orders'),
            'shops' => $this->shopManager->listShopsByEnvironment($env),
            'activeShopId' => $activeShopId,
            'status' => $request->session()->get('status'),
        ]);
    }

    public function sync(Request $request): RedirectResponse
    {
        // Long-running sync: extend execution time for HTTP context (best-effort)
        if (\function_exists('set_time_limit')) {
            @\set_time_limit(0);
        }
        @\ini_set('max_execution_time', '0');
        @\ini_set('request_terminate_timeout', '0');
        @\ignore_user_abort(true);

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
            $output = trim((string) Artisan::output());
            $ok = ($exitCode === 0);

            if ($ok) {
                $message = sprintf(
                    'Order sync completed for shop %s (%s — %s).',
                    $shopId ?? 'n/a',
                    $from->toDateString(),
                    $to->toDateString()
                );

                if ($output !== '') {
                    $lines = array_values(array_filter(preg_split('/\r?\n/', $output)));
                    $lastLine = end($lines) ?: null;
                    if ($lastLine) {
                        $message .= ' ' . $lastLine;
                    }
                }
            } else {
                $message = 'Order sync encountered an error. Check logs for details.';

                if ($output !== '') {
                    $firstLine = preg_split('/\r?\n/', $output)[0] ?? '';
                    if ($firstLine !== '') {
                        $message .= ' ' . $firstLine;
                    }
                }

                logger()->error('Order sync failed', [
                    'exit_code' => $exitCode,
                    'shop_id' => $shopId,
                    'from' => $from->toIso8601String(),
                    'to' => $to->toIso8601String(),
                    'args' => $args,
                    'output' => $output,
                ]);
            }

            $statusArr = ['success' => $ok, 'message' => $message];
        } catch (\Throwable $e) {
            logger()->error('Order sync threw exception', [
                'shop_id' => $shopId,
                'from' => $from->toIso8601String(),
                'to' => $to->toIso8601String(),
                'args' => $args,
                'error' => $e->getMessage(),
            ]);

            $statusArr = ['success' => false, 'message' => $e->getMessage()];
        }

        if ($shopId !== null) {
            $this->shopContext->setActiveShopId($shopId);
        }

                // Preserve selected filters across redirect so the list reflects the synced window
        return redirect()
            ->route('admin.orders.index', [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                // Avoid passing 'status' via query to not clash with flash message key
                'shop_id' => $shopId,
            ])
            ->with('status', $statusArr);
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






