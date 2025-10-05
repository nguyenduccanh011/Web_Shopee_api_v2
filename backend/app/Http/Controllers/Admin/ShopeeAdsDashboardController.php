<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Shopee\ShopeeAdsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class ShopeeAdsDashboardController extends Controller
{
    public function __construct(private readonly ShopeeAdsService $adsService)
    {
    }

    public function index(Request $request): View
    {
        $recentBalances = $this->adsService->getRecentBalances(10);
        $campaigns = $this->adsService->getCampaigns(50);

        return view('admin.ads.index', [
            'latestBalance' => $recentBalances->first(),
            'recentBalances' => $recentBalances,
            'campaigns' => $campaigns,
            'status' => $request->session()->get('status'),
        ]);
    }

    public function sync(Request $request): RedirectResponse
    {
        $target = $request->input('target', 'balance');
        $adType = $request->input('ad_type');

        try {
            if ($target === 'campaigns') {
                $result = $this->adsService->syncCampaigns($adType ?: null);

                $message = sprintf(
                    'Synced %d advertising campaign(s).',
                    $result['synced']
                );
            } else {
                $snapshot = $this->adsService->syncBalance();

                $message = sprintf(
                    'Ads balance synced successfully: %s',
                    $snapshot->total_balance ?? 'n/a'
                );
            }

            $status = ['success' => true, 'message' => $message];
        } catch (Throwable $exception) {
            $status = ['success' => false, 'message' => $exception->getMessage()];
        }

        return redirect()->route('admin.ads.index')->with('status', $status);
    }
}
