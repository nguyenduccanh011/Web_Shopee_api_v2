<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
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

        $perPage = (int) $request->query('per_page', 20);
        $perPage = max(1, min(100, $perPage));

        $ordersQuery = ShopeeOrder::query()
            ->when($status, fn (Builder $query) => $query->where('order_status', $status))
            ->when($shopId !== null && $shopId !== '', fn (Builder $query) => $query->where('shop_id', (int) $shopId))
            ->whereBetween(
                DB::raw('COALESCE(updated_at_remote, placed_at, created_at)'),
                [$from->toDateTimeString(), $to->toDateTimeString()]
            )
            ->withCount([
                'items as item_count',
                'packages as package_count',
            ])
            ->orderByDesc(DB::raw('COALESCE(updated_at_remote, placed_at, created_at)'));

        $paginated = $ordersQuery->paginate($perPage)->appends($request->query());

        $paginated->setCollection(
            $paginated->getCollection()->map(fn (ShopeeOrder $order) => $this->transformSummary($order))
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
                'from' => $from->toAtomString(),
                'to' => $to->toAtomString(),
                'shop_id' => $shopId,
            ],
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
            'ship_by_date' => $this->formatTimestamp($order->payload['ship_by_date'] ?? null, $this->toImmutable($order->ship_by_date)),
            'buyer_username' => $order->buyer_username,
            'region' => $order->region,
            'item_count' => $order->item_count ?? $order->items()->count(),
            'package_count' => $order->package_count ?? $order->packages()->count(),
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
