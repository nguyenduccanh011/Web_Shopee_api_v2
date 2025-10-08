# Admin UI Notes

Last updated: 2025-10-08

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

## Production IP whitelist
- Shopee Production requires whitelisting the server's public IP; errors like `source_ip_undeclared` indicate the IP is not declared.

