# Ads Performance Endpoints (Hourly)

Last updated: 2025-10-07

## Shop Hourly Performance
- Path: `/api/v2/ads/get_all_cpc_ads_hourly_performance`
- Method: GET (shop signature formula)
- Required query: `partner_id`, `timestamp`, `sign`, `access_token`, `shop_id`
- Required param: `performance_date` (DD-MM-YYYY)
- Window: single date, must be today or within last 6 months
- Response: array of hourly entries: `hour`, `date`, `impression`, `clicks`, `ctr`, `expense`, `direct_order`, `broad_order`, `direct_conversions`, `broad_conversions`, `direct_item_sold`, `broad_item_sold`, `direct_gmv`, `broad_gmv`, `cost_per_conversion`, `direct_roas`, `broad_roas`
- Notes: rate limits apply at partner/shop/API levels; handle `error_auth` by refreshing token

## Campaign Hourly Performance
- Path: `/api/v2/ads/get_product_campaign_hourly_performance`
- Method: GET (shop signature formula)
- Required query: `partner_id`, `timestamp`, `sign`, `access_token`, `shop_id`
- Required params:
  - `campaign_id_list` (comma-separated, max 100)
  - `performance_date` (DD-MM-YYYY)
- Window: single date, must be today or within last 6 months
- Response: `campaign_list[]` each with: `campaign_id`, `ad_type`, `campaign_placement`, `ad_name`, and `metrics_list[]` of hourly metrics: `hour`, `date`, `impression`, `clicks`, `ctr`, `expense`, `broad_gmv`, `broad_order`, `broad_order_amount`, `broad_roi`, `broad_cir`, `cr`, `cpc`, `direct_order`, `direct_order_amount`, `direct_gmv`, `direct_roi`, `direct_cir`, `direct_cr`, `cpdc`
- Notes: chunk requests by 100 campaign IDs; handle `error_auth` by refreshing token

