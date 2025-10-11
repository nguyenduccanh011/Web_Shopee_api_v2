# Admin UI Notes

Last updated: 2025-10-10

## Environment selection
- Use the ENV selector in the top bar to switch between `SANDBOX` and `PRODUCTION`.
- The selection persists in session and applies to all admin pages.
- API endpoints also accept `?env=sandbox|production` for explicit calls.

## Shop selectors
- Shop dropdowns list only shops authorized under the current ENV.
- Switching the active shop updates the hidden `shop_id` fields in filters and actions.

## Orders dashboard
- Filters: status, date range, per-page.
- Action: "Sync orders to DB" triggers the internal CLI (`shopee:fetch-orders`) using current filters and the active shop.
- Order detail page loads live escrow via `/api/orders/{order_sn}/escrow?shop_id=...&env=...` and surfaces Shopee errors.

## Items dashboard
- Filters: query, status, date range, per-page.
- Action: "Sync inventory" triggers `shopee:inventory-sync` using current filters and the active shop.
- Option: Include extra metrics (views/likes/sales) toggle.

## Product detail (Items > Show)
- Overview: base info (name, SKU, category), status/badges (NORMAL/UNLIST/BANNED/KIT), created/updated times.
- Models tab: table with `model_id`, `model_sku`, `status`, price fields (original/selling/discounted), stock (available/reserved), `promotion_id`; sortable/filterable client-side for now; CSV copy/export optional.
- Media tab: gallery with zoom/lightbox.
- Promotions tab: summarize `promotion_id` per model; optionally link to Flash Sale live listing.
- Payload (Debug) tab: collapsible raw JSON; only shown when toggled by the user and/or restricted to admin roles.
- Actions: "Sync item info", "Sync models", "Sync extra metrics"; all respect current `shop_id` + `env` from the layout.

## Production IP whitelist
- Shopee Production requires whitelisting the server's public IP; errors like `source_ip_undeclared` indicate the IP is not declared.
