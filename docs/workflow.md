# Development Workflow

_Last updated: 2025-10-10_

## Principles Recap
- UI polish and stability: prioritize complete, usable UI with clear states and error handling over minimal MVP slices.
- Short docs, short slices: keep docs concise but up to date after every change.
- Use TODO/FIXME/NOTE markers consistently in both code and docs.
- Respect SOLID so refactoring for scale remains manageable.
- Request updated Shopee API references from the product owner before touching new scopes.

## Working Cycle
1. Clarify scope and UX: define screens, tabs, key fields, actions; confirm required Shopee endpoints. Record unanswered questions as TODOs.
2. Pre-implementation review: share a brief outline/wireframe and column lists; proceed only after approval.
3. Implement changes inside `backend/` with minimal blast radius; keep commits focused on the agreed scope.
4. Test manually (including empty/error states) and add lightweight checks where possible. Note gaps with TODO markers.
5. Update relevant docs immediately after behavior changes (usage notes, options, and known limits).
6. On completion, document verification steps so others can reproduce.
7. Suggest follow-ups only after delivery and move items into schedule upon approval.

## TODO / FIXME / NOTE Conventions
- `TODO`: pending tasks or clarifications (include owner or context when known).
- `FIXME`: known defects that must be resolved soon.
- `NOTE`: non-obvious context worth preserving.

## TODO / planning protocol
- Maintain `docs/todo.md` as the shared task list (Pending Confirmation / Scheduled / Completed).
- After finishing a task, list suggested next tasks in status updates and await stakeholder confirmation before adding them to Scheduled.
- Mark unapproved items with TODO and keep clarifying questions short and actionable.
- When requirements are unclear, ask for API/UX details with simple next steps to keep momentum.

## Documentation Updates
- Reflect every significant decision or assumption change in the appropriate file under `docs/`.
- Append a matching entry to `docs/changelog.md` describing what moved.
- If documentation lags behind implementation, add a TODO referencing the missing update and resolve it promptly.
- Only add new tasks or future work to documentation after stakeholder approval.

## Tooling Notes
- Use `php composer.phar` from the repository root when Composer is unavailable globally.
- Run artisan commands from `backend/` (e.g., `php artisan migrate`, `php artisan shopee:fetch-orders`).
- Diagnostics (`/admin/shopee/diagnostics`) auto-refreshes the 4h access token using the stored refresh token; re-authorize only if Shopee revokes access.
- Authorization callback lives at `/shopee/callback`; ensure hosting environment allows HTTPS callback if required by Shopee.

## Manual verification - Shopee order sync
1. Run `php artisan migrate` to ensure the order, item, and package tables exist.
2. Trigger `php artisan shopee:fetch-orders --from=<unix> --to=<unix>` with a narrow window (e.g., latest 24h) so the detail calls stay under rate limits.
3. Confirm the command summary reports new or updated orders and note the next cursor for follow-up runs.
4. Inspect the database (`shopee_orders`, `shopee_order_items`, `shopee_order_packages`) to verify data landed with the expected counts and relationships.
5. Open `/admin/shopee/diagnostics` and use the "Sync Orders to Database" form to repeat the fetch; compare the artisan output on screen with the CLI run to ensure both paths share the same behavior.
6. Spot-check a stored order's `payload` JSON to confirm Shopee timestamps and amounts match the API response.

