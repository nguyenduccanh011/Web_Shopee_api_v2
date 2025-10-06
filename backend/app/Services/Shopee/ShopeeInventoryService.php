<?php

namespace App\Services\Shopee;

use App\Models\ShopeeToken;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class ShopeeInventoryService
{
    public function __construct(
        private readonly ShopeeClient $client,
        private readonly ShopeeTokenManager $tokenManager,
        private readonly ShopeeInventoryPersister $persister,
        private readonly ShopeeShopContext $shopContext,
        private readonly ShopeeShopManager $shopManager,
    ) {
    }

    /**
     * @param array<int, string> $itemStatus
     * @return array{fetched: int, persisted: int, created: int, models_upserted: int, has_next_page: bool, next_offset: int}
     */
    public function sync(
        array $itemStatus = ['NORMAL'],
        ?int $updateTimeFrom = null,
        ?int $updateTimeTo = null,
        int $pageSize = 50,
        ?int $offset = 0,
        ?int $shopId = null,
        bool $includeExtraInfo = true
    ): array {
        $token = $this->resolveActiveToken($shopId);
        $token = $this->ensureFreshToken($token);

        $shopId = $token->shop_id;

        $this->shopContext->setActiveShopId($shopId);
        $this->shopManager->ensureShop($shopId, [
            'main_account_id' => $token->main_account_id,
        ]);

        $totalFetched = 0;
        $persisted = 0;
        $created = 0;
        $modelsUpserted = 0;

        $currentOffset = max(0, $offset ?? 0);
        $hasNextPage = true;
        $nextOffset = $currentOffset;

        while (true) {
            $listResponse = $this->callWithAuthRetry(
                fn (ShopeeToken $activeToken) => $this->client->getItemList(
                    $activeToken->access_token,
                    $shopId,
                    $currentOffset,
                    $pageSize,
                    $itemStatus,
                    $updateTimeFrom,
                    $updateTimeTo
                ),
                $token,
                'product/get_item_list'
            );

            $payload = Arr::get($listResponse, 'response', []);
            $items = Arr::get($payload, 'item', []);

            if (empty($items)) {
                $hasNextPage = (bool) Arr::get($payload, 'has_next_page', false);
                $nextOffset = (int) Arr::get($payload, 'next_offset', $currentOffset);

                if (! $hasNextPage || $nextOffset === $currentOffset) {
                    break;
                }

                $currentOffset = $nextOffset;
                continue;
            }

            $totalFetched += count($items);

            $listMetaById = [];
            $itemIds = [];

            foreach ($items as $entry) {
                $id = (string) Arr::get($entry, 'item_id');

                if ($id === '') {
                    continue;
                }

                $listMetaById[$id] = $entry;
                $itemIds[] = (int) $entry['item_id'];
            }

            if (empty($itemIds)) {
                break;
            }

            $baseById = $this->fetchBaseInfo($token, $shopId, $itemIds);
            $extraById = $includeExtraInfo ? $this->fetchExtraInfo($token, $shopId, $itemIds) : [];

            foreach ($itemIds as $itemId) {
                $key = (string) $itemId;
                $basePayload = $baseById[$key] ?? null;

                if (! is_array($basePayload) || empty($basePayload)) {
                    continue;
                }

                $listMeta = $listMetaById[$key] ?? [];
                $extraPayload = $extraById[$key] ?? null;

                $modelPayload = null;
                if ((bool) Arr::get($basePayload, 'has_model', false)) {
                    try {
                        $modelResponse = $this->callWithAuthRetry(
                            fn (ShopeeToken $activeToken) => $this->client->getModelList(
                                $activeToken->access_token,
                                $shopId,
                                $itemId
                            ),
                            $token,
                            'product/get_model_list'
                        );
                        $modelPayload = Arr::get($modelResponse, 'response');
                    } catch (RuntimeException $exception) {
                        Log::warning('Shopee inventory model sync failed', [
                            'shop_id' => $shopId,
                            'item_id' => $itemId,
                            'error' => $exception->getMessage(),
                        ]);
                    }
                }

                $result = $this->persister->persistItem(
                    $shopId,
                    $token->main_account_id,
                    $listMeta,
                    $basePayload,
                    $extraPayload,
                    $modelPayload
                );

                $persisted++;

                if ($result['created'] ?? false) {
                    $created++;
                }

                $modelsUpserted += $result['models_upserted'] ?? 0;
            }

            $hasNextPage = (bool) Arr::get($payload, 'has_next_page', false);
            $nextOffset = (int) Arr::get($payload, 'next_offset', $currentOffset);

            if (! $hasNextPage || $nextOffset === $currentOffset) {
                break;
            }

            $currentOffset = $nextOffset;
        }

        $now = CarbonImmutable::now();
        $token->last_synchronized_at = $now;
        $token->save();

        $this->shopManager->touchLastSync($shopId);

        return [
            'fetched' => $totalFetched,
            'persisted' => $persisted,
            'created' => $created,
            'models_upserted' => $modelsUpserted,
            'has_next_page' => $hasNextPage,
            'next_offset' => $nextOffset,
        ];
    }

    /**
     * @param array<int, int> $itemIds
     * @return array<string, array>
     */
    private function fetchBaseInfo(ShopeeToken &$token, int $shopId, array $itemIds): array
    {
        $results = [];

        foreach (array_chunk($itemIds, 50) as $chunk) {
            $response = $this->callWithAuthRetry(
                fn (ShopeeToken $activeToken) => $this->client->getItemBaseInfo(
                    $activeToken->access_token,
                    $shopId,
                    $chunk,
                    needTaxInfo: false,
                    needComplaintPolicy: false
                ),
                $token,
                'product/get_item_base_info'
            );

            $items = Arr::get($response, 'response.item_list', []);

            foreach ($items as $item) {
                $id = (string) Arr::get($item, 'item_id');

                if ($id === '') {
                    continue;
                }

                $results[$id] = $item;
            }
        }

        return $results;
    }

    /**
     * @param array<int, int> $itemIds
     * @return array<string, array>
     */
    private function fetchExtraInfo(ShopeeToken &$token, int $shopId, array $itemIds): array
    {
        $results = [];

        foreach (array_chunk($itemIds, 50) as $chunk) {
            $response = $this->callWithAuthRetry(
                fn (ShopeeToken $activeToken) => $this->client->getItemExtraInfo(
                    $activeToken->access_token,
                    $shopId,
                    $chunk
                ),
                $token,
                'product/get_item_extra_info'
            );

            $items = Arr::get($response, 'response.item_list', []);

            foreach ($items as $item) {
                $id = (string) Arr::get($item, 'item_id');

                if ($id === '') {
                    continue;
                }

                $results[$id] = $item;
            }
        }

        return $results;
    }

    private function resolveActiveToken(?int $shopId = null): ShopeeToken
    {
        $token = $this->tokenManager->getLatestToken($shopId);

        if (! $token instanceof ShopeeToken || empty($token->access_token) || $token->shop_id === null) {
            throw new RuntimeException('Shopee access token is missing. Authorize the integration and try again.');
        }

        return $token;
    }

    private function ensureFreshToken(ShopeeToken $token): ShopeeToken
    {
        if (
            $token->isAccessTokenExpired()
            || $token->willAccessTokenExpireWithin(CarbonImmutable::now()->addMinutes(5))
        ) {
            $token = $this->tokenManager->refresh($token);
        }

        return $token;
    }

    private function callWithAuthRetry(callable $callback, ShopeeToken &$token, string $operation): array
    {
        $attempt = 0;

        while ($attempt < 2) {
            $response = $callback($token);

            $error = $response['error'] ?? null;

            if ($error === null || $error === '') {
                return $response;
            }

            if ($error === 'error_auth' && $attempt === 0) {
                $token = $this->tokenManager->refresh($token);
                $attempt++;
                continue;
            }

            throw new RuntimeException(sprintf(
                'Shopee API error (%s): %s (%s)',
                $operation,
                $response['message'] ?? 'unknown error',
                $error
            ));
        }

        throw new RuntimeException(sprintf('Shopee API error (%s): exceeded retry attempts.', $operation));
    }
}
