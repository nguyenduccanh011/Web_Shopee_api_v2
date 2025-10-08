<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Shopee\ShopeeAdsService;
use App\Services\Shopee\ShopeeShopContext;
use App\Services\Shopee\ShopeeShopManager;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class ShopeeAdsDashboardController extends Controller
{
    public function __construct(
        private readonly ShopeeAdsService $adsService,
        private readonly ShopeeShopManager $shopManager,
        private readonly ShopeeShopContext $shopContext,
    ) {
    }

    public function index(Request $request): View
    {
        $activeShopId = $this->shopContext->getActiveShopId();
        $env = config('shopee.env', config('shopee.use_sandbox') ? 'sandbox' : 'production');
        $shops = $this->shopManager->listShopsByEnvironment($env);

        $days = (int) ($request->input('performance_days', 14));
        $hourlyDate = $this->parseDateOrDefault($request->input('hourly_date'), CarbonImmutable::now()->subDay());
        $recentBalances = $this->adsService->getRecentBalances(10, $activeShopId);
        $campaigns = $this->adsService->getCampaigns(50, $activeShopId);
        $dailyPerformance = $this->adsService->getDailyPerformance($days, $activeShopId);
        $dailySummary = $this->summarizeDailyPerformance($dailyPerformance);
        $campaignDailySummary = $this->adsService->getCampaignDailyPerformanceSummary($days, $activeShopId, 20);
        $hourlyPerformance = $this->adsService->getHourlyPerformance($hourlyDate, $activeShopId);
        $campaignHourlySummary = $this->adsService->getCampaignHourlySummary($hourlyDate, $activeShopId, 20);

        return view('admin.ads.index', [
            'latestBalance' => $recentBalances->first(),
            'recentBalances' => $recentBalances,
            'campaigns' => $campaigns,
            'dailyPerformance' => $dailyPerformance,
            'dailySummary' => $dailySummary,
            'performanceDays' => $days,
            'campaignDailySummary' => $campaignDailySummary,
            'hourlyDate' => $hourlyDate->toDateString(),
            'hourlyPerformance' => $hourlyPerformance,
            'campaignHourlySummary' => $campaignHourlySummary,
            'shops' => $shops,
            'activeShopId' => $activeShopId,
            'status' => $request->session()->get('status'),
        ]);
    }

    public function sync(Request $request): RedirectResponse
    {
        $target = $request->input('target', 'balance');
        $adType = $request->input('ad_type');
        $campaignIds = $this->parseCsv($request->input('campaign_ids'));
        $infoTypes = $this->parseCsv($request->input('info_types'));
        $shopId = $request->input('shop_id');
        $shopId = $shopId !== null && $shopId !== '' ? (int) $shopId : $this->shopContext->getActiveShopId();

        try {
            if ($target === 'campaigns') {
                $result = $this->adsService->syncCampaigns($adType ?: null, $shopId);

                $message = sprintf(
                    'Synced %d advertising campaign(s) for shop %s.',
                    $result['synced'],
                    $shopId ?? 'n/a'
                );
            } elseif ($target === 'campaign-settings') {
                $syncResult = $this->adsService->syncCampaignSettings(
                    empty($campaignIds) ? null : $campaignIds,
                    empty($infoTypes) ? ['1', '2', '3', '4'] : $infoTypes,
                    $shopId
                );

                $message = sprintf(
                    'Synced settings for %d campaign(s) in shop %s.',
                    $syncResult['synced'],
                    $shopId ?? 'n/a'
                );
            } elseif ($target === 'daily-performance') {
                $range = $this->resolveDateRange(
                    $request->input('start_date'),
                    $request->input('end_date')
                );

                $result = $this->adsService->syncDailyPerformance($range['start'], $range['end'], $shopId);

                $message = sprintf(
                    'Synced %d daily performance row(s) for shop %s.',
                    $result['synced'],
                    $shopId ?? 'n/a'
                );
            } elseif ($target === 'campaign-daily-performance') {
                $range = $this->resolveDateRange(
                    $request->input('start_date'),
                    $request->input('end_date')
                );

                $campaignIds = $this->parseCsv($request->input('campaign_ids'));
                $campaignIds = array_values(array_filter(array_map('intval', $campaignIds), fn ($v) => $v > 0));

                $result = $this->adsService->syncCampaignDailyPerformance(
                    empty($campaignIds) ? null : $campaignIds,
                    $range['start'],
                    $range['end'],
                    $shopId
                );

                $message = sprintf(
                    'Synced %d campaign daily performance row(s) for shop %s.',
                    $result['synced'],
                    $shopId ?? 'n/a'
                );
            } elseif ($target === 'hourly-performance') {
                $date = $this->parseDateOrDefault($request->input('date'), CarbonImmutable::now()->subDay());

                $result = $this->adsService->syncHourlyPerformance($date, $shopId);

                $message = sprintf(
                    'Synced %d hourly performance row(s) for shop %s.',
                    $result['synced'],
                    $shopId ?? 'n/a'
                );
            } elseif ($target === 'campaign-hourly-performance') {
                $date = $this->parseDateOrDefault($request->input('date'), CarbonImmutable::now()->subDay());
                $campaignIds = $this->parseCsv($request->input('campaign_ids'));
                $campaignIds = array_values(array_filter(array_map('intval', $campaignIds), fn ($v) => $v > 0));

                $result = $this->adsService->syncCampaignHourlyPerformance(
                    empty($campaignIds) ? null : $campaignIds,
                    $date,
                    $shopId
                );

                $message = sprintf(
                    'Synced %d campaign hourly performance row(s) for shop %s.',
                    $result['synced'],
                    $shopId ?? 'n/a'
                );
            } else {
                $snapshot = $this->adsService->syncBalance($shopId);

                $message = sprintf(
                    'Ads balance synced successfully: %s (shop %s)',
                    $snapshot->total_balance ?? 'n/a',
                    $snapshot->shop_id ?? 'n/a'
                );
            }

            if ($shopId !== null) {
                $this->shopContext->setActiveShopId($shopId);
            }

            $status = ['success' => true, 'message' => $message];
        } catch (Throwable $exception) {
            $status = ['success' => false, 'message' => $exception->getMessage()];
        }

        return redirect()->route('admin.ads.index')->with('status', $status);
    }

    private function parseCsv(?string $value): array
    {
        if ($value === null || trim($value) === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $value))));
    }

    private function resolveDateRange(?string $start, ?string $end): array
    {
        $endDate = $this->parseDateOrDefault($end, CarbonImmutable::now()->subDay());
        $startDate = $this->parseDateOrDefault($start, $endDate->subDays(13));

        if ($startDate->greaterThan($endDate)) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        return ['start' => $startDate->startOfDay(), 'end' => $endDate->endOfDay()];
    }

    private function parseDateOrDefault(?string $value, CarbonImmutable $default): CarbonImmutable
    {
        if ($value === null || trim($value) === '') {
            return $default;
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (Throwable) {
            return $default;
        }
    }

    private function summarizeDailyPerformance($rows): array
    {
        $totals = [
            'impressions' => 0,
            'clicks' => 0,
            'expense' => 0.0,
            'direct_gmv' => 0.0,
            'broad_gmv' => 0.0,
            'direct_orders' => 0,
            'broad_orders' => 0,
            'direct_items' => 0,
            'broad_items' => 0,
        ];

        foreach ($rows as $row) {
            $totals['impressions'] += (int) ($row->impression ?? 0);
            $totals['clicks'] += (int) ($row->clicks ?? 0);
            $totals['expense'] += (float) ($row->expense ?? 0);
            $totals['direct_gmv'] += (float) ($row->direct_gmv ?? 0);
            $totals['broad_gmv'] += (float) ($row->broad_gmv ?? 0);
            $totals['direct_orders'] += (int) ($row->direct_order ?? 0);
            $totals['broad_orders'] += (int) ($row->broad_order ?? 0);
            $totals['direct_items'] += (int) ($row->direct_item_sold ?? 0);
            $totals['broad_items'] += (int) ($row->broad_item_sold ?? 0);
        }

        $totals['ctr'] = $totals['impressions'] > 0
            ? round(($totals['clicks'] / $totals['impressions']) * 100, 2)
            : null;
        $totals['cpc'] = $totals['clicks'] > 0
            ? round($totals['expense'] / $totals['clicks'], 2)
            : null;
        $totals['direct_roas'] = $totals['expense'] > 0
            ? round($totals['direct_gmv'] / $totals['expense'], 2)
            : null;
        $totals['broad_roas'] = $totals['expense'] > 0
            ? round($totals['broad_gmv'] / $totals['expense'], 2)
            : null;

        return $totals;
    }
}
