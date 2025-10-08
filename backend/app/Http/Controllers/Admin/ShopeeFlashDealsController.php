<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShopeeItem;
use App\Models\ShopeeOrder;
use App\Services\Shopee\ShopeeShopContext;
use App\Services\Shopee\ShopeeShopManager;
use App\Services\Shopee\ShopeeFlashSaleService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Throwable;

class ShopeeFlashDealsController extends Controller
{
    public function __construct(
        private readonly ShopeeShopManager $shopManager,
        private readonly ShopeeShopContext $shopContext,
        private readonly ShopeeFlashSaleService $flashSaleService,
    ) {
    }

    public function index(Request $request): View
    {
        $activeShopId = $this->shopContext->getActiveShopId();
        $env = config('shopee.env', config('shopee.use_sandbox') ? 'sandbox' : 'production');
        $shops = $this->shopManager->listShopsByEnvironment($env);

        [$from, $to] = $this->resolveDateRange(
            $request->input('from'),
            $request->input('to')
        );

        $q = trim((string) $request->input('q', ''));
        $shopId = $request->input('shop_id');
        $shopId = $shopId !== null && $shopId !== '' ? (int) $shopId : $activeShopId;

        // Orders with flash sale items
        $orders = ShopeeOrder::query()
            ->when($shopId !== null, fn (Builder $q2) => $q2->where('shop_id', $shopId))
            ->whereBetween(
                \Illuminate\Support\Facades\DB::raw('COALESCE(updated_at_remote, placed_at, created_at)'),
                [$from->toDateTimeString(), $to->toDateTimeString()]
            )
            ->whereHas('items', function (Builder $q2) {
                $q2->where('promotion_type', 'flash_sale');
            })
            ->with(['items' => function ($q3) {
                $q3->where('promotion_type', 'flash_sale')
                   ->select('shopee_order_id', 'item_id', 'item_name', 'model_name', 'model_quantity_purchased', 'model_discounted_price');
            }])
            ->orderByDesc('updated_at')
            ->paginate(20, ['*'], 'orders_page')
            ->appends($request->query());

        // Items with promotion models (heuristic)
        $items = ShopeeItem::query()
            ->when($shopId !== null, fn (Builder $q2) => $q2->where('shop_id', $shopId))
            ->when($q !== '', function (Builder $b) use ($q) {
                $b->where(function (Builder $inner) use ($q) {
                    $inner->where('item_name', 'like', "%{$q}%")
                          ->orWhere('item_sku', 'like', "%{$q}%");
                });
            })
            ->whereHas('models', function (Builder $q2) {
                $q2->whereNotNull('promotion_id');
            })
            ->withCount(['models as promotion_model_count' => function ($q2) {
                $q2->whereNotNull('promotion_id');
            }])
            ->orderByDesc('item_updated_at')
            ->paginate(20, ['*'], 'items_page')
            ->appends($request->query());

        // Shop flash sales via live Shopee API
        $fsType = (int) ($request->input('fs_type', 0));
        $fsFrom = $request->input('fs_from');
        $fsTo = $request->input('fs_to');
        $fsSaleId = $request->input('fs_sale_id');

        $fsStart = $fsFrom ? CarbonImmutable::parse($fsFrom)->startOfDay() : null;
        $fsEnd = $fsTo ? CarbonImmutable::parse($fsTo)->endOfDay() : null;

        $flashSales = null;
        $flashSaleItems = null;
        try {
            $flashSales = $this->flashSaleService->listSales($fsType, $fsStart, $fsEnd, 0, 20, $shopId);
            if ($fsSaleId) {
                $flashSaleItems = $this->flashSaleService->listSaleItems((int) $fsSaleId, 0, 50, $shopId);
            }
        } catch (\Throwable $e) {
            $flashSales = ['error' => $e->getMessage()];
        }

        return view('admin.flash.index', [
            'shops' => $shops,
            'activeShopId' => $shopId,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'q' => $q,
            'orders' => $orders,
            'items' => $items,
            'fsType' => $fsType,
            'fsFrom' => $fsFrom,
            'fsTo' => $fsTo,
            'fsSaleId' => $fsSaleId,
            'flashSales' => $flashSales,
            'flashSaleItems' => $flashSaleItems,
            'status' => $request->session()->get('status'),
        ]);
    }

    private function resolveDateRange(?string $from, ?string $to): array
    {
        $defaultTo = CarbonImmutable::now()->endOfDay();
        $defaultFrom = $defaultTo->subDays(13)->startOfDay();

        $parsedFrom = $from ? $this->parseDateOrDefault($from, $defaultFrom) : $defaultFrom;
        $parsedTo = $to ? $this->parseDateOrDefault($to, $defaultTo) : $defaultTo;

        if ($parsedFrom->greaterThan($parsedTo)) {
            [$parsedFrom, $parsedTo] = [$parsedTo->startOfDay(), $parsedFrom->endOfDay()];
        }

        return [$parsedFrom->startOfDay(), $parsedTo->endOfDay()];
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



