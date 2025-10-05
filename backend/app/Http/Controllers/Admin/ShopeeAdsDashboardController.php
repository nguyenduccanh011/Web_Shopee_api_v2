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
        $shops = $this->shopManager->listShops();

        $recentBalances = $this->adsService->getRecentBalances(10, $activeShopId);
        $campaigns = $this->adsService->getCampaigns(50, $activeShopId);
        $dailyPerformance = $this->adsService->getDailyPerformance((int) ($request->input('performance_days', 14)), $activeShopId);

        return view('admin.ads.index', [
            'latestBalance' => $recentBalances->first(),
            'recentBalances' => $recentBalances,
            'campaigns' => $campaigns,
            'dailyPerformance' => $dailyPerformance,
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
}
