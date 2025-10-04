# Architecture Overview

_Last updated: 2025-10-04_

## Deployment Environment
- Shared hosting with PHP 8.x, Laravel (full framework) or Lumen (if footprint must remain minimal).
- MySQL/MariaDB provided by hosting provider for persistent storage.
- Optional Redis or file-based caching depending on hosting capabilities.

## Codebase Layout
- `backend/`: Laravel 12 skeleton containing application code, routes, and queue/scheduler setup.
- `docs/`: architecture, workflow, and API references kept in sync with the implementation.
- Root utilities: `composer.phar` for dependency management when Composer is unavailable globally.

## High-Level Modules
- `ShopeeIntegration`: handles authentication, token refresh, and API calls via `ShopeeClient` and `ShopeeSignature`, following Shopee's 2025-09-16 signing rules.
- `DataSync`: schedules and orchestrates data ingestion jobs (leverages Laravel Scheduler + queues or shared-hosting cron).
- `Reporting`: prepares exportable datasets (Excel/PDF) and lightweight dashboards for the internal users.
- `AdminUI`: Blade-based interface for configuration, logs, and manual report triggers.

## Data Flow (MVP)
1. Scheduler or operator generates authorization URL (`shopee:auth-link`) and seller grants access.
2. Shopee redirects to `/shopee/callback`; the app exchanges the code for tokens and stores them in `shopee_tokens`.
3. `shopee:fetch-orders` refreshes the token when needed, calls `order/get_order_list` + `order/get_order_detail` in batches, and upserts results into `shopee_orders`, `shopee_order_items`, and `shopee_order_packages` (idempotent on `order_sn`).
4. Diagnostics UI (`/admin/shopee/diagnostics`) can invoke the same CLI to perform manual syncs for debugging.
5. Future slices will extend the pipeline to transform and expose reports.

## Persistence
- `shopee_tokens`: captures authorization codes, access/refresh tokens, expiry timestamps, and synchronization metadata.
- `shopee_orders`: canonical order header data (status, totals, buyer basics, recipient address, Shopee timestamps, raw payload snapshot).
- `shopee_order_items`: normalized `item_list` entries with pricing breakdown pulled from order detail.
- `shopee_order_packages`: logistics metadata per package (carrier, logistics channel, tracking references, raw payload).

## Operational tooling
- `/admin/shopee/diagnostics`: internal-only page to run smoke tests (auth link, shop info, order list) and trigger the CLI-backed order synchronization. TODO: secure with authentication before external rollout.

## Extensibility Notes
- Apply SOLID: isolate integrations behind interfaces so future services (e.g., message queues, warehouses) can plug in.
- Keep synchronous HTTP calls encapsulated to swap in workers or external schedulers later without rewriting controllers.
- TODO: add diagrams once routes and models are defined.
