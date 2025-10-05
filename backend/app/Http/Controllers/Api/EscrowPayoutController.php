<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Shopee\ShopeeEscrowService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class EscrowPayoutController extends Controller
{
    public function __invoke(Request $request, ShopeeEscrowService $escrowService): JsonResponse
    {
        try {
            [$from, $to] = $this->resolveRange(
                $request->query('from'),
                $request->query('to')
            );
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 400);
        }

        $pageSize = $this->normalizePageSize($request->query('page_size')); // no pagination but allow size limit
        $shopId = $request->query('shop_id');
        $normalizedShopId = $shopId !== null && $shopId !== '' ? (int) $shopId : null;

        try {
            $result = $escrowService->listEscrow($from->timestamp, $to->timestamp, $pageSize, $normalizedShopId);
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 502);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'Unable to retrieve escrow payouts from Shopee.',
            ], 500);
        }

        $entries = array_map(function (array $entry) {
            return [
                'order_sn' => $entry['order_sn'],
                'payout_amount' => $entry['payout_amount'],
                'escrow_release_time' => $this->formatTimestamp($entry['escrow_release_time']),
            ];
        }, $result['entries']);

        $summary = $this->buildSummary($result['entries']);

        return response()->json([
            'data' => $entries,
            'summary' => array_values($summary),
            'meta' => [
                'shop_id' => $result['shop_id'] ?? $normalizedShopId,
                'from' => $from->toAtomString(),
                'to' => $to->toAtomString(),
                'entry_count' => count($entries),
            ],
        ]);
    }

    private function resolveRange(?string $from, ?string $to): array
    {
        $defaultTo = CarbonImmutable::now()->endOfDay();
        $defaultFrom = $defaultTo->subDays(7)->startOfDay();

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
            return CarbonImmutable::createFromTimestamp((int) $value);
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (Throwable) {
            throw new RuntimeException('Invalid date value provided.');
        }
    }

    private function normalizePageSize(mixed $value): int
    {
        $size = (int) ($value ?: 40);

        return max(1, min(100, $size));
    }

    private function buildSummary(array $entries): array
    {
        $summary = [];

        foreach ($entries as $entry) {
            $timestamp = $entry['escrow_release_time'] ?? null;

            if (! $timestamp) {
                continue;
            }

            $date = CarbonImmutable::createFromTimestamp($timestamp)->toDateString();

            if (! isset($summary[$date])) {
                $summary[$date] = [
                    'date' => $date,
                    'order_count' => 0,
                    'total_payout' => 0.0,
                ];
            }

            $summary[$date]['order_count'] += 1;
            $summary[$date]['total_payout'] += (float) ($entry['payout_amount'] ?? 0);
        }

        return $summary;
    }

    private function formatTimestamp(?int $timestamp): ?string
    {
        if ($timestamp === null) {
            return null;
        }

        return CarbonImmutable::createFromTimestamp($timestamp)->toAtomString();
    }
}



