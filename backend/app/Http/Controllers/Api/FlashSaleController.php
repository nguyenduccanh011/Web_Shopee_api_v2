<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ShopeeItem;
use App\Models\ShopeeOrder;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class FlashSaleController extends Controller
{
    public function orders(Request $request): JsonResponse
    {
        [$from, $to] = $this->resolveDateRange($request->query('from'), $request->query('to'));
        $shopId = $request->query('shop_id');
        $perPage = (int) $request->query('per_page', 20);
        $perPage = max(1, min(100, $perPage));

        $query = ShopeeOrder::query()
            ->when($shopId !== null && $shopId !== '', fn (Builder $q) => $q->where('shop_id', (int) $shopId))
            ->whereBetween(
                DB::raw('COALESCE(updated_at_remote, placed_at, created_at)'),
                [$from->toDateTimeString(), $to->toDateTimeString()]
            )
            ->whereHas('items', function (Builder $q) {
                $q->where('promotion_type', 'flash_sale');
            })
            ->withCount([
                'items as item_count',
                'packages as package_count',
            ])
            ->with(['items' => function ($q) {
                $q->where('promotion_type', 'flash_sale')
                  ->select('shopee_order_id', 'item_id', 'item_name', 'model_id', 'model_name', 'model_quantity_purchased', 'model_original_price', 'model_discounted_price', 'promotion_type');
            }])
            ->orderByDesc(DB::raw('COALESCE(updated_at_remote, placed_at, created_at)'));

        $paginated = $query->paginate($perPage)->appends($request->query());

        $paginated->setCollection(
            $paginated->getCollection()->map(function (ShopeeOrder $order) {
                return [
                    'order_sn' => $order->order_sn,
                    'order_status' => $order->order_status,
                    'total_amount' => $order->total_amount !== null ? (float) $order->total_amount : null,
                    'currency' => $order->currency,
                    'cod' => (bool) $order->cod,
                    'payment_method' => $order->payment_method,
                    'shipping_carrier' => $order->shipping_carrier,
                    'create_time' => $this->formatTimestamp($order->payload['create_time'] ?? null, $this->toImmutable($order->placed_at ?? $order->created_at)),
                    'update_time' => $this->formatTimestamp($order->payload['update_time'] ?? null, $this->toImmutable($order->updated_at_remote ?? $order->updated_at)),
                    'item_count' => $order->item_count ?? $order->items()->count(),
                    'package_count' => $order->package_count ?? $order->packages()->count(),
                    'flash_items' => $order->items->map(fn ($item) => [
                        'item_id' => $item->item_id,
                        'item_name' => $item->item_name,
                        'model_id' => $item->model_id,
                        'model_name' => $item->model_name,
                        'quantity' => $item->model_quantity_purchased,
                        'original_price' => $item->model_original_price !== null ? (float) $item->model_original_price : null,
                        'discounted_price' => $item->model_discounted_price !== null ? (float) $item->model_discounted_price : null,
                    ])->values(),
                ];
            })
        );

        return response()->json([
            'data' => $paginated->items(),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
                'last_page' => $paginated->lastPage(),
            ],
            'filters' => [
                'from' => $from->toAtomString(),
                'to' => $to->toAtomString(),
                'shop_id' => $shopId,
            ],
        ]);
    }

    public function items(Request $request): JsonResponse
    {
        $shopId = $request->query('shop_id');
        $keyword = trim((string) $request->query('q', ''));
        $perPage = (int) $request->query('per_page', 20);
        $perPage = max(1, min(100, $perPage));

        $query = ShopeeItem::query()
            ->when($shopId !== null && $shopId !== '', fn (Builder $q) => $q->where('shop_id', (int) $shopId))
            ->when($keyword !== '', function (Builder $q) use ($keyword) {
                $q->where(function (Builder $inner) use ($keyword) {
                    $inner->where('item_name', 'like', "%{$keyword}%")
                          ->orWhere('item_sku', 'like', "%{$keyword}%");
                });
            })
            ->whereHas('models', function (Builder $q) {
                $q->whereNotNull('promotion_id');
            })
            ->with(['models' => function ($q) {
                $q->whereNotNull('promotion_id')
                  ->select('model_id', 'item_id', 'shop_id', 'model_name', 'model_sku', 'promotion_id', 'price_info', 'stock_info');
            }])
            ->orderByDesc(DB::raw('COALESCE(item_updated_at, updated_at, created_at)'));

        $paginated = $query->paginate($perPage)->appends($request->query());

        $paginated->setCollection(
            $paginated->getCollection()->map(function (ShopeeItem $item) {
                return [
                    'item_id' => (string) $item->item_id,
                    'shop_id' => (int) $item->shop_id,
                    'item_name' => $item->item_name,
                    'item_sku' => $item->item_sku,
                    'image' => $this->firstImage($item->images ?? []),
                    'promotion_models' => $item->models->map(function ($m) {
                        [$min, $max] = $this->priceRange($m->price_info ?? []);
                        return [
                            'model_id' => (string) $m->model_id,
                            'model_name' => $m->model_name,
                            'model_sku' => $m->model_sku,
                            'promotion_id' => $m->promotion_id,
                            'price_min' => $min,
                            'price_max' => $max,
                            'stock_total' => $this->stockTotal($m->stock_info ?? []),
                        ];
                    })->values(),
                ];
            })
        );

        return response()->json([
            'data' => $paginated->items(),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
                'last_page' => $paginated->lastPage(),
            ],
            'filters' => [
                'q' => $keyword,
                'shop_id' => $shopId,
            ],
        ]);
    }

    private function resolveDateRange(?string $from, ?string $to): array
    {
        $defaultTo = CarbonImmutable::now()->endOfDay();
        $defaultFrom = CarbonImmutable::now()->subDays(14)->startOfDay();

        $parsedFrom = $from ? $this->parseDate($from, $defaultFrom) : $defaultFrom;
        $parsedTo = $to ? $this->parseDate($to, $defaultTo) : $defaultTo;

        if ($parsedFrom->greaterThan($parsedTo)) {
            [$parsedFrom, $parsedTo] = [$parsedTo->startOfDay(), $parsedFrom->endOfDay()];
        }
        if ($parsedFrom->diffInDays($parsedTo) > 15) {
            $parsedFrom = $parsedTo->subDays(15)->startOfDay();
        }
        return [$parsedFrom->startOfDay(), $parsedTo->endOfDay()];
    }

    private function parseDate(string $value, CarbonImmutable $fallback): CarbonImmutable
    {
        if (ctype_digit($value)) {
            try {
                return CarbonImmutable::createFromTimestamp((int) $value);
            } catch (Throwable) {
                return $fallback;
            }
        }
        try {
            return CarbonImmutable::parse($value);
        } catch (Throwable) {
            return $fallback;
        }
    }

    private function formatTimestamp(mixed $value, ?CarbonInterface $fallback = null): ?string
    {
        if ($value === null || $value === '') {
            return $fallback?->toAtomString();
        }
        try {
            if (is_numeric($value)) {
                return CarbonImmutable::createFromTimestamp((int) $value)->toAtomString();
            }
            return CarbonImmutable::parse((string) $value)->toAtomString();
        } catch (Throwable) {
            return $fallback?->toAtomString();
        }
    }

    private function firstImage(array $images): ?string
    {
        if (empty($images)) return null;
        $first = $images[0];
        if (is_string($first)) return $first;
        if (is_array($first)) {
            foreach (['image_url', 'url'] as $k) {
                if (isset($first[$k]) && is_string($first[$k])) return $first[$k];
            }
        }
        return null;
    }

    private function priceRange(array $priceInfo): array
    {
        $values = [];
        foreach ($priceInfo as $entry) {
            if (!is_array($entry)) continue;
            foreach (['current_price', 'original_price', 'price'] as $key) {
                if (isset($entry[$key]) && is_numeric($entry[$key])) {
                    $values[] = (float) $entry[$key];
                }
            }
        }
        if (empty($values)) {
            return [null, null];
        }
        return [min($values), max($values)];
    }

    private function stockTotal(array $stockInfo): ?int
    {
        $total = 0;
        $found = false;
        foreach ($stockInfo as $entry) {
            if (!is_array($entry)) continue;
            foreach (['available_stock', 'normal_stock', 'stock'] as $key) {
                if (isset($entry[$key]) && is_numeric($entry[$key])) {
                    $total += (int) $entry[$key];
                    $found = true;
                    break;
                }
            }
        }
        return $found ? $total : null;
    }
}

