# Shopee API Integration Notes

_Last updated: 2025-10-06_

## Authorization Flow Overview
1. Generate the authorization link and share it with the seller.
> **NOTE:** Shopee access tokens expire in 4 hours. The app automatically refreshes them on demand using the stored refresh token, so you only need to re-authorize when Shopee revokes the grant or both tokens expire.
2. Seller signs in and grants permission to the application.
3. Shopee redirects back to the configured `redirect_url` with a single-use `code` plus `shop_id` or `main_account_id`.
4. The application exchanges the `code` for `access_token` and `refresh_token`, then refreshes them periodically.

## Identifier and Token Lifecycles
- `partner_id` / `partner_key`: static credentials issued when the app is registered; `partner_key` signs every request.
- `sign`: HMAC-SHA256 signature computed per endpoint specification (see signature rules below).
- `code`: one-time authorization code, valid for 10 minutes.
- `access_token`: required for protected API calls, valid for 4 hours.
- `refresh_token`: used to obtain the next token pair, valid for 30 days.
- `authorization`: seller consent, valid for 365 days.

## Signature rules (Authorization doc 2025-09-16)
Construct the base string by concatenating values without separators, then hash with HMAC-SHA256 using `partner_key`.

- Public APIs: `partner_id + api_path + timestamp`
- Shop APIs: `partner_id + api_path + timestamp + access_token + shop_id`
- Merchant APIs: `partner_id + api_path + timestamp + access_token + merchant_id`

Shopee requires the signed parameters (`partner_id`, `timestamp`, `sign`) to be sent as query values on every request. For token exchange/refresh, `partner_id` must also be included in the JSON body.

## Core Endpoints and Parameters
### Partner authorization (`/api/v2/shop/auth_partner`)
- Production URL: `https://partner.shopeemobile.com/api/v2/shop/auth_partner`
- Sandbox URL: `https://openplatform.sandbox.test-stable.shopee.sg/api/v2/shop/auth_partner`
- Required query: `partner_id`, `timestamp` (Unix, 5-minute validity), `sign`, `redirect`.
- Signature follows the public API formula.
- Cancellation endpoint: replace path with `/api/v2/shop/cancel_auth_partner` to revoke authorization.

### First token exchange (`/api/v2/auth/token/get`)
- Method: `POST` JSON.
- Query (common): `partner_id`, `timestamp`, `sign` (public signature formula).
- Body: `partner_id`, `code`, and either `shop_id` or `main_account_id` depending on the authorization scope.
- Response: `access_token`, `refresh_token`, `expire_in`, optional `shop_id_list` / `merchant_id_list` when authorizing via main account.

### Token refresh (`/api/v2/auth/access_token/get`)
- Method: `POST` JSON.
- Query: `partner_id`, `timestamp`, `sign` (public signature formula).
- Body: `partner_id`, `refresh_token`, plus either `shop_id` or `merchant_id`.
- Response: new `access_token`, `refresh_token`, `expire_in`, alongside identifiers for the refreshed entity.

### Shop profile (`/api/v2/shop/get_shop_info`)
- Method: `GET` (shop signature formula with `access_token` + `shop_id`).
- Response: `shop_name`, `region`, `status`, `is_cb`, `sip_affi_shops`, `auth_time`, `expire_time`, etc. TODO: capture extended metadata once available.

## Order Retrieval APIs (phase 1 focus)
### Order list (`/api/v2/order/get_order_list`)
- Method: `GET` (shop signature formula).
- Required params: `time_range_field` (`create_time` or `update_time`), `time_from`, `time_to` (15-day window max), `page_size` (1-100).
- Optional params:
  - `cursor`: pagination token from previous page.
  - `order_status`: one of `UNPAID`, `READY_TO_SHIP`, `PROCESSED`, `SHIPPED`, `COMPLETED`, `IN_CANCEL`, `CANCELLED`, `INVOICE_PENDING`.
  - `response_optional_fields`: currently documented option is `order_status` (subject to expansion in future docs).
  - `request_order_status_pending`: `true` to include pending statuses during Shopee's migration.
  - `logistics_channel_id`: numeric filter (BR only per docs).
- Response structure:
  - Root contains `error`, `message`, `request_id`.
  - `response.more`: boolean for pagination.
  - `response.next_cursor`: cursor string (empty string when no more data).
  - `response.order_list`: array with order stubs containing at minimum `order_sn`, optionally `order_status`, `booking_sn` (for advance fulfilment orders).
- Error examples: `order.order_list_invalid_time` when date range > 15 days or inverted.

#### Order status values
- `UNPAID`: Order is created, buyer has not paid yet.
- `READY_TO_SHIP`: Seller can arrange shipment.
- `PROCESSED`: Seller has arranged shipment online and obtained a tracking number from 3PL.
- `RETRY_SHIP`: 3PL pickup failed; seller needs to arrange shipment again.
- `SHIPPED`: Parcel is in 3PL custody (dropped off or picked up).
- `TO_CONFIRM_RECEIVE`: Order has been delivered to the buyer and awaiting confirmation.
- `IN_CANCEL`: Cancellation request is being processed.
- `CANCELLED`: Order has been cancelled.
- `TO_RETURN`: Buyer requested a return and it is being processed.
- `COMPLETED`: Order has been completed.

### Order detail (`/api/v2/order/get_order_detail`)
- Method: `GET` (shop signature formula).
- Required params: `order_sn_list` (comma separated up to 50 order numbers).
- Optional params:
  - `request_order_status_pending`: `true` to include pending terms and statuses.
  - `response_optional_fields`: large set (e.g., `total_amount`, `buyer_username`, `buyer_user_id`, `note`, `recipient_address`, `item_list`, `package_list`, `payment_info`, `price_info`, etc.); requesting an object includes all nested fields.
- Response structure:
  - Root `error`, `message`, `request_id`.
  - `response.order_list`: array of detailed order payloads.
  - Key fields include `order_sn`, `region`, `currency`, `cod`, `order_status`, `shipping_carrier`, `payment_method`, `create_time`, `update_time`, `ship_by_date`, `total_amount`, and rich nested data (`recipient_address`, `item_list`, `package_list`, `payment_info`, `pending_terms`, `sorting_group`, `advance_package`, etc.).
  - TODO: map fields that are region-conditional (e.g., BR geolocation, PH prescription info) when needed by MVP.

#### Stored field mapping (MVP)
The Laravel importer stores the following detail fields by default:
- Header: `order_sn`, `order_status`, `region`, `currency`, `cod`, `payment_method`, `shipping_carrier`, `total_amount`, `buyer_username`, `buyer_user_id`, `note`, `create_time`, `update_time`, `ship_by_date`.
- Recipient: `recipient_address.name`, `phone`, `country/region`, `state`, `city`, `district`, `town`, `zipcode`, `full_address`.
- Items: each entry from `item_list` with keys `item_id`, `item_name`, `item_sku`, `model_id`, `model_name`, `model_sku`, `model_quantity_purchased`, `model_original_price`, `model_discounted_price`, `model_total_price`, `promotion_type`.
- Packages: each entry from `package_list` with `package_number`, `tracking_number`, `shipping_carrier`, `logistics_channel_id`, `status`.
- The raw payload is stored as JSON for both orders and child records to simplify troubleshooting.

`php artisan shopee:fetch-orders` requests optional fields `buyer_user_id,buyer_username,note,recipient_address,item_list,package_list,payment_method,price_info` by default and exposes `--detail-fields` to override the list when Shopee releases new structures.

## Sample requests and responses (draft)
_NOTE: Replace with official payloads when available._

### `/api/v2/auth/token/get`
- Request (query + body):
```
POST /api/v2/auth/token/get?partner_id=300123&timestamp=1707000000&sign=<signature>
{
  "code": "8b9012cf1",
  "partner_id": 300123,
  "shop_id": 55667788
}
```
- Sample response:
```json
{
  "access_token": "access-token-example",
  "refresh_token": "refresh-token-example",
  "expire_in": 14400,
  "request_id": "abc123",
  "error": "",
  "message": ""
}
```

### `/api/v2/auth/access_token/get`
- Request:
```
POST /api/v2/auth/access_token/get?partner_id=300123&timestamp=1707003600&sign=<signature>
{
  "refresh_token": "refresh-token-example",
  "partner_id": 300123,
  "shop_id": 55667788
}
```
- Response mirrors the token exchange payload with new token pair.

### `/api/v2/order/get_order_list`
- Request:
```
GET /api/v2/order/get_order_list?partner_id=300123&timestamp=1707081600&sign=<signature>&access_token=access-token-example&shop_id=55667788&time_range_field=update_time&time_from=1706390400&time_to=1707081600&page_size=50&order_status=READY_TO_SHIP&request_order_status_pending=true
```
- Response sample:
```json
{
  "error": "",
  "message": "",
  "response": {
    "more": true,
    "next_cursor": "20",
    "order_list": [
      { "order_sn": "201218V2Y6E59M", "order_status": "READY_TO_SHIP" },
      { "order_sn": "201218V2W2SG1E" }
    ]
  },
  "request_id": "b937c04e554847789cbf3fe33a0ad5f1"
}
```

### `/api/v2/order/get_order_detail`
- Request:
```
GET /api/v2/order/get_order_detail?partner_id=300123&timestamp=1707085200&sign=<signature>&access_token=access-token-example&shop_id=55667788&order_sn_list=201214JAJXU6G7,201214JASXYXY6&request_order_status_pending=true&response_optional_fields=total_amount,recipient_address,item_list,package_list
```
- Response sample:
```json
{
  "error": "",
  "message": "",
  "request_id": "023c50ace933ba38473a5fb2a7dc8821",
  "response": {
    "order_list": [
      {
        "order_sn": "2404098R48U37H",
        "order_status": "COMPLETED",
        "region": "VN",
        "total_amount": 32119,
        "payment_method": "Cash on Delivery",
        "pending_terms": ["SYSTEM_PENDING", "KYC_PENDING"],
        "recipient_address": {
          "name": "P******n",
          "phone": "******64",
          "full_address": "?p******",
          "region": "VN"
        },
        "item_list": [
          {
            "item_id": 23620853561,
            "item_name": "Demo Product",
            "model_quantity_purchased": 1,
            "promotion_type": "flash_sale"
          }
        ],
        "package_list": [
          {
            "package_number": "OFG166300791210964",
            "shipping_carrier": "5-Day Delivery (SPX)",
            "logistics_channel_id": 18080,
            "allow_self_design_awb": true,
            "sorting_group": "North"
          }
        ]
      }
    ]
  }
}
```

## Finance & Settlement APIs

### `/api/v2/payment/get_escrow_detail`
### `/api/v2/payment/get_escrow_list`
- Purpose: retrieve escrow settlement rows within a release window so finance can track payouts by day/shop.
- Method: `GET` with shop signature formula (`partner_id`, `timestamp`, `sign`, `access_token`, `shop_id`).
- Required params: `release_time_from`, `release_time_to` (Unix timestamps), plus common auth params.
- Optional params: `page_size` (1-100, default 40), `page_no` (>=1).
- Response highlights: `escrow_list` entries with `order_sn`, `payout_amount`, `escrow_release_time`; `more` flag for pagination.
- Notes:
  - Align release window with Shopee settlement timezone (UTC) to avoid missing rows.
  - Use alongside `/api/v2/payment/get_escrow_detail` to drill into per-order totals.

- Purpose: fetch the full escrow and fee breakdown for a single `order_sn` so finance can reconcile payouts.
- Method: `GET` with shop signature formula (`partner_id`, `timestamp`, `sign`, `access_token`, `shop_id`).
- Required params: `order_sn`.
- Response highlights:
  - `order_income`: escrow totals, shipping charges, vouchers, platform fees, taxes, and adjustments (includes `escrow_amount`, `escrow_amount_after_adjustment`, `service_fee`, `commission_fee`, `shopee_shipping_rebate`, etc.).
  - `items`: per-item pricing breakdown (original/selling/discounted prices, seller vs Shopee discounts, coin offsets, bundle indicators, activity metadata).
  - `buyer_payment_info`: checkout snapshot (payment method, buyer-paid taxes/fees, vouchers, coins, packaging fees).
  - `return_order_sn_list`: related return cases for cross-checking refunds.
- Notes:
  - Field list is extensive and region-dependent; capture the subset needed for revenue reporting first, then extend per stakeholder request.
  - TODO: decide persistence model (aggregate vs per-field) and expose key metrics on dashboard/export.

## Open Items
- TODO: replace draft payloads with official samples or real responses.
- TODO: verify support and usage patterns for `request_order_status_pending` and `response_optional_fields` combinations across regions.
- TODO: capture refresh-token error cases (`error`/`message`) to improve resilience.
- TODO: collect the next set of operational endpoints (orders, products, logistics).

## Shopee API Catalog (reference)

This catalog only tracks the endpoints that matter for Web Shopee API v2. Use the table below to see current coverage and the backlog at a glance.

Status legend: Covered = in use and documented, Planned = next target with docs ready, Pending Info = waiting for official doc or clarification, Not Needed = intentionally out of scope.

| API | Category | Status | Notes |
| --- | --- | --- | --- |
| /api/v2/order/get_order_list | Orders & Fulfillment | Covered | Powers the CLI + diagnostics sync; upserts headers into local tables. |
| /api/v2/order/get_order_detail | Orders & Fulfillment | Covered | Enriches items/packages data for dashboards. |
| /api/v2/order/get_shipment_list | Logistics & Tracking | Planned | Doc received (2021-06-02); integrate to surface ready-to-ship packages. |
| /api/v2/order/get_package_detail | Logistics & Tracking | Pending Info | Need latest payload reference before mapping additional package fields. |
| /api/v2/payment/get_escrow_detail | Finance & Settlement | Planned | Doc received; fetch escrow breakdown per order for revenue/fee reporting. |
| /api/v2/payment/get_escrow_list | Finance & Settlement | Planned | Doc received; list payout amount per release window to support daily settlement reporting. |
| TBD - returns/refund endpoint | Returns & After-sales | Pending Info | Need official API name + schema to list refund/return cases. |
| TBD - campaign/flash-sale endpoint | Promotions | Pending Info | Need endpoint list to annotate orders with promotion metadata. |

For the exhaustive Shopee partner catalog, refer to the official documentation; we only mirror the subset relevant to this project.

### Orders & Fulfillment
**Implemented / Documented**
- order/get_order_list: batched list retrieval (15-day window) used by shopee:fetch-orders.
- order/get_order_detail: detail enrichment (items, packages, buyer/recipient) stored in local tables.

**Planned / Needs Info**
- order/get_shipment_list: newly provided doc; TODO integrate cursor-based package pulls for READY_TO_SHIP / RETRY_SHIP orders.

### Logistics & Tracking
**Planned / Needs Info**
- order/get_package_detail: CLI `shopee:fetch-orders` now hits this endpoint after order detail sync to enrich package logistics data (50 package numbers per call). TODO confirm latest response fields (charges, tracking events) before exposing to dashboard.
- logistics/get_tracking_info: TODO request latest specification; needed for live tracking history beyond package snapshots.

### Finance & Settlement
**Pending Info**
- Plan settlement reporting slice using `/api/v2/payment/get_escrow_detail` (per-order) and `/api/v2/payment/get_escrow_list` (daily payout).

### Returns & After-sales
**Pending Info**
- TODO: request returns/refund APIs (e.g., returns/get_return_list, returns/get_return_detail) to surface post-sales issues.

### Promotions & Campaigns
**Pending Info**
- TODO: request campaign/flash sale APIs (e.g., discount/get_discount_detail, campaign/get_campaign_list) so orders can be annotated with promotion context.

### Notes
- Update this section whenever a new Shopee document arrives or an endpoint moves from backlog to implementation.
- When an endpoint is scoped out, move it to Not Needed with a short justification so the history is traceable.

## Internal Orders API (MVP)

### GET /api/orders
- Purpose: return paginated orders stored locally for use by admin dashboards or integrations.
- Query params:
  - `status` (optional): one of Shopee order statuses; filters by exact match.
  - `from`, `to` (optional): ISO `YYYY-MM-DD` or Unix timestamp; defaults to the last 14-day window ending today, capped at 15 days per Shopee restrictions.
  - `page`, `per_page` (optional): pagination controls; `per_page` defaults to 20 and caps at 100.
- Response 200 body:
  - `data`: array of order summaries with `order_sn`, `order_status`, `total_amount`, `currency`, `cod`, `payment_method`, `shipping_carrier`, `create_time`, `update_time`, `ship_by_date`, `buyer_username`, `region`, `item_count`, `package_count`.
  - `meta`: pagination metadata (`current_page`, `per_page`, `total`, `last_page`).
  - `filters`: echo of effective filters (status, from, to).
- Notes:
  - Results sorted by `update_time` desc by default.
  - When `from`/`to` are missing, backend applies the safe 14-day window to avoid scanning the entire table.

### GET /api/orders/{order_sn}
- Purpose: retrieve full order snapshot with nested items and packages.
- Path param: `order_sn` (string).
- Response 200 body:
  - `order`: order header fields (see "Fields captured in local schema").
  - `items`: array of item entries including pricing and promotion info.
  - `packages`: array with logistics/package data.
  - `recipient`: expanded recipient address.
  - `buyer`: buyer id/username and seller notes.
  - `raw_payload`: optional full Shopee payload when debugging (pass `include=payload`).
- Error 404: `{ "message": "Order not found." }`.
- Error 400: returned when `order_sn` is empty or malformed.

### Error envelope
Errors follow `{ "message": string, "code": string|null }` with appropriate HTTP status (400/404/500).
\n### GET /api/orders
- Purpose: return paginated orders stored locally for use by admin dashboards or integrations.
- Query params:
  - status (optional): one of Shopee order statuses; filters exact match.
  - rom, 	o (optional): ISO YYYY-MM-DD or Unix timestamp; default is the last 14 days window.
  - page, per_page (optional): pagination controls; per_page max 100, default 20.
- Response 200 body:
  - data: array of order summaries containing order_sn, order_status, 	otal_amount, currency, cod, payment_method, shipping_carrier, create_time, update_time, ship_by_date, uyer_username, 
egion, item_count, package_count.
  - meta: pagination metadata (current_page, per_page, 	otal, last_page).
  - ilters: echo of effective filters (status, from, to).
- Notes:
  - Results sorted by update_time desc by default.
  - When rom/	o missing, backend applies 14-day range ending today to avoid full-table scans.

### GET /api/orders/{order_sn}
- Purpose: retrieve full order snapshot with nested items and packages.
- Path param: order_sn (string).
- Response 200 body:
  - order: order header fields (see "Fields captured in local schema").
  - items: array of item entries including pricing and promotion info.
  - packages: array with logistics/package data.
  - 
ecipient: expanded recipient address.
  - uyer: buyer id/username and seller notes.
  - 
aw_payload: optional full Shopee payload when debugging (controlled via query include=payload).
- Error 404: { "message": "Order not found." }.
- Error 400: returned when order_sn malformed.

### Error envelope
Errors follow { "message": string, "code": string|null } with appropriate HTTP status (400/404/500).


\n### order/get_package_detail (logistics enrichment)\n- Method: GET (shop signature formula).\n- Required params: package_number_list (comma-separated, max 50). Optional 
equest_order_status_pending not applicable here.\n- Key response fields:\n  - package_number, order_sn, ulfillment_status, update_time, logistics_channel_id, shipping_carrier, llow_self_design_awb, ship_by_date, pickup_done_time, 	racking_number.
  - pending_terms, parcel_chargeable_weight_gram, group_shipment_id, and TW-only virtual contact fields.
  - Nested item_list (order_item_id, product_location_id, model_quantity) for the package.
  - 
ecipient_address (masked per region) and optional geolocation for BR channel 90026.
- Use cases: enrich dashboard with live logistics status, populate package cards, and highlight issues (e.g. LOGISTICS_DELIVERY_FAILED).\n\n
## Product Inventory APIs
### Item list (`/api/v2/product/get_item_list`)
- Method: `GET` (shop signature formula with `access_token` + `shop_id`).
- Required query params:
  - `offset`: zero-based starting index for the current page; reuse `next_offset` when `has_next_page` is true.
  - `page_size`: number of records per page (1-100).
  - `item_status`: repeated query parameter; accepted values `NORMAL`, `BANNED`, `UNLIST`, `REVIEWING`, `SELLER_DELETE`, `SHOPEE_DELETE`.
- Optional query params:
  - `update_time_from` / `update_time_to`: Unix timestamps to constrain updates (Shopee requires `from <= to`).
- Response structure:
  - `response.item`: list entries contain `item_id`, `item_status`, `update_time`, and `tag.kit` (boolean flag added 2024-10-18).
  - `response.total_count`: total items across all pages.
  - `response.has_next_page`: indicates if another request is needed.
  - `response.next_offset`: offset value for the next request when pagination continues.
- Error notes: Shopee returns `error_param_item_status` for unsupported statuses and `error_param` when the offset exceeds the list limit; retry with `next_offset` on the previous page.
- TODO: capture full sample payloads once inventory sync is implemented and document additional `tag` fields if Shopee extends the response.

### Item base info (`/api/v2/product/get_item_base_info`)
- Method: `GET` (shop signature formula with `access_token` + `shop_id`).
- Required query params:
  - `item_id_list`: up to 50 item IDs per request; Shopee rejects empty lists.
- Optional query params:
  - `need_tax_info`: include tax block for BR/PL/TW markets when true.
  - `need_complaint_policy`: include complaint policy fields for PL sellers when true.
- Response highlights:
  - Core fields: `item_id`, `category_id`, `item_name`, `description_type`, `description`/`extended_description`, `item_sku`, `create_time`, `update_time`.
  - `attribute_list`: captures category attributes with value metadata (`value_id`, `original_value_name`, `value_unit`).
  - `price_info`: only returned for single-model listings; modelled items require `/api/v2/product/get_model_list` for price/weight.
  - `image.image_url_list` and `image.image_id_list`: primary gallery; promotion imagery exposed via `promotion_image`.
  - Logistics & fulfillment: `logistic_info`, `pre_order` (`is_pre_order`, `days_to_ship`), `has_model`, `is_fulfillment_by_shopee`.
  - Inventory: `stock_info_v2.summary_info` and per-location `seller_stock` / `shopee_stock`; includes advance fulfillment buckets for PH/VN/ID/MY.
  - Optional blocks gated by flags/region: `tax_info`, `complaint_policy`, `compatibility_info`, `certification_info`.
- Notes:
  - Shopee returns `error_query_over_itemid_size` when exceeding 50 IDs.
  - Use this payload as the authoritative source for product metadata persisted locally; plan derived tables for attributes, logistics channels, and stock locations.

### Item extra info (`/api/v2/product/get_item_extra_info`)
- Method: `GET` (shop signature formula with `access_token` + `shop_id`).
- Required query params:
  - `item_id_list`: up to 50 IDs, same batching rules as base info.
- Response highlights:
  - Returns engagement metrics (`sale`, `views`, `likes`, `comment_count`) and `rating_star`.
  - Intended for dashboard analytics; does not expose pricing or stock fields.
- Error notes: `product.error_param` indicates invalid or empty `item_id_list`.
- TODO: decide refresh cadence for these KPIs and whether to persist raw counts or daily deltas for reporting.\n- Persistence: php artisan shopee:inventory-sync iterates over these endpoints, populating shopee_items (base/extra payloads) and shopee_item_models (variation pricing + stock) while storing raw payload snapshots for diagnostics.\n\n### Item model list (`/api/v2/product/get_model_list`)
- Method: `GET` (shop signature formula with `access_token` + `shop_id`).
- Required query params:
  - `item_id`: Shopee item ID (single item per request).
- Response highlights:
  - `tier_variation`: describes variation tiers with option names and optional imagery; combine with `tier_index` on each model to map option selections.
  - `model`: per-variation entries including `model_id`, `model_sku`, `model_status`, and `promotion_id`.
  - Pricing: `price_info` array mirrors base info but per model; supports decimal pricing in SG/MY/BR/MX/PL/ES/AR, exposes SIP price fields and localized price/promotion values (updated 2025-09-05).
  - Inventory: `stock_info_v2` with summary and per-location `seller_stock` / `shopee_stock`, plus advance fulfillment buckets for PH/VN/ID/MY; enforce reserved vs available constraints when persisting.
  - Logistics metadata: per-model `weight`, `dimension` (package_length/width/height), and `is_fulfillment_by_shopee` flag.
  - `standardise_tier_variation`: optional mapping to Shopee-standard variation dictionary (IDs, names, imagery).
- Notes:
  - Shopee returns `product.error_param` when `item_id` missing; `error_item_not_found` when the item is absent or not owned by the shop.
  - Use this payload with base info to maintain model-level pricing/stock tables and reconcile aggregated stock totals.
- TODO: during sync, verify `stock_info_v2.summary_info.total_available_stock` matches summed seller + shopee stock; log discrepancies for diagnostics.
## Internal Settlement API

### GET /api/escrow/payouts
- Purpose: return Shopee payout entries for a release window plus daily aggregates.
- Query params:
  - `from`, `to` (optional): ISO `YYYY-MM-DD` or Unix timestamp; defaults to last 7 days (max 31-day window).
  - `page_size` (optional): number of rows to request per Shopee call (1-100, default 40).
- Response 200 body:
  - `data`: array of entries with `order_sn`, `payout_amount`, `escrow_release_time` (ISO-8601).
  - `summary`: daily buckets (`date`, `order_count`, `total_payout`).
  - `meta`: includes `shop_id`, `from`, `to`, `entry_count`.
- Notes:
  - Backend auto-paginates through `/api/v2/payment/get_escrow_list` until Shopee returns `more = false`.
  - Totals use Shopee’s payout amount as provided (currency derived from shop settings).

### ads/get_total_balance (ads credit snapshot)
- Method: GET (shop signature formula with `access_token` + `shop_id`).
- Usage: CLI `shopee:ads-balance` hits this endpoint, stores responses in `shopee_ads_balances`, and the admin dashboard `/admin/ads` surfaces the latest history.
- Response: `data_timestamp` (Unix seconds for the snapshot) and `total_balance` (sum of paid + free credits).
- TODO: capture sample payloads (including `warning`) once production access is available.
- `/api/v2/ads/get_product_level_campaign_id_list` wired via `ShopeeAdsService::syncCampaigns()`; results stored in `shopee_ads_campaigns` and exposed on `/admin/ads`.
- `/api/v2/ads/get_product_level_campaign_setting_info` wired to `ShopeeAdsService::syncCampaignSettings()` (chunks of 100 IDs, default info types 1-4). Populates columns on `shopee_ads_campaigns` (name, status, budget, placement, etc.) and surfaces them on `/admin/ads`.
- `/api/v2/ads/get_all_cpc_ads_daily_performance` mapped to `ShopeeAdsService::syncDailyPerformance()` (validating <=31-day range). Persists rows in `shopee_ads_daily_performance` and powers the daily metrics table on `/admin/ads`.







