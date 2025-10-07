# Flash Sale Integration

Last updated: 2025-10-07

## Overview
- Live, read-only integration with Shopee Shop Flash Sale APIs to surface current and recent flash sales and their participating items/models in the Admin dashboard.
- Persistence is not implemented yet (MVP visibility only).

## Endpoints Used

### GET /api/v2/shop_flash_sale/get_shop_flash_sale_list
- Purpose: list shop flash sales by state and optional time window.
- Auth: shop signature (partner_id, timestamp, sign, access_token, shop_id).
- Required query params:
  - `type` (0 all, 1 upcoming, 2 ongoing, 3 expired)
  - `offset` [0..1000]
  - `limit` [1..100]
- Optional:
  - `start_time` + `end_time` (Unix, must be used together, start_time < end_time)
- Response highlights: `total_count`, `flash_sale_list[]` with
  `flash_sale_id`, `timeslot_id`, `status` (0 deleted, 1 enabled, 2 disabled, 3 system_rejected),
  `type` (1 upcoming, 2 ongoing, 3 expired), `start_time`, `end_time`, `enabled_item_count`, `item_count`, `remindme_count`, `click_count`.

### GET /api/v2/shop_flash_sale/get_shop_flash_sale_items
- Purpose: list items/models under a given `flash_sale_id` with prices and stocks.
- Auth: shop signature.
- Required query params: `flash_sale_id`, `offset` [0..1000], `limit` [1..100]
- Response highlights:
  - `item_info[]`: `item_id`, `item_name`, `image`, `status` (item-level status)
  - `models[]`: `item_id`, `model_id`, `model_name`, `status` (0 disable, 1 enable, 2 delete, 4 system_rejected, 5 manual_rejected),
    `original_price`, `input_promotion_price`, `promotion_price_with_tax`, `purchase_limit`, `campaign_stock`, `stock`, `reject_reason`, `unqualified_conditions{unqualified_code, unqualified_msg}`

## Implementation
- Client: `App/Services/Shopee/ShopeeClient.php`
  - `getShopFlashSaleList(accessToken, shopId, type, startTime?, endTime?, offset, limit)`
  - `getShopFlashSaleItems(accessToken, shopId, flashSaleId, offset, limit)`
- Service: `App/Services/Shopee/ShopeeFlashSaleService.php`
  - Handles token refresh and normalizes responses for the Admin UI.
- Admin UI: `backend/resources/views/admin/flash/index.blade.php`
  - Section: “Shop Flash Sales (live API)” with filters (shop, type, date) and item viewer per sale.

## Next Steps (proposed)
- Optional persistence for auditing and historical analysis.
- Add internal API wrappers if other frontends need this data.
- Extend UI with pagination for long lists and CSV exports.

