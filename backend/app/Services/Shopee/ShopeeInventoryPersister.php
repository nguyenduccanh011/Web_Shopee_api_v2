<?php

namespace App\Services\Shopee;

use App\Models\ShopeeItem;
use App\Models\ShopeeItemModel;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class ShopeeInventoryPersister
{
    /**
     * @return array{item: ShopeeItem, created: bool, models_upserted: int}
     */
    public function persistItem(
        int $shopId,
        ?int $mainAccountId,
        array $listMeta,
        array $basePayload,
        ?array $extraPayload,
        ?array $modelPayload
    ): array {
        $itemId = (int) Arr::get($basePayload, 'item_id', Arr::get($listMeta, 'item_id'));

        return DB::transaction(function () use ($shopId, $mainAccountId, $listMeta, $basePayload, $extraPayload, $modelPayload, $itemId) {
            $item = ShopeeItem::query()->firstOrNew([
                'item_id' => $itemId,
                'shop_id' => $shopId,
            ]);

            $created = ! $item->exists;

            $attributes = $this->mapItemAttributes($shopId, $mainAccountId, $listMeta, $basePayload, $extraPayload, $modelPayload);
            $item->fill($attributes);
            $item->synced_at = CarbonImmutable::now();
            $item->save();

            $modelsUpserted = $this->syncModels($item, $modelPayload);

            return [
                'item' => $item->fresh('models'),
                'created' => $created,
                'models_upserted' => $modelsUpserted,
            ];
        });
    }

    private function mapItemAttributes(
        int $shopId,
        ?int $mainAccountId,
        array $listMeta,
        array $basePayload,
        ?array $extraPayload,
        ?array $modelPayload
    ): array {
        $preOrder = Arr::get($basePayload, 'pre_order', []);
        $stockInfo = Arr::get($basePayload, 'stock_info_v2');
        $description = Arr::get($basePayload, 'description');

        if ($description === null && ($extended = Arr::get($basePayload, 'description_info.extended_description.field_list'))) {
            $description = json_encode($extended, JSON_UNESCAPED_UNICODE);
        }

        return array_filter([
            'item_id' => (int) Arr::get($basePayload, 'item_id', Arr::get($listMeta, 'item_id')),
            'shop_id' => $shopId,
            'main_account_id' => $mainAccountId,
            'category_id' => Arr::get($basePayload, 'category_id'),
            'item_status' => Arr::get($listMeta, 'item_status', Arr::get($basePayload, 'item_status')),
            'item_name' => Arr::get($basePayload, 'item_name'),
            'item_sku' => Arr::get($basePayload, 'item_sku'),
            'description_type' => Arr::get($basePayload, 'description_type'),
            'description' => $description,
            'has_model' => (bool) Arr::get($basePayload, 'has_model', Arr::get($modelPayload ?? [], 'model')),
            'is_fulfillment_by_shopee' => (bool) Arr::get($basePayload, 'is_fulfillment_by_shopee', false),
            'is_kit' => (bool) Arr::get($listMeta, 'tag.kit', Arr::get($basePayload, 'tag.kit', false)),
            'deboost' => (bool) Arr::get($basePayload, 'deboost', false),
            'is_preorder' => (bool) Arr::get($preOrder, 'is_pre_order', false),
            'days_to_ship' => Arr::get($preOrder, 'days_to_ship'),
            'weight' => $this->toNullableDecimal(Arr::get($basePayload, 'weight')),
            'package_length' => Arr::get($basePayload, 'dimension.package_length'),
            'package_width' => Arr::get($basePayload, 'dimension.package_width'),
            'package_height' => Arr::get($basePayload, 'dimension.package_height'),
            'price_info' => Arr::get($basePayload, 'price_info'),
            'images' => Arr::get($basePayload, 'image.image_url_list'),
            'promotion_images' => Arr::get($basePayload, 'promotion_image'),
            'logistic_info' => Arr::get($basePayload, 'logistic_info'),
            'stock_info' => $stockInfo,
            'advance_stock' => Arr::get($stockInfo, 'advance_stock'),
            'tier_variation' => Arr::get($modelPayload ?? [], 'tier_variation'),
            'standardise_tier_variation' => Arr::get($modelPayload ?? [], 'standardise_tier_variation'),
            'attributes' => Arr::get($basePayload, 'attribute_list'),
            'brand' => Arr::get($basePayload, 'brand'),
            'videos' => Arr::get($basePayload, 'video_info'),
            'tags' => Arr::get($listMeta, 'tag'),
            'complaint_policy' => Arr::get($basePayload, 'complaint_policy'),
            'tax_info' => Arr::get($basePayload, 'tax_info'),
            'compatibility_info' => Arr::get($basePayload, 'compatibility_info'),
            'certification_info' => Arr::get($basePayload, 'certification_info'),
            'sale' => Arr::get($extraPayload, 'sale'),
            'views' => Arr::get($extraPayload, 'views'),
            'likes' => Arr::get($extraPayload, 'likes'),
            'rating_star' => $this->toNullableDecimal(Arr::get($extraPayload, 'rating_star'), 2),
            'comment_count' => Arr::get($extraPayload, 'comment_count'),
            'item_created_at' => $this->timestampToDateTime(Arr::get($basePayload, 'create_time')),
            'item_updated_at' => $this->timestampToDateTime(Arr::get($basePayload, 'update_time', Arr::get($listMeta, 'update_time'))),
            'scheduled_publish_time' => $this->timestampToDateTime(Arr::get($basePayload, 'scheduled_publish_time')),
            'list_payload' => $listMeta ?: null,
            'base_payload' => $basePayload ?: null,
            'extra_payload' => $extraPayload ?: null,
        ], static fn ($value) => $value !== null);
    }

    private function syncModels(ShopeeItem $item, ?array $modelPayload): int
    {
        $modelList = Arr::get($modelPayload, 'model', []);

        if (empty($modelList)) {
            ShopeeItemModel::query()
                ->where('item_id', $item->item_id)
                ->where('shop_id', $item->shop_id)
                ->delete();

            return 0;
        }

        $modelIds = [];
        $upserted = 0;

        foreach ($modelList as $modelData) {
            $modelId = Arr::get($modelData, 'model_id');

            if ($modelId === null) {
                continue;
            }

            $modelIds[] = (int) $modelId;

            $model = ShopeeItemModel::query()->firstOrNew([
                'model_id' => (int) $modelId,
                'item_id' => (int) $item->item_id,
                'shop_id' => $item->shop_id,
            ]);

            $wasNew = ! $model->exists;

            $model->fill(array_filter([
                'model_name' => Arr::get($modelData, 'model_name'),
                'model_sku' => Arr::get($modelData, 'model_sku'),
                'model_status' => Arr::get($modelData, 'model_status'),
                'promotion_id' => Arr::get($modelData, 'promotion_id'),
                'tier_index' => Arr::get($modelData, 'tier_index'),
                'price_info' => Arr::get($modelData, 'price_info'),
                'stock_info' => Arr::get($modelData, 'stock_info_v2'),
                'weight' => $this->toNullableDecimal(Arr::get($modelData, 'weight')),
                'package_length' => Arr::get($modelData, 'dimension.package_length'),
                'package_width' => Arr::get($modelData, 'dimension.package_width'),
                'package_height' => Arr::get($modelData, 'dimension.package_height'),
                'is_fulfillment_by_shopee' => (bool) Arr::get($modelData, 'is_fulfillment_by_shopee', false),
                'model_payload' => $modelData,
            ], static fn ($value) => $value !== null));

            $model->save();

            if ($wasNew) {
                $upserted++;
            }
        }

        ShopeeItemModel::query()
            ->where('item_id', $item->item_id)
            ->where('shop_id', $item->shop_id)
            ->whereNotIn('model_id', $modelIds)
            ->delete();

        return $upserted;
    }

    private function timestampToDateTime(mixed $value): ?CarbonImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_numeric($value)) {
            return null;
        }

        return CarbonImmutable::createFromTimestamp((int) $value);
    }

    private function toNullableDecimal(mixed $value, int $scale = 3): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_numeric($value)) {
            return null;
        }

        return number_format((float) $value, $scale, '.', '');
    }
}
