<?php


namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Shopee\ShopeeEscrowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class OrderEscrowController extends Controller
{
    public function __construct(private readonly ShopeeEscrowService $escrowService)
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
            $payload = $this->escrowService->fetch($orderSn, $shopId);
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 503);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'Unable to fetch escrow detail from Shopee.',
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

        return response()->json([
            'order_sn' => $orderSn,
            'escrow' => $payload['response'] ?? null,
            'request_id' => $payload['request_id'] ?? null,
        ]);
    }

    private function statusForError(string $code): int
    {
        return match ($code) {
            'error_param', 'error_sign', 'error_data' => 400,
            'order_not_found', 'common.error_not_found' => 404,
            'error_auth', 'error_permission' => 401,
            'error_shop' => 403,
            'error_server', 'error_network' => 502,
            default => 502,
        };
    }
}
