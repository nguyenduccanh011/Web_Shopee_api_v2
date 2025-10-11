# Shopee API Integration Notes

_Last updated: 2025-10-06_

## Authorization Flow Overview
1. Generate the authorization link and share it with the seller.
   - Note: Shopee access tokens expire in 4 hours. The app refreshes them on demand using the stored refresh token; re-authorize only if Shopee revokes access or both tokens expire.
2. Seller signs in and grants permission to the application.
3. Shopee redirects to the configured `redirect_url` with a single-use `code` plus `shop_id` or `main_account_id`.
4. The app exchanges the `code` for `access_token` and `refresh_token`, then refreshes them when needed.

## Identifier and Token Lifecycles
- `partner_id` / `partner_key`: static credentials; `partner_key` signs every request.
- `sign`: HMAC-SHA256 signature computed per endpoint specification (see rules below).
- `code`: one-time authorization code, valid for 10 minutes.
- `access_token`: required for protected API calls, valid for 4 hours.
- `refresh_token`: used to obtain the next token pair, typically valid for 30 days.
- `authorization`: seller consent, typically valid for 365 days.

## Signature Rules (Authorization doc 2025-09-16)
Base string = concatenation without separators; hash with HMAC-SHA256 using `partner_key`.
- Public APIs: `partner_id + api_path + timestamp`
- Shop APIs: `partner_id + api_path + timestamp + access_token + shop_id`
- Merchant APIs: `partner_id + api_path + timestamp + access_token + merchant_id`
Send `partner_id`, `timestamp`, `sign` as query params for all requests. For token exchange/refresh, also include `partner_id` in JSON body.

## Core Endpoints
### Partner authorization (`/api/v2/shop/auth_partner`)
- Prod: `https://partner.shopeemobile.com/api/v2/shop/auth_partner`
- Sandbox: `https://openplatform.sandbox.test-stable.shopee.sg/api/v2/shop/auth_partner`
- Query: `partner_id`, `timestamp` (Unix, 5-minute validity), `sign`, `redirect`.
- Signature: public API formula.
- Revoke: `/api/v2/shop/cancel_auth_partner`.

### First token exchange (`/api/v2/auth/token/get`)
- Method: POST JSON.
- Query: `partner_id`, `timestamp`, `sign` (public).
- Body: `partner_id`, `code`, and `shop_id` or `main_account_id`.
- Response: `access_token`, `refresh_token`, `expire_in`, optional `shop_id_list` / `merchant_id_list`.

### Token refresh (`/api/v2/auth/access_token/get`)
- Method: POST JSON.
- Query: `partner_id`, `timestamp`, `sign` (public).
- Body: `partner_id`, `refresh_token`, plus `shop_id` or `merchant_id`.
- Response: new `access_token`, `refresh_token`, `expire_in`.

### Shop profile (`/api/v2/shop/get_shop_info`)
- Method: GET (shop signature formula).
- Response: `shop_name`, `region`, `status`, `is_cb`, `sip_affi_shops`, `auth_time`, `expire_time`, etc.

## Order Retrieval APIs (Phase 1)
### Order list (`/api/v2/order/get_order_list`)
- Method: GET (shop signature formula).
- Required: `time_range_field` (`create_time`|`update_time`), `time_from`, `time_to` (<=15 days), `page_size` (1–100).
- Optional: `cursor`, `order_status`, `response_optional_fields`, `request_order_status_pending`, `logistics_channel_id`.
- Response: `response.more` (bool), `response.next_cursor` (string), `response.order_list[]` with `order_sn` and optional fields.
- Errors: e.g., `order.order_list_invalid_time` for invalid windows.

#### Order status values
- UNPAID, READY_TO_SHIP, PROCESSED, RETRY_SHIP, SHIPPED, TO_CONFIRM_RECEIVE, IN_CANCEL, CANCELLED, TO_RETURN, COMPLETED.

### Order detail (`/api/v2/order/get_order_detail`)
- Method: GET (shop signature formula).
- Required: `order_sn_list` (comma-separated, max 50).
- Optional: `request_order_status_pending`, `response_optional_fields` (e.g., `total_amount`, `buyer_username`, `recipient_address`, `item_list`, `package_list`, `payment_info`, `price_info`, ...).
- Key fields: `order_sn`, `region`, `currency`, `cod`, `order_status`, `shipping_carrier`, `payment_method`, `create_time`, `update_time`, `ship_by_date`, nested `recipient_address`, `item_list`, `package_list`, `payment_info`, `pending_terms`, `advance_package`, etc.

#### Stored field mapping (MVP)
- Header: `order_sn`, `order_status`, `region`, `currency`, `cod`, `payment_method`, `shipping_carrier`, `total_amount`, `buyer_username`, `buyer_user_id`, `note`, `create_time`, `update_time`, `ship_by_date`.
- Recipient: `name`, `phone`, `country`, `state`, `city`, `district`, `town`, `zipcode`, `full_address`.
- Items: `item_id`, `item_name`, `item_sku`, `model_id`, `model_name`, `model_sku`, `model_quantity_purchased`, `model_original_price`, `model_discounted_price`, `model_total_price`, `promotion_type`.
- Packages: `package_number`, `tracking_number`, `shipping_carrier`, `logistics_channel_id`, `status`.
- Raw payload snapshot stored for orders and child records.

`php artisan shopee:fetch-orders` requests optional fields `buyer_user_id,buyer_username,note,recipient_address,item_list,package_list,payment_method,price_info` by default and supports `--detail-fields` to override.

### order/get_package_detail (logistics enrichment)
- Method: GET (shop signature formula).
- Required: `package_number_list` (comma-separated, max 50).
- Key fields: `package_number`, `order_sn`, `fulfillment_status`, `update_time`, `logistics_channel_id`, `shipping_carrier`, `allow_self_design_awb`, `ship_by_date`, `pickup_done_time`, `tracking_number`; `pending_terms`, `parcel_chargeable_weight_gram`, `group_shipment_id`, TW-only virtual contact; nested `item_list`; `recipient_address` (masked, BR geolocation for channel 90026).
- Use: enrich package cards and highlight issues (e.g., `LOGISTICS_DELIVERY_FAILED`).

## Internal Orders API (MVP)
### GET /api/orders
- Purpose: return paginated orders stored locally for admin dashboards/integrations.
- Query: `status`, `from`, `to`, `page`, `per_page` (default 20, max 100). When dates missing, backend uses a safe last-14-days window.
- Response 200: `data[]` with `order_sn`, `order_status`, `total_amount`, `currency`, `cod`, `payment_method`, `shipping_carrier`, `create_time`, `update_time`, `ship_by_date`, `buyer_username`, `region`, `item_count`, `package_count`; `meta` pagination; `filters` echo.

### GET /api/orders/{order_sn}
- Purpose: retrieve full order snapshot (header + items + packages + recipient + buyer).
- Query: optional `include=payload` to embed raw payload for debugging.
- Errors: 404 when not found; 400 when malformed `order_sn`.

### Error envelope
Errors follow `{ "message": string, "code": string|null }` with appropriate HTTP status (400/404/500).

## Finance & Settlement APIs
### `/api/v2/payment/get_escrow_list`
- Purpose: list payout entries for a release window.
- Method: GET (shop signature formula).
- Required: `release_time_from`, `release_time_to` (Unix).
- Optional: `page_size` (1–100, default 40), `page_no` (>=1).
- Response: `escrow_list[]` with `order_sn`, `payout_amount`, `escrow_release_time`; `more` for pagination.

### `/api/v2/payment/get_escrow_detail`
- Purpose: full escrow/fee breakdown for a single `order_sn`.
- Method: GET (shop signature formula).
- Required: `order_sn`.
- Key: `order_income` (escrow, fees, taxes, adjustments), `items` (per-item pricing breakdown), `buyer_payment_info`, `return_order_sn_list`.

## Shopee API Catalog (reference)
Status: Covered = implemented; Planned = next target; Pending Info = awaiting doc; Not Needed = out of scope.

- /api/v2/order/get_order_list — Covered — CLI + diagnostics sync; upserts headers.
- /api/v2/order/get_order_detail — Covered — Enriches items/packages.
- /api/v2/order/get_shipment_list — Planned — Surface ready-to-ship packages.
- /api/v2/order/get_package_detail — Pending Info — Map more fields once latest payload available.
- /api/v2/payment/get_escrow_detail — Planned — Revenue/fee reporting.
- /api/v2/payment/get_escrow_list — Planned — Daily settlement reporting.
- Returns/refund endpoints — Pending Info — Need official names/schemas.
- Campaign/flash-sale endpoints — Pending Info — Annotate orders with promotion context.

## Product Inventory APIs
### Item list (`/api/v2/product/get_item_list`)
- Method: GET (shop signature formula).
- Required: `offset`, `page_size`, repeated `item_status` (NORMAL, BANNED, UNLIST, REVIEWING, SELLER_DELETE, SHOPEE_DELETE).
- Optional: `update_time_from`, `update_time_to` (Unix; `from <= to`).
- Response: `response.item[]` with `item_id`, `item_status`, `update_time`, `tag.kit`; `response.total_count`, `response.has_next_page`, `response.next_offset`.
- Errors: `error_param_item_status`, `error_param` for invalid offset.

### Item base info (`/api/v2/product/get_item_base_info`)
- Method: GET (shop signature formula).
- Required: `item_id_list` (<= 50).
- Optional: `need_tax_info`, `need_complaint_policy`.
- Highlights: `item_id`, `category_id`, `item_name`, `description(_type)`, `item_sku`, `create_time`, `update_time`, `attribute_list`, `image`, `price_info` (single-model only), logistics (`logistic_info`, `pre_order`), `has_model`, `is_fulfillment_by_shopee`, inventory (`stock_info_v2`), optional `tax_info`/`complaint_policy`/`compatibility_info`/`certification_info`.

### Item extra info (`/api/v2/product/get_item_extra_info`)
- Method: GET (shop signature formula).
- Required: `item_id_list` (<= 50).
- Highlights: engagement metrics (`sale`, `views`, `likes`, `comment_count`), `rating_star`.
- Errors: `product.error_param` for invalid or empty list.
- TODO: decide refresh cadence for these KPIs and whether to persist raw counts or daily deltas for reporting.
- Persistence: `php artisan shopee:inventory-sync` populates `shopee_items` (base/extra) and `shopee_item_models` (pricing/stock) and stores raw payloads for diagnostics.

### Item model list (`/api/v2/product/get_model_list`)
- Method: GET (shop signature formula).
- Required: `item_id` (single item).
- Highlights: `tier_variation`, `model[]` (id, sku, status, `promotion_id`), per-model `price_info`, inventory (`stock_info_v2`), logistics (`weight`, `dimension`), `is_fulfillment_by_shopee`, optional `standardise_tier_variation`.
- Errors: `product.error_param` when `item_id` missing; `error_item_not_found` when absent/not owned.
- TODO: validate `stock_info_v2.summary_info.total_available_stock` vs summed stocks; log discrepancies.

## Internal Settlement API
### GET /api/escrow/payouts
- Purpose: return Shopee payout entries for a release window plus daily aggregates.
- Query: `from`, `to` (ISO date or Unix; default last 7 days, max 31), `page_size` (1–100, default 40).
- Response 200: `data[]` (`order_sn`, `payout_amount`, `escrow_release_time`), `summary[]` (date, order_count, total_payout), `meta` (shop_id, from, to, entry_count).
- Notes: backend auto-paginates `/api/v2/payment/get_escrow_list` until `more = false`.

## Ads (balance and performance)
- `ads/get_total_balance`: GET (shop signature). CLI `shopee:ads-balance` stores snapshots in `shopee_ads_balances`.
- `ads/get_product_level_campaign_id_list`: used by `ShopeeAdsService::syncCampaigns()`; data in `shopee_ads_campaigns`.
- `ads/get_product_level_campaign_setting_info`: used by `ShopeeAdsService::syncCampaignSettings()` (chunks of 100 ids; default info types 1–4); updates campaign fields.
- `ads/get_all_cpc_ads_daily_performance`: `ShopeeAdsService::syncDailyPerformance()` validates <=31 days; stores in `shopee_ads_daily_performance`.
- `ads/get_all_cpc_ads_hourly_performance`: shop-level hourly performance; stored in `shopee_ads_hourly_performances`.
- `ads/get_product_campaign_hourly_performance`: campaign-level hourly performance; stored in `shopee_ads_campaign_hourly_performances`.
