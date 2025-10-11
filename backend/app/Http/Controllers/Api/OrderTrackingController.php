<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Shopee\ShopeeLogisticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class OrderTrackingController extends Controller
{
    public function __construct(private readonly ShopeeLogisticsService $logistics)
    {
    }

    public function __invoke(string $orderSn, Request $request): JsonResponse
    {
        if (trim($orderSn) === '') {
            return response()->json([
                'message' => 'Order number is required.',
            ], 400);
        }

        try {
            $shopId = $request->query('shop_id');
            $shopId = $shopId !== null && $shopId !== '' ? (int) $shopId : null;
            $packageNumber = $request->query('package_number');
            $payload = $this->logistics->getTrackingInfo($orderSn, $packageNumber ?: null, $shopId);
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 503);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'Unable to fetch tracking info from Shopee.',
            ], 500);
        }

        $error = $payload['error'] ?? null;
        if (! empty($error)) {
            return response()->json([
                'message' => $payload['message'] ?? 'Shopee API returned an error.',
                'code' => $error,
                'response' => $payload['response'] ?? null,
                'request_id' => $payload['request_id'] ?? null,
            ], $this->statusForError($error));
        }

        $resp = $payload['response'] ?? [];

        return response()->json([
            'order_sn' => $resp['order_sn'] ?? $orderSn,
            'package_number' => $resp['package_number'] ?? ($request->query('package_number') ?: null),
            'logistics_status' => $resp['logistics_status'] ?? null,
            'tracking_info' => $resp['tracking_info'] ?? [],
            'reversed_tracking_number' => $resp['reversed_tracking_number'] ?? null,
            'reversed_courier_name' => $resp['reversed_courier_name'] ?? null,
            'reversed_tracking_info' => $resp['reversed_tracking_info'] ?? [],
            'request_id' => $payload['request_id'] ?? null,
        ]);
    }

    private function statusForError(string $code): int
    {
        return match ($code) {
            'error_param', 'error_sign', 'error_data' => 400,
            'order_not_found', 'common.error_not_found', 'logistics.package_not_exist', 'logistics.package_number_not_exist' => 404,
            'error_auth', 'error_permission' => 401,
            'error_shop' => 403,
            'error_server', 'error_network' => 502,
            default => 502,
        };
    }
}

