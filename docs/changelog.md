# Documentation Changelog

## 2025-10-10
- Fixed encoding artifacts and duplicate blocks in `docs/shopee_api.md`:
  - Removed duplicated Internal Orders API section with escape characters.
  - Rewrote `order/get_package_detail` subsection cleanly.
  - Normalized `Item extra info` bullets (removed stray `\n` sequences).
- Corrected a garbled label in `docs/flash_sale.md` ("Shop Flash Sales (live API)" section title).
- Shifted documentation tone from MVP-first to UI polish & stability:
  - Updated `docs/workflow.md` principles and working cycle to include a pre-implementation review step and UX focus.
  - Updated `README.md` Working Principles and Current Status to reflect the polishing phase.
  - Expanded `docs/admin_ui.md` with a Product Detail section (tabs, actions, payload visibility rules).
  - Streamlined `docs/troubleshooting.md` (marked duplicates issue as resolved; fixed encoding; added status note).

## 2025-10-08
- Persist Shopee ENV per session via middleware and add ENV selector in top bar; API group also supports `?env=`.
- Filter shop selectors across admin pages by current ENV.
- Orders dashboard: add "Sync orders to DB" action that runs the internal CLI with current filters and active shop.
- Items dashboard: add "Sync inventory" action that runs the internal CLI with current filters and active shop; toggle for including extra metrics.
- Order detail: fix escrow calls to pass `shop_id` and `env`, and surface Shopee error messages in UI.
- Diagnostics and admin pages now keep shop/ENV consistent across requests.

## 2025-10-07
- Added troubleshooting guide (`docs/troubleshooting.md`) covering ENV selection, token exchange failures, Blade parse errors, duplicates, and cache clears.
- Added environment profiles for Shopee (sandbox/production):
  - Config supports `SHOPEE_ENV` toggle and profile-specific vars (e.g., `SHOPEE_PARTNER_ID_SANDBOX` / `_PRODUCTION`).
  - `shopee_tokens` table now includes `environment` and unique key spans `(environment, shop_id, main_account_id)`.
  - Admin layout shows current environment; Diagnostics page allows per-request environment switching and generates auth links accordingly.
- Ads dashboard: added daily performance summary metrics (impressions, clicks, CTR, expense, CPC, GMV, ROAS, orders, items) and last-N-days filter.
- Wired daily performance sync action in admin to use existing service and display results in a sortable table.
- No API surface change; persists to `shopee_ads_daily_performances` and reuses existing Shopee client `get_all_cpc_ads_daily_performance`.
- Added campaign daily performance sync pipeline: client `get_product_campaign_daily_performance`, service `syncCampaignDailyPerformance`, CLI `shopee:ads-sync-campaign-daily-performance`, and admin summary table with sync form. Persists to `shopee_ads_campaign_daily_performances`.
- Added hourly performance endpoints:
  - Shop-level: client `get_all_cpc_ads_hourly_performance`, migration/model `shopee_ads_hourly_performances`, service `syncHourlyPerformance`, CLI `shopee:ads-sync-hourly-performance`.
  - Campaign-level: client `get_product_campaign_hourly_performance`, migration/model `shopee_ads_campaign_hourly_performances`, service `syncCampaignHourlyPerformance`, CLI `shopee:ads-sync-campaign-hourly-performance`.
- Ads dashboard: added Hourly sections (shop and campaign) with date selector, sync forms, and summary tables.
- Admin orders: added dedicated order detail page (`/admin/orders/{order_sn}`) rendering internal API (`/api/orders/{order_sn}` and `/api/orders/{order_sn}/escrow`) with buyer/recipient, items, packages, escrow summary, and raw payload toggle.
- Added flash sale internal APIs: `GET /api/flash-sale/orders` (orders with `promotion_type=flash_sale`) and `GET /api/flash-sale/items` (items/models with `promotion_id`), both paginated and filterable by `shop_id`.
 - Integrated Shopee Shop Flash Sale APIs (read-only): client methods `get_shop_flash_sale_list` and `get_shop_flash_sale_items`, service `ShopeeFlashSaleService`, and Admin Flash deals section for live listing + item viewer with filters.

## 2025-10-06
- Completed admin product list (`/admin/items`) with internal API (`/api/items`), including filters and pagination.
- Added product detail page (`/admin/items/{item_id}`) with models table and raw payload viewers.
- Added item detail API endpoint `GET /api/items/{item_id}` with optional `include=payload` to embed raw fields and payloads.
- Fixed Vietnamese labels/strings in admin items list view.
- Introduced Shopee inventory sync pipeline: `php artisan shopee:inventory-sync` persists item base/extra/model data into `shopee_items` / `shopee_item_models` tables.
- Documented Shopee inventory endpoint `/api/v2/product/get_item_list` in `docs/shopee_api.md`, covering parameters, pagination, and tag payload.
- Added base and extra info documentation (`/api/v2/product/get_item_base_info`, `/api/v2/product/get_item_extra_info`) to support upcoming inventory sync.
- Refreshed Shopee API notes last-updated stamp after incorporating the inventory slice TODO.
- Documented model-level inventory endpoint (`/api/v2/product/get_model_list`) with pricing/stock notes.

## 2025-10-05
- Added admin settlement dashboard (`/admin/escrow`) consuming the new payout API.
- Added admin shops onboarding button that redirects to the Shopee authorization flow and recorded multi-shop support in `docs/todo.md`.
- Unified admin layout with Shopee-style sidebar and global shop switcher in top bar.
- Shopee authorization callback now redirects back to `/admin/shops` for browser flows while keeping JSON support.
- Added `/api/escrow/payouts` internal API exposing Shopee payout list + daily summary (leverages get_escrow_list).
- Implemented Shopee client/service support for `/api/v2/payment/get_escrow_list` with token refresh + pagination.
- Reworked Shopee API catalog with status table, tagged endpoints by coverage, and documented `/api/v2/payment/get_escrow_detail` finance fields.
- Added `/api/orders/{order_sn}/escrow` endpoint plus admin dashboard escrow panel pulling live Shopee payouts for each order.
- Updated workflow principles with the `Short docs, short slices` note to emphasize incremental delivery.
- Documented captured fields for Shopee order detail API and refreshed Last Updated stamp in `docs/shopee_api.md`.
- Implemented internal orders API endpoints (`GET /api/orders`, `/api/orders/{order_sn}`) feeding from persisted Shopee data.
- Added internal orders API (MVP) specification covering list/detail endpoints and error envelope in `docs/shopee_api.md`.
- Updated workflow to document the Git commit expectations (commit after each confirmed task).
- Added Shopee `order/get_package_detail` reference and scheduled logistics enrichment work.

## 2025-10-04
- Added Shopee order persistence schema (orders/items/packages) and documented storage behavior in README + architecture notes.
- Added `docs/todo.md` as the shared task list (pending confirmation / in progress / completed sections).
- Updated workflow with to-do list protocol (post-task suggestions, confirmation via TODO markers, requirement clarifications).
- Added explicit Shopee order status catalogue (`ShopeeOrderStatus` enum) and documented meanings in `docs/shopee_api.md`; CLI now warns on unsupported `--status` values.
- Updated `php artisan shopee:fetch-orders` docs with detail batching options and persistence summary; recorded diagnostics sync workflow.
- Updated diagnostics time filters to use date pickers defaulting to the last 14 days (accepting dates or timestamps) and added automatic token refresh for diagnostics actions.
- Captured order-detail field mapping and default optional fields in `docs/shopee_api.md`.
- Extended workflow guide with manual verification checklist for the order sync slice.
- Logged diagnostics UI enhancement that can trigger the CLI-backed sync from the browser.

## 2025-10-03
- Initial documentation scaffold: README, workflow, Shopee API notes, and changelog skeleton.
- Added guidance about Vietnamese responses in README, then removed per stakeholder request.
- Documented Shopee authorization flow and token endpoints in `docs/shopee_api.md`, then converted content to English for compatibility.
- Clarified communication rule: conversations in Vietnamese, repository documentation in English.
- Updated `docs/workflow.md` to require stakeholder approval before adding new tasks and to propose follow-up work only after delivering features.
- Extended `docs/shopee_api.md` with order list and detail endpoints plus outstanding TODOs; captured MVP objective in README.
- Added draft sample request/response payloads for auth and order endpoints to `docs/shopee_api.md`.
- Created Laravel skeleton under `backend/`, documented project structure and tooling notes in README, architecture, and workflow docs.
- Implemented Shopee integration core (tokens table, service client, console commands, callback route) and updated docs to explain CLI usage.
- Updated Shopee signature rules, response structure, and CLI options after referencing authorization doc (2025-09-16); refreshed services and documentation accordingly.
- Documented latest order API parameters (response_optional_fields, logistics_channel_id, pending flag) and extended CLI/client support.
- Added internal diagnostics UI at `/admin/shopee/diagnostics` for quick connectivity checks (pending auth hardening).
- Updated workflow to require documenting verification steps and usage guidance after each feature.
- Stored authorization code alongside tokens (migration + diagnostics display) to support API flows needing original code.












### 2025-10-06
- Added admin product list dashboard skeleton: web route `/admin/items`, API route `/api/items`, controllers and Blade view with filters + pagination.
- Linked workflow & TODOs explicitly in README and added post-completion follow-up principle.
- Added Products menu link in admin layout; scheduled product detail page work.
