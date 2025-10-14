<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Enums\ShopeeOrderStatus;
use App\Models\ShopeeOrder;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $status = $this->normalizeStatus($request->query('status'));
        [$from, $to] = $this->resolveDateRange(
            $request->query('from'),
            $request->query('to')
        );
        $shopId = $request->query('shop_id');
        $q = trim((string) $request->query('q', ''));
        $qField = (string) $request->query('q_field', '');

        $perPage = (int) $request->query('per_page', 20);
        $perPage = max(1, min(100, $perPage));

        // Base query for the current window/shop (used for both list and tab counts)
        $baseQuery = ShopeeOrder::query()
            ->when($shopId !== null && $shopId !== '', fn (Builder $query) => $query->where('shop_id', (int) $shopId))
            ->whereBetween(
                DB::raw('COALESCE(updated_at_remote, placed_at, created_at)'),
                [$from->toDateTimeString(), $to->toDateTimeString()]
            );

        // Listing query extends the base with optional status/search filters
        $ordersQuery = (clone $baseQuery)
            ->when($status, fn (Builder $query) => $query->where('order_status', $status))
            ->when($q !== '', function (Builder $query) use ($q, $qField) {
                $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
                return match (strtolower($qField)) {
                    'tracking_no', 'tracking_number' => $query->whereHas('packages', fn (Builder $q2) => $q2->where('tracking_number', 'like', $like)),
                    'buyer', 'buyer_username' => $query->where('buyer_username', 'like', $like),
                    'sku' => $query->where(function (Builder $q2) use ($like) {
                        $q2->whereHas('items', fn (Builder $qi) => $qi->where('model_sku', 'like', $like))
                           ->orWhereHas('items', fn (Builder $qi) => $qi->where('item_sku', 'like', $like));
                    }),
                    default => $query->where('order_sn', 'like', $like),
                };
            })
            ->with(['items', 'packages'])
            ->withCount([
                'items as item_count',
                'packages as package_count',
            ])
            ->orderByDesc(DB::raw('COALESCE(updated_at_remote, placed_at, created_at)'));

        $paginated = $ordersQuery->paginate($perPage)->appends($request->query());

        $paginated->setCollection(
            $paginated->getCollection()->map(fn (ShopeeOrder $order) => $this->transformSummary($order))
        );

        // Compute per-status counts for tabs (ignore search/status filters; respect shop/date window)
        $statusValues = ShopeeOrderStatus::values();
        $statusRows = (clone $baseQuery)
            ->select('order_status', DB::raw('COUNT(*) as cnt'))
            ->whereIn('order_status', $statusValues)
            ->groupBy('order_status')
            ->pluck('cnt', 'order_status')
            ->all();
        $totalCount = (clone $baseQuery)->count();
        $statusCounts = ['' => $totalCount];
        foreach ($statusValues as $sv) {
            $statusCounts[$sv] = (int) ($statusRows[$sv] ?? 0);
        }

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
                'from' => $from->toAtomString(),
                'to' => $to->toAtomString(),
                'shop_id' => $shopId,
                'q' => $q !== '' ? $q : null,
                'q_field' => $qField !== '' ? $qField : null,
            ],
            'status_counts' => $statusCounts,
        ]);
    }

    public function show(string $orderSn, Request $request): JsonResponse
    {
        if (trim($orderSn) === '') {
            return $this->badRequest('Order number is required.');
        }

        $includePayload = Str::contains($request->query('include', ''), 'payload');

        $order = ShopeeOrder::query()
            ->where('order_sn', $orderSn)
            ->with(['items', 'packages'])
            ->first();

        if (! $order instanceof ShopeeOrder) {
            return response()->json([
                'message' => 'Order not found.',
            ], 404);
        }

        return response()->json([
            'order' => $this->transformOrder($order, $includePayload),
        ]);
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

    private function transformSummary(ShopeeOrder $order): array
    {
        $firstItem = $order->items->first();
        $firstPackage = $order->packages->first();
        $firstImage = $firstItem ? (Arr::get($firstItem->payload ?? [], 'image_info.image_url')) : null;
        if (! $firstImage) {
            $firstImage = Arr::get($order->payload ?? [], 'item_list.0.image_info.image_url');
        }
        $pkgPayload = $firstPackage->payload ?? [];
        $shippingType = app(\App\Services\Shopee\LogisticsChannelMapper::class)
            ->nameFor($firstPackage->logistics_channel_id ?? null, $pkgPayload);
        // Compute a safe total when DB total is missing
        $computedTotal = null;
        if ($order->total_amount === null) {
            $pi = Arr::get($order->payload ?? [], 'price_info.total_amount');
            if (is_numeric($pi)) {
                $computedTotal = (float) $pi;
            } else {
                $sum = 0.0;
                foreach ($order->items as $it) {
                    if ($it->model_total_price !== null && is_numeric($it->model_total_price)) {
                        $sum += (float) $it->model_total_price;
                    }
                }
                $computedTotal = $sum > 0 ? $sum : null;
            }
        }

        return [
            'order_sn' => $order->order_sn,
            'order_status' => $order->order_status,
            'total_amount' => $order->total_amount !== null ? (float) $order->total_amount : $computedTotal,
            'currency' => $order->currency,
            'cod' => (bool) $order->cod,
            'payment_method' => $order->payment_method,
            'shipping_carrier' => $order->shipping_carrier,
            'tracking_number' => $firstPackage->tracking_number ?? null,
            'logistics_channel_id' => $firstPackage->logistics_channel_id ?? null,
            'shipping_type' => $shippingType,
            'create_time' => $this->formatTimestamp($order->payload['create_time'] ?? null, $this->toImmutable($order->placed_at ?? $order->created_at)),
            'update_time' => $this->formatTimestamp($order->payload['update_time'] ?? null, $this->toImmutable($order->updated_at_remote ?? $order->updated_at)),
            'ship_by_date' => $this->formatTimestamp($order->payload['ship_by_date'] ?? null, $this->toImmutable($order->ship_by_date)),
            'buyer_username' => $order->buyer_username,
            'region' => $order->region,
            'item_count' => $order->item_count ?? $order->items()->count(),
            'package_count' => $order->package_count ?? $order->packages()->count(),
            'first_item' => $firstItem ? [
                'item_name' => $firstItem->item_name,
                'model_name' => $firstItem->model_name,
                'quantity' => $firstItem->model_quantity_purchased,
                'item_sku' => $firstItem->item_sku,
                'model_sku' => $firstItem->model_sku,
                'image' => $firstImage,
            ] : null,
        ];
    }

    private function transformOrder(ShopeeOrder $order, bool $includePayload): array
    {
        $payload = $order->payload ?? [];

        return [
            'order_sn' => $order->order_sn,
            'order_status' => $order->order_status,
            'region' => $order->region,
            'currency' => $order->currency,
            'cod' => (bool) $order->cod,
            'payment_method' => $order->payment_method,
            'shipping_carrier' => $order->shipping_carrier,
            'total_amount' => $order->total_amount !== null ? (float) $order->total_amount : null,
            'estimated_shipping_fee' => $this->toFloat(Arr::get($payload, 'estimated_shipping_fee')),
            'actual_shipping_fee' => $this->toFloat(Arr::get($payload, 'actual_shipping_fee')),
            'reverse_shipping_fee' => $this->toFloat(Arr::get($payload, 'reverse_shipping_fee')),
            'fulfillment_flag' => Arr::get($payload, 'fulfillment_flag'),
            'pending_terms' => Arr::get($payload, 'pending_terms', []),
            'create_time' => $this->formatTimestamp(Arr::get($payload, 'create_time'), $this->toImmutable($order->placed_at ?? $order->created_at)),
            'update_time' => $this->formatTimestamp(Arr::get($payload, 'update_time'), $this->toImmutable($order->updated_at_remote ?? $order->updated_at)),
            'ship_by_date' => $this->formatTimestamp(Arr::get($payload, 'ship_by_date'), $this->toImmutable($order->ship_by_date)),
            'pay_time' => $this->formatTimestamp(Arr::get($payload, 'pay_time')),
            'buyer' => [
                'user_id' => $order->buyer_user_id,
                'username' => $order->buyer_username,
                'note' => $order->buyer_note,
                'message_to_seller' => Arr::get($payload, 'message_to_seller'),
            ],
            'recipient' => [
                'name' => $order->recipient_name,
                'phone' => $order->recipient_phone,
                'country' => $order->recipient_country,
                'state' => $order->recipient_state,
                'city' => $order->recipient_city,
                'district' => $order->recipient_district,
                'town' => $order->recipient_town,
                'zipcode' => $order->recipient_zipcode,
                'full_address' => $order->recipient_address,
            ],
            'items' => $order->items->map(fn ($item) => [
                'item_id' => $item->item_id,
                'item_name' => $item->item_name,
                'item_sku' => $item->item_sku,
                'model_id' => $item->model_id,
                'model_name' => $item->model_name,
                'model_sku' => $item->model_sku,
                'quantity' => $item->model_quantity_purchased,
                'original_price' => $item->model_original_price !== null ? (float) $item->model_original_price : null,
                'discounted_price' => $item->model_discounted_price !== null ? (float) $item->model_discounted_price : null,
                'total_price' => $item->model_total_price !== null ? (float) $item->model_total_price : null,
                'promotion_type' => $item->promotion_type,
                'payload' => $item->payload,
            ])->values(),
            'packages' => $order->packages->map(fn ($package) => [
                'package_number' => $package->package_number,
                'tracking_number' => $package->tracking_number,
                'package_status' => $package->package_status ?? ($package->payload['status'] ?? null),
                'logistics_status' => $package->payload['logistics_status'] ?? null,
                'logistics_channel_id' => $package->logistics_channel_id,
                'shipping_carrier' => $package->shipping_carrier,
                'allow_self_design_awb' => $package->payload['allow_self_design_awb'] ?? null,
                'payload' => $package->payload,
            ])->values(),
            'raw_payload' => $includePayload ? $payload : null,
        ];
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

    private function toImmutable(?CarbonInterface $value): ?CarbonImmutable
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof CarbonImmutable) {
            return $value;
        }

        return CarbonImmutable::createFromTimestamp($value->getTimestamp(), $value->getTimezone());
    }

    private function toFloat(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            return (float) $value;
        }

        return null;
    }

    private function badRequest(string $message): JsonResponse
    {
        return response()->json([
            'message' => $message,
        ], 400);
    }
}
