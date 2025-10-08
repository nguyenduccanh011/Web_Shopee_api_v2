# Troubleshooting Guide

Last updated: 2025-10-07

## Environment & Authorization
- Symptom: "Unable to exchange token" after authorization (Production).
  - Causes: Callback uses the wrong environment credentials/host; redirect URL mismatch in Shopee portal; stale config cache.
  - Fix:
    - Ensure auth link includes `env=production|sandbox`. Diagnostics page already adds this; if generating elsewhere, call `ShopeeClient::getAuthorizationUrl()`.
    - Callback reads `env` and loads DB credentials (partner id/key, redirect) per environment.
    - Verify redirect URL matches Shopee Partner Portal (for the specific environment).
    - Run `php artisan optimize:clear` after environment/config changes.

- Symptom: "Unable to exchange token" with `source_ip_undeclared` (Production).
  - Cause: Your server's public IP is not whitelisted in Shopee Open Platform.
  - Fix:
    - In Shopee Open Platform Console → App list → IP Address Whitelist, add the public egress IP of your server (for local dev, this is your WAN IP).
    - Retry the authorization or token exchange after a few minutes.

- Symptom: Production selected but shops from Sandbox still appear.
  - Cause: `shopee_tokens.environment` misclassified (e.g., defaulted to `production` after migration).
  - Fix:
    - Backfill tokens to correct environment via Tinker, e.g.:
      - `App\Models\ShopeeToken::whereIn('shop_id', [<sandbox_shop_ids>])->update(['environment' => 'sandbox']);`
    - Diagnostics and the header shop selector already filter by current environment using `listShopsByEnvironment()`.

## Tokens & Duplicates
- Symptom: Multiple rows for the same `shop_id` in one environment.
  - Cause: DB unique `(environment, shop_id, main_account_id)` allows duplicates when `main_account_id` is NULL (SQLite behavior).
  - Fix (code): Upsert now uses `(environment, shop_id)` if `shop_id` present, else `(environment, main_account_id)`.
  - Fix (data): Deduplicate once, keeping newest by `updated_at`:
    - By `shop_id`:
      1) `$groups = App\Models\ShopeeToken::whereNotNull('shop_id')->orderByDesc('updated_at')->get()->groupBy(fn($r)=>"{$r->environment}#{$r->shop_id}");`
      2) `foreach ($groups as $items) { App\Models\ShopeeToken::whereIn('id', $items->pluck('id')->slice(1))->delete(); }`
    - By `main_account_id` (when `shop_id` is NULL): similar grouping with `whereNull('shop_id')->whereNotNull('main_account_id')`.
  - Optional hardening: add conditional unique indexes (per DB engine) to enforce uniqueness.

## Blade Parse Errors
- Symptom: `ParseError unexpected token endif` or similar on a Blade page.
  - Causes: Unbalanced `@if/@endif`, invalid HTML (e.g., misclosed `<label>`), or usage of inline `@php(...)` leading to parser confusion.
  - Fix:
    - Prefer `@php ... @endphp` blocks or computed values in controller, avoid inline `@php(...)`.
    - Validate markup pairs. Run `php artisan view:clear` after changes.

## Caches
- After changing environment, credentials, or views:
  - `php artisan optimize:clear` (covers config, route, view, app caches).
  - For views only: `php artisan view:clear`.

## Diagnostics Page
- Environment switch is per-request; forms include hidden `env` fields to keep consistency.
- Protect the route with authentication before deploying publicly.

## Admin UI ENV & shop consistency
- The top bar ENV selector persists the environment in session across admin pages.
- Shop selectors across admin pages now filter shops by the current ENV to avoid mixing sandbox and production shops.
- Order detail escrow panel passes both `shop_id` and `env` to the API to avoid "Order SN invalid or not yours" errors.
