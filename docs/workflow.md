# Development Workflow

_Last updated: 2025-10-05_

## Principles Recap
- Short docs, short slices: capture just enough reference material to deliver a vertical slice, then iterate with new docs as the code evolves.
- Prioritise the MVP slice that syncs Shopee data and generates the minimal usable report.
- Use TODO/FIXME/NOTE markers consistently in both code and docs.
- Design changes to respect SOLID so refactoring for scale is manageable later.
- Request updated Shopee API references from the product owner before touching new scopes.

## Working Cycle
1. Clarify the feature scope and confirm required Shopee endpoints. Add TODO entries for any unanswered questions.
2. Plan a small vertical slice (data pull -> storage -> report output) and document expectations here before coding.
3. Implement changes inside `backend/` using PHP/Laravel conventions suited for shared hosting. Keep commits focused on the MVP goal.
4. Test the slice manually or with lightweight automation. Record missing test coverage with TODO markers.
5. Update relevant docs immediately after behavior changes to keep knowledge current, including usage notes for any new feature delivered.
6. When a feature is completed, document the verification steps you performed (or any manual checks still needed) so stakeholders can reproduce results.
7. Propose follow-up tasks only after delivering a feature; obtain explicit approval before adding them to plan or documentation.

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
- Use `/admin/shopee/diagnostics` to refresh tokens on demand (any successful API action will auto-refresh the 4h access token using the stored refresh token; no need to re-authorize unless Shopee revokes access).
- Authorization callback lives at `/shopee/callback`; ensure hosting environment allows HTTPS callback if required by Shopee.

## Manual verification - Shopee order sync
1. Run `php artisan migrate` to ensure the order, item, and package tables exist.
2. Trigger `php artisan shopee:fetch-orders --from=<unix> --to=<unix>` with a narrow window (e.g., latest 24h) so the detail calls stay under rate limits.
3. Confirm the command summary reports new or updated orders and note the next cursor for follow-up runs.
4. Inspect the database (`shopee_orders`, `shopee_order_items`, `shopee_order_packages`) to verify data landed with the expected counts and relationships.
5. Open `/admin/shopee/diagnostics` and use the "Sync Orders to Database" form to repeat the fetch; compare the artisan output on screen with the CLI run to ensure both paths share the same behavior.
6. Spot-check a stored order's `payload` JSON to confirm Shopee timestamps and amounts match the API response.
