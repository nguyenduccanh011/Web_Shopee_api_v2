# To-Do List

## Pending Confirmation
- TODO: Review Shopee Ads performance/traffic APIs (e.g. get_all_cpc_ads_daily_performance, get_product_campaign_daily_performance) to capture shop visit metrics and plan dashboard integration.
- TODO: Extend ads dashboard with campaign performance metrics once Shopee daily/hourly endpoints are integrated.
- TODO: Integrate returns/refund APIs to display post-sales issues on dashboard.
- TODO: Explore campaign/flash sale APIs to annotate orders with promotion context.

## Scheduled / In Progress
- Surface product risk indicators using `get_item_violation_info` and promotions via `get_item_promotion`.
- Prepare customer feedback module with `get_comment` / `reply_comment` pipeline.
- Integrate logistics tracking API (package detail/tracking info) for richer shipment status in dashboard.
- Build escrow detail slice (UI + live API) to surface revenue/fee breakdown per order.

## Completed
- Implemented product inventory sync slice: `php artisan shopee:inventory-sync` pulls list/base/extra/model data and persists it to `shopee_items` / `shopee_item_models`.
- Defined internal order API (list + detail endpoints) using stored DB data; support status/date filters and documented payload schema.
- Delivered multi-shop onboarding: admin shops page can launch the Shopee authorization flow, stores tokens per shop, and allows switching the active shop across dashboards.
- Built admin orders dashboard (table + filters) consuming internal API; added inline detail view.
- Added `/api/escrow/payouts` endpoint for payout list + daily summary.
- Added admin settlement dashboard at `/admin/escrow` consuming `/api/escrow/payouts`.
- Built admin product list page (`/admin/items`) with internal API (`/api/items`), filters, pagination, and link to detail page.
- Built product detail page (`/admin/items/{item_id}`) showing item metadata, image gallery, models table (price/stock), and raw base/extra payloads.
- Added item detail API `GET /api/items/{item_id}` with `include=payload`.
