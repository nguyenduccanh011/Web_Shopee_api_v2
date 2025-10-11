# Web Shopee API v2

Internal tool for syncing data from Shopee and generating lightweight operational reports while remaining deployable on shared hosting.

## Working Principles
- `UI polish & stability`: prioritize complete, usable UI with clear states, validation, and error handling.
- `TODO/FIXME/NOTE`: flag pending questions, defects, or noteworthy context directly in code or docs.
- `SOLID`: keep components small, cohesive, and designed around interfaces for future growth.
- `Shopee API docs on demand`: request the latest partner documentation from the product owner before touching new endpoints.
- `TODO for confirmations`: record open questions with TODO markers so they are tracked explicitly.
- `Living documentation`: update the files under `docs/` whenever behavior or assumptions change.
- `Vietnamese communication, English docs`: converse in Vietnamese while keeping repository documentation in English (ASCII friendly).
- `Post-completion follow-ups`: after completing any task, propose 3–5 next tasks and only move approved items to the shared list in `docs/todo.md` (see `docs/workflow.md` – TODO/planning protocol).

## Documentation Map
- `docs/workflow.md`: hands-on development process and conventions.
- `docs/architecture.md`: current and planned system structure.
- `docs/shopee_api.md`: integration details and open Shopee API questions.
- `docs/changelog.md`: history of documentation updates.
- `docs/flash_sale.md`: live shop flash sale integration details (list/items APIs) and Admin UI usage.

## Workflow & TODOs
- `docs/workflow.md`: see the "TODO / planning protocol" for post-completion follow-ups and approval flow.
- `docs/todo.md`: shared task list structured as Pending Confirmation / Scheduled / Completed.

## Project Structure
- `backend/`: Laravel 12 skeleton for shared-hosting deployment.
- `docs/`: living documentation for workflow, architecture, and API integration.
- Root utilities: `composer.phar` for dependency management when Composer is unavailable globally.

## Current Status
- Core integrations and internal APIs are in place (orders, items, escrow, ads slices).
- Admin dashboards (Orders, Items, Ads, Escrow) are functional; we are polishing UI/UX and completeness.

### Objective (current phase)
Elevate the Admin UI to production quality: refine product detail, improve tables and filters, stabilize error/empty states, and ensure ENV/shop consistency.

## Local Setup
1. Ensure you have PHP 8.2+ and Composer installed.
2. Copy `backend/.env.example` to `backend/.env` and adjust database credentials for local testing. The default setup uses SQLite (`database/database.sqlite`).
3. Provide Shopee credentials in `.env`: `SHOPEE_PARTNER_ID`, `SHOPEE_PARTNER_KEY`, `SHOPEE_SHOP_ID` or `SHOPEE_MAIN_ACCOUNT_ID`, `SHOPEE_REDIRECT_URL`.
4. Execute `php artisan migrate` from the `backend/` directory to create the Shopee token, order, item, and package tables.
5. Execute `php artisan serve` from the `backend/` directory to verify the skeleton boots (optional).



## Shopee Environments (Sandbox vs Production)
- Toggle via .env using SHOPEE_ENV with values sandbox or production.
- Provide credentials for both profiles using profile-specific vars:
  - Sandbox: SHOPEE_PARTNER_ID_SANDBOX, SHOPEE_PARTNER_KEY_SANDBOX, SHOPEE_SHOP_ID_SANDBOX, SHOPEE_MAIN_ACCOUNT_ID_SANDBOX, SHOPEE_REDIRECT_URL_SANDBOX
  - Production: SHOPEE_PARTNER_ID_PRODUCTION, SHOPEE_PARTNER_KEY_PRODUCTION, SHOPEE_SHOP_ID_PRODUCTION, SHOPEE_MAIN_ACCOUNT_ID_PRODUCTION, SHOPEE_REDIRECT_URL_PRODUCTION
- Fallback: generic keys (SHOPEE_PARTNER_ID, etc.) remain supported. Legacy SHOPEE_USE_SANDBOX=true|false still works if SHOPEE_ENV is not set.
- After changing env, run php artisan config:clear in ackend/ to reload config.
- Re-authorize per environment (auth URL and tokens are not shared across sandbox/production).

## Shopee CLI utilities
- `php artisan shopee:auth-link [--redirect=...]`: output the authorization URL to share with the seller. Uses `SHOPEE_REDIRECT_URL` when the option is omitted.
- `php artisan shopee:fetch-orders [options]`: fetches orders using the stored token, calls `order/get_order_list` and `order/get_order_detail`, and persists the normalized payload into `shopee_orders` / `shopee_order_items` / `shopee_order_packages`. Idempotent per `order_sn`; updates existing rows when Shopee changes the order state.
  - Core options: `--from`, `--to`, `--range-field`, `--page-size`, `--cursor`, `--status`, `--request-pending`, `--optional-fields`, `--logistics-channel`.
  - Detail payload options: `--detail-fields` (comma-separated optional fields for `get_order_detail`) and `--detail-batch-size` (1-50, defaults to 50).
  - Automatically batches `order/get_package_detail` calls (50 package numbers per chunk) after persisting orders to enrich logistics metadata in `shopee_order_packages`.
  - The command prints a short summary (new vs updated orders) and surfaces the next pagination cursor when more data is available.
  - Valid values for `--status` follow Shopee's documented lifecycle (`UNPAID`, `READY_TO_SHIP`, ..., `COMPLETED`). See `docs/shopee_api.md` for details.
- `php artisan shopee:inventory-sync [options]`: syncs Shopee product inventory (item list, base info, extra metrics, models) into the local `shopee_items` / `shopee_item_models` tables. Core options: `--statuses`, `--page-size`, `--offset`, `--update-from`, `--update-to`, `--without-extra`.
- `php artisan shopee:ads-balance`: fetches the ads total balance, stores a timestamped snapshot, and prints the synced amount.
- `php artisan shopee:ads-sync-campaigns [--ad-type=]`: fetches the product-level campaign list (auto/manual) and upserts it into `shopee_ads_campaigns` for dashboard usage.
- `php artisan shopee:ads-sync-campaign-settings [--campaign-ids=] [--info-types=]`: fetches detailed campaign settings (budget, keywords, placements) and stores them on existing campaign records.
- `php artisan shopee:ads-sync-daily-performance [--start=] [--end=]`: fetches shop-level CPC ads daily performance and stores it in `shopee_ads_daily_performance`.
- `php artisan shopee:ads-sync-campaign-daily-performance [--campaign-ids=] [--start=] [--end=]`: fetches campaign-level daily performance and stores it in `shopee_ads_campaign_daily_performances`.
- `php artisan shopee:ads-sync-hourly-performance [--date=]`: fetches shop-level hourly performance for a single date and stores it in `shopee_ads_hourly_performances`.
- `php artisan shopee:ads-sync-campaign-hourly-performance [--campaign-ids=] [--date=]`: fetches campaign-level hourly performance for a single date and stores it in `shopee_ads_campaign_hourly_performances`.
- Authorization callback endpoint: `GET /shopee/callback` captures `code` + `shop_id`/`main_account_id`, exchanges for tokens, and stores them in the `shopee_tokens` table.

### Internal API stubs
- `GET /api/orders`: returns paginated orders stored locally. Supports `status`, `from`, `to`, `page`, and `per_page` query params (defaults to last 14 days, max 100 per page).
- `GET /api/orders/{order_sn}`: returns detailed order payload (items, packages, recipient, buyer). Accepts `include=payload` to embed the raw Shopee payload for debugging.
- `GET /api/flash-sale/orders`: returns paginated orders containing at least one item purchased under a flash sale (`promotion_type=flash_sale`). Supports `from`, `to`, `shop_id`, `page`, `per_page`.
- `GET /api/flash-sale/items`: returns products with models currently tagged with a promotion id (heuristic for promoted/flash sale items) from the latest inventory sync. Supports `shop_id`, `q`, `page`, `per_page`.

### Admin dashboards
- Ads: balance snapshots, campaign list, daily/hourly performance, manual sync actions.
- Orders: list + detail, filters, inline packages and items, escrow panel.
- Products: inventory list and detail (models, images, payloads).
- Escrow: payout list + daily summary.
- Flash deals: three sections to support promotion ops:
  - Orders with flash-sale items (from stored orders; filter by date/shop).
  - Promoted items (from inventory sync; items with models having `promotion_id`).
  - Live shop flash sales (Shopee API): list current shop flash sales filtered by `type` (all/upcoming/ongoing/expired) and optional date window; view items of a selected sale.
    - Backed by client calls to `/api/v2/shop_flash_sale/get_shop_flash_sale_list` and `/api/v2/shop_flash_sale/get_shop_flash_sale_items` with automatic token refresh.
## Diagnostics tooling
- `/admin/shopee/diagnostics`: internal-only page to generate auth links, inspect shop info/order list responses, and trigger the CLI-powered order synchronization without leaving the browser. The sync form mirrors the CLI options and streams the artisan output for quick verification. TODO: secure with authentication before external rollout.

- `/admin/orders`: admin orders dashboard consuming the internal API (filters by status/date, paginated list, inline detail).
- `/admin/ads`: ads dashboard showing balance history, campaign list, daily and hourly performance, and manual sync actions (balance, list, settings, performance).
  - Daily performance: last-N-days summary + table.
  - Hourly performance: per-day shop summary + campaign summary; sync forms available.
  - Campaign details (name, status, bidding, budget, schedule) populate after syncing settings; charts remain TODO.
- Diagnostics auto-refreshes the stored Shopee token before calling APIs; re-authorize only when refresh fails.
- Time range pickers default to the last 14 days and accept calendar input (converted to Unix timestamps behind the scenes).
## Data persistence (MVP)
- `shopee_tokens`: stores access and refresh tokens alongside expiry timestamps and synchronization metadata.
- `shopee_orders`: one row per `order_sn`, including buyer basics, monetary totals, recipient address, timestamps, and the raw Shopee payload for auditing.
- `shopee_order_items`: child table holding the `item_list` entries mapped from the detail payload.
- `shopee_order_packages`: child table capturing package metadata (package number, carrier, logistics channel, tracking reference).
- `shopee_items`: product catalog table storing Shopee item base info, images, stock, and engagement metrics (populated by the inventory sync).
- `shopee_item_models`: variation-level pricing/stock records linked to `shopee_items`.


