# To-Do List

## Pending Confirmation
- TODO: Integrate returns/refund APIs to display post-sales issues on dashboard.
- TODO: Explore campaign/flash sale APIs to annotate orders with promotion context.

## Scheduled / In Progress
- Integrate logistics tracking API (package detail/tracking info) for richer shipment status in dashboard.
- Build escrow detail slice (UI + live API) to surface revenue/fee breakdown per order.

## Completed
- Defined internal order API (list + detail endpoints) using stored DB data; support status/date filters and documented payload schema.
- Built admin orders dashboard (table + filters) consuming internal API; added inline detail view.
- Added `/api/escrow/payouts` endpoint for payout list + daily summary.
- Added admin settlement dashboard at `/admin/escrow` consuming `/api/escrow/payouts`.