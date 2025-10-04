<?php

namespace App\Services\Shopee;

use App\Models\ShopeeOrder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ShopeeOrderPersister
{
    /**
     * Persist a Shopee order payload and its related entities.
     *
     * @return array{0: ShopeeOrder, 1: bool} Returns the stored model and whether it was newly created.
     */
    public function persist(array $orderPayload, int $shopId, ?int $mainAccountId = null): array
    {
        $orderSn = Arr::get($orderPayload, 'order_sn');

        if (! $orderSn) {
            throw new InvalidArgumentException('Missing order_sn in Shopee order payload.');
        }

        return DB::transaction(function () use ($orderPayload, $orderSn, $shopId, $mainAccountId) {
            $order = ShopeeOrder::query()->firstOrNew(['order_sn' => $orderSn]);
            $created = ! $order->exists;

            $order->fill($this->mapOrderAttributes($orderPayload, $shopId, $mainAccountId));
            $order->payload = $orderPayload;
            $order->last_synced_at = now();
            $order->save();

            $order->items()->delete();
            foreach ($this->mapItems($orderPayload, $orderSn) as $itemData) {
                $order->items()->create($itemData);
            }

            $order->packages()->delete();
            foreach ($this->mapPackages($orderPayload, $orderSn) as $packageData) {
                $order->packages()->create($packageData);
            }

            return [$order->fresh(['items', 'packages']), $created];
        });
    }

    private function mapOrderAttributes(array $orderPayload, int $shopId, ?int $mainAccountId): array
    {
        $recipient = Arr::get($orderPayload, 'recipient_address', []);

        return array_filter([
            'shop_id' => $shopId,
            'main_account_id' => $mainAccountId,
            'region' => Arr::get($orderPayload, 'region'),
            'currency' => Arr::get($orderPayload, 'currency'),
            'order_status' => Arr::get($orderPayload, 'order_status'),
            'payment_method' => Arr::get($orderPayload, 'payment_method', Arr::get($orderPayload, 'payment_info.payment_method')),
            'shipping_carrier' => Arr::get($orderPayload, 'shipping_carrier'),
            'cod' => (bool) Arr::get($orderPayload, 'cod', false),
            'total_amount' => $this->normalizeAmount(Arr::get($orderPayload, 'total_amount', Arr::get($orderPayload, 'price_info.total_amount'))),
            'buyer_user_id' => $this->stringify(Arr::get($orderPayload, 'buyer_user_id')),
            'buyer_username' => Arr::get($orderPayload, 'buyer_username'),
            'buyer_note' => Arr::get($orderPayload, 'note'),
            'recipient_name' => Arr::get($recipient, 'name'),
            'recipient_phone' => Arr::get($recipient, 'phone'),
            'recipient_country' => Arr::get($recipient, 'country', Arr::get($recipient, 'region')),
            'recipient_state' => Arr::get($recipient, 'state'),
            'recipient_city' => Arr::get($recipient, 'city'),
            'recipient_district' => Arr::get($recipient, 'district'),
            'recipient_town' => Arr::get($recipient, 'town'),
            'recipient_zipcode' => Arr::get($recipient, 'zipcode'),
            'recipient_address' => Arr::get($recipient, 'full_address', Arr::get($recipient, 'address_line')),
            'placed_at' => $this->timestampToDateTime(Arr::get($orderPayload, 'create_time')),
            'updated_at_remote' => $this->timestampToDateTime(Arr::get($orderPayload, 'update_time')),
            'ship_by_date' => $this->timestampToDateTime(Arr::get($orderPayload, 'ship_by_date')),
        ], static fn ($value) => $value !== null && $value !== '');
    }

    /**
     * @return array[]
     */
    private function mapItems(array $orderPayload, string $orderSn): array
    {
        $items = [];

        foreach (Arr::get($orderPayload, 'item_list', []) as $item) {
            $items[] = array_filter([
                'order_sn' => $orderSn,
                'item_id' => $this->stringify(Arr::get($item, 'item_id')),
                'item_name' => Arr::get($item, 'item_name'),
                'item_sku' => Arr::get($item, 'item_sku'),
                'model_id' => $this->stringify(Arr::get($item, 'model_id')),
                'model_name' => Arr::get($item, 'model_name'),
                'model_sku' => Arr::get($item, 'model_sku'),
                'model_quantity_purchased' => Arr::get($item, 'model_quantity_purchased'),
                'model_original_quantity' => Arr::get($item, 'model_original_quantity'),
                'model_original_price' => $this->normalizeAmount(Arr::get($item, 'model_original_price')),
                'model_discounted_price' => $this->normalizeAmount(Arr::get($item, 'model_discounted_price')),
                'model_total_price' => $this->normalizeAmount(Arr::get($item, 'model_total_price')),
                'promotion_type' => Arr::get($item, 'promotion_type'),
                'payload' => $item,
            ], static fn ($value) => $value !== null && $value !== '');
        }

        return $items;
    }

    /**
     * @return array[]
     */
    private function mapPackages(array $orderPayload, string $orderSn): array
    {
        $packages = [];

        foreach (Arr::get($orderPayload, 'package_list', []) as $package) {
            $packages[] = array_filter([
                'order_sn' => $orderSn,
                'package_number' => Arr::get($package, 'package_number'),
                'tracking_number' => Arr::get($package, 'first_mile_tracking_number', Arr::get($package, 'tracking_number')),
                'shipping_carrier' => Arr::get($package, 'shipping_carrier'),
                'logistics_channel_id' => Arr::get($package, 'logistics_channel_id'),
                'package_status' => Arr::get($package, 'status'),
                'payload' => $package,
            ], static fn ($value) => $value !== null && $value !== '');
        }

        return $packages;
    }

    private function timestampToDateTime(mixed $value): ?CarbonImmutable
    {
        if ($value === null) {
            return null;
        }

        if (! is_numeric($value)) {
            return null;
        }

        return CarbonImmutable::createFromTimestamp((int) $value);
    }

    private function normalizeAmount(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_numeric($value)) {
            return null;
        }

        return number_format((float) $value, 2, '.', '');
    }

    private function stringify(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (string) $value;
    }
}
