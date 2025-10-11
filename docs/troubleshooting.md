# Troubleshooting Guide

Last updated: 2025-10-10

Status: stable. Most previously reported issues are resolved; keep the checks below for reference.

## Environment & Authorization
- Symptom: "Unable to exchange token" after authorization (Production).
  - Causes: wrong environment credentials/host; redirect URL mismatch in Shopee portal; stale config cache.
  - Fix:
    - Ensure auth link includes `env=production|sandbox`. Diagnostics page already adds this; if generating elsewhere, call `ShopeeClient::getAuthorizationUrl()`.
    - Callback reads `env` and loads DB credentials (partner id/key, redirect) per environment.
    - Verify redirect URL matches Shopee Partner Portal (for the specific environment).
    - Run `php artisan optimize:clear` after environment/config changes.

- Symptom: "Unable to exchange token" with `source_ip_undeclared` (Production).
  - Cause: server public IP not whitelisted in Shopee Open Platform.
  - Fix:
    - In Shopee Open Platform Console → App list → IP Address Whitelist, add the public egress IP of your server (for local dev, this is your WAN IP).
    - Retry after a few minutes.

- Symptom: Production selected but shops from Sandbox still appear.
  - Cause: `shopee_tokens.environment` misclassified.
  - Fix:
    - Backfill tokens to correct environment via Tinker.
    - Diagnostics and the header shop selector filter by current environment using `listShopsByEnvironment()`.

## Tokens & Duplicates (resolved)
- Root cause: uniqueness on `(environment, shop_id, main_account_id)` with NULL handling.
- Fix applied: upsert key is `(environment, shop_id)` when present, else `(environment, main_account_id)`.
- One-time cleanup (data) instructions are retained for reference; use only if duplicates reappear.

## Blade Parse Errors (rare)
- Causes: unbalanced `@if/@endif`, invalid HTML, inline `@php(...)` confusion.
- Fix:
  - Prefer `@php ... @endphp` blocks or compute values in controller.
  - Validate markup pairs; run `php artisan view:clear` after changes.

## Caches
- After changing environment, credentials, or views:
  - `php artisan optimize:clear` (covers config, route, view, app caches).
  - For views only: `php artisan view:clear`.

## Diagnostics Page
- Environment switch is per-request; forms include hidden `env` fields to keep consistency.
- Protect the route with authentication before deploying publicly.

## Admin UI ENV & shop consistency
- The top bar ENV selector persists the environment in session across admin pages.
- Shop selectors across admin pages filter shops by the current ENV.
- Order detail escrow panel passes both `shop_id` and `env` to avoid ownership errors.

