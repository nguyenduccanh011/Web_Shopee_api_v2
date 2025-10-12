<?php

namespace App\Services\Shopee;

use App\Models\ShopeeOrder;
use App\Models\ShopeeOrderPackage;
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

    public function syncPackageDetails(array $packagePayloads): void
    {
        if (empty($packagePayloads)) {
            return;
        }

        foreach ($packagePayloads as $payload) {
            $packageNumber = Arr::get($payload, 'package_number');

            if (! $packageNumber) {
                continue;
            }

            $package = ShopeeOrderPackage::query()->where('package_number', $packageNumber)->first();

            if (! $package instanceof ShopeeOrderPackage) {
                continue;
            }

            $trackingNumber = Arr::get($payload, 'tracking_number', Arr::get($payload, 'first_mile_tracking_number'));

            $package->fill(array_filter([
                'package_status' => Arr::get($payload, 'status'),
                'shipping_carrier' => Arr::get($payload, 'shipping_carrier'),
                'logistics_channel_id' => Arr::get($payload, 'logistics_channel_id'),
                'fulfillment_status' => Arr::get($payload, 'fulfillment_status'),
                'status_updated_at' => $this->timestampToDateTime(Arr::get($payload, 'update_time')),
                'allow_self_design_awb' => Arr::get($payload, 'allow_self_design_awb'),
                'days_to_ship' => Arr::get($payload, 'days_to_ship'),
                'package_ship_by_date' => $this->timestampToDateTime(Arr::get($payload, 'ship_by_date')),
                'pickup_done_time' => $this->timestampToDateTime(Arr::get($payload, 'pickup_done_time')),
                'is_split_up' => Arr::get($payload, 'is_split_up'),
                'pending_terms' => Arr::get($payload, 'pending_terms'),
                'parcel_chargeable_weight_gram' => Arr::get($payload, 'parcel_chargeable_weight_gram'),
                'tracking_number_expiration_at' => $this->timestampToDateTime(Arr::get($payload, 'tracking_number_expiration_date')),
                'recipient_address_snapshot' => Arr::get($payload, 'recipient_address'),
                'tracking_number' => $trackingNumber,
            ], static fn ($value) => $value !== null && $value !== ''));

            $package->payload = array_merge($package->payload ?? [], $payload);
            $package->save();
        }
    }

    private function mapOrderAttributes(array $orderPayload, int $shopId, ?int $mainAccountId): array
    {
        $recipient = Arr::get($orderPayload, 'recipient_address', []);
        $items = Arr::get($orderPayload, 'item_list', []);
        $totalAmount = $this->computeTotalAmount($orderPayload, $items);

        return array_filter([
            'shop_id' => $shopId,
            'main_account_id' => $mainAccountId,
            'region' => Arr::get($orderPayload, 'region'),
            'currency' => Arr::get($orderPayload, 'currency'),
            'order_status' => Arr::get($orderPayload, 'order_status'),
            'payment_method' => Arr::get($orderPayload, 'payment_method', Arr::get($orderPayload, 'payment_info.payment_method')),
            'shipping_carrier' => Arr::get($orderPayload, 'shipping_carrier'),
            'cod' => (bool) Arr::get($orderPayload, 'cod', false),
            'total_amount' => $totalAmount,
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

    private function computeTotalAmount(array $orderPayload, array $items): ?string
    {
        $candidates = [];
        $candidates[] = Arr::get($orderPayload, 'total_amount');
        $candidates[] = Arr::get($orderPayload, 'price_info.total_amount');
        $candidates[] = Arr::get($orderPayload, 'price_info.order_total');
        $candidates[] = Arr::get($orderPayload, 'price_info.total');
        $candidates[] = Arr::get($orderPayload, 'buyer_total_amount');

        // Some responses use list form for price_info
        $priceInfo = Arr::get($orderPayload, 'price_info');
        if (is_array($priceInfo) && array_is_list($priceInfo)) {
            foreach ($priceInfo as $row) {
                if (!is_array($row)) continue;
                foreach (['total_amount','order_total','total','buyer_total_amount','amount'] as $k) {
                    if (isset($row[$k])) { $candidates[] = $row[$k]; }
                }
                // sometimes {name: 'total_amount', value: '...'}
                if (isset($row['name']) && isset($row['value']) && in_array($row['name'], ['total_amount','order_total','total','buyer_total_amount'], true)) {
                    $candidates[] = $row['value'];
                }
            }
        }

        foreach ($candidates as $val) {
            $norm = $this->normalizeAmount($val);
            if ($norm !== null) {
                return $norm;
            }
        }

        // Fallback: sum of model_total_price, else quantity * discounted price
        $sum = 0.0;
        $has = false;
        foreach ($items as $it) {
            $mt = Arr::get($it, 'model_total_price');
            if ($mt !== null && is_numeric($mt)) {
                $sum += (float) $mt;
                $has = true;
                continue;
            }
            $qty = Arr::get($it, 'model_quantity_purchased');
            $disc = Arr::get($it, 'model_discounted_price');
            if (is_numeric($qty) && is_numeric($disc)) {
                $sum += (float) $qty * (float) $disc;
                $has = true;
            }
        }

        if ($has) {
            return $this->normalizeAmount($sum);
        }

        return null;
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
                'allow_self_design_awb' => Arr::get($package, 'allow_self_design_awb'),
                'package_ship_by_date' => $this->timestampToDateTime(Arr::get($package, 'ship_by_date')),
                'pickup_done_time' => $this->timestampToDateTime(Arr::get($package, 'pickup_done_time')),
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
