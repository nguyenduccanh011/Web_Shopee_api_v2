<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ShopeeItem;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class ItemController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $status = $this->normalizeStatus($request->query('status'));
        $keyword = trim((string) $request->query('q', ''));
        $shopId = $request->query('shop_id');
        [$from, $to] = $this->resolveDateRange(
            $request->query('from'),
            $request->query('to')
        );

        $perPage = (int) $request->query('per_page', 20);
        $perPage = max(1, min(100, $perPage));

        $query = ShopeeItem::query()
            ->when($shopId !== null && $shopId !== '', fn (Builder $q) => $q->where('shop_id', (int) $shopId))
            ->when($status !== null && $status !== '', fn (Builder $q) => $q->where('item_status', $status))
            ->when($keyword !== '', function (Builder $q) use ($keyword) {
                $q->where(function (Builder $inner) use ($keyword) {
                    $inner->where('item_name', 'like', "%{$keyword}%")
                        ->orWhere('item_sku', 'like', "%{$keyword}%");
                });
            })
            ->whereBetween(
                DB::raw('COALESCE(item_updated_at, updated_at, created_at)'),
                [$from->toDateTimeString(), $to->toDateTimeString()]
            )
            ->orderByDesc(DB::raw('COALESCE(item_updated_at, updated_at, created_at)'));

        $paginated = $query->paginate($perPage)->appends($request->query());
        $paginated->setCollection(
            $paginated->getCollection()->map(fn (ShopeeItem $item) => $this->transform($item))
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
                'status' => $status,
                'q' => $keyword,
                'from' => $from->toAtomString(),
                'to' => $to->toAtomString(),
                'shop_id' => $shopId,
            ],
        ]);
    }

    public function show(Request $request, string $item_id): JsonResponse
    {
        $shopId = $request->query('shop_id');
        $include = (string) $request->query('include', '');

        $item = ShopeeItem::query()
            ->when($shopId !== null && $shopId !== '', fn (Builder $q) => $q->where('shop_id', (int) $shopId))
            ->where('item_id', $item_id)
            ->with('models')
            ->firstOrFail();

        $data = $this->transform($item);
        $data['images'] = $item->images ?? [];

        $data['models'] = $item->models->map(function ($m) {
            [$min, $max] = $this->priceRange($m->price_info ?? []);
            return [
                'model_id' => (string) $m->model_id,
                'model_name' => $m->model_name,
                'model_sku' => $m->model_sku,
                'model_status' => $m->model_status,
                'price_min' => $min,
                'price_max' => $max,
                'stock_total' => $this->stockTotal($m->stock_info ?? []),
            ];
        })->values();

        if (str_contains($include, 'payload')) {
            $data['payload'] = [
                'list' => $item->list_payload,
                'base' => $item->base_payload,
                'extra' => $item->extra_payload,
                'price_info' => $item->price_info,
                'stock_info' => $item->stock_info,
                'tier_variation' => $item->tier_variation,
                'standardise_tier_variation' => $item->standardise_tier_variation,
                'attributes' => $item->attributes,
                'logistic_info' => $item->logistic_info,
            ];
        }

        return response()->json(['data' => $data]);
    }

    private function transform(ShopeeItem $item): array
    {
        [$minPrice, $maxPrice] = $this->priceRange($item->price_info ?? []);
        $stockTotal = $this->stockTotal($item->stock_info ?? []);
        $image = $this->firstImage($item->images ?? []);

        return [
            'item_id' => (string) $item->item_id,
            'shop_id' => (int) $item->shop_id,
            'item_name' => $item->item_name,
            'item_sku' => $item->item_sku,
            'item_status' => $item->item_status,
            'has_model' => (bool) $item->has_model,
            'price_min' => $minPrice,
            'price_max' => $maxPrice,
            'stock_total' => $stockTotal,
            'image' => $image,
            'updated_at' => optional($item->item_updated_at ?? $item->updated_at)->toAtomString(),
        ];
    }

    private function normalizeStatus(?string $status): ?string
    {
        if ($status === null || trim($status) === '') {
            return null;
        }
        return strtoupper(trim($status));
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function resolveDateRange(?string $from, ?string $to): array
    {
        $defaultTo = CarbonImmutable::now()->endOfDay();
        $defaultFrom = CarbonImmutable::now()->subDays(14)->startOfDay();

        $parsedFrom = $from ? $this->parseDate($from, $defaultFrom) : $defaultFrom;
        $parsedTo = $to ? $this->parseDate($to, $defaultTo) : $defaultTo;

        if ($parsedFrom->greaterThan($parsedTo)) {
            [$parsedFrom, $parsedTo] = [$parsedTo->startOfDay(), $parsedFrom->endOfDay()];
        }

        if ($parsedFrom->diffInDays($parsedTo) > 31) {
            $parsedFrom = $parsedTo->subDays(31)->startOfDay();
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
        // Try common shapes: [{stock, available_stock, normal_stock, reserved_stock}...]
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

    private function firstImage(array $images): ?string
    {
        if (empty($images)) return null;
        // Shopee may store as array of URLs or array with key 'image_url'
        $first = $images[0];
        if (is_string($first)) return $first;
        if (is_array($first)) {
            foreach (['image_url', 'url'] as $k) {
                if (!empty($first[$k]) && is_string($first[$k])) return $first[$k];
            }
        }
        return null;
    }
}
