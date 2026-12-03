SUGAR & SASS INSIGHTS v1.0.0

Visitor tracking for eatsugarandsass.com and the Square Online store, online order reporting from Square,
and a dashboard at WordPress admin > Insights (Administrators). A 7-day summary also appears on the main Dashboard.

WHAT IT COUNTS
- Website: visitors (once per day), page views, where visitors came from, campaign (UTM) tags, device type,
  and clicks on Order Pickup (Square), DoorDash, phone and directions links.
- Square Online store (after adding the snippet): store visits, product views, add to cart, cart, checkout clicks.
- Square orders (read-only, hourly): paid online orders, revenue, average order, top items, and "abandoned carts"
  (online orders Square created but never got paid for, 1+ hour old). In-store POS sales are kept separate.

PRIVACY
- No cookies. IP address + browser are combined with a secret that changes daily and hashed; the IP is never stored.
  The same person on two different days counts as two visitors, and no one can be followed across days.
- Browsers sending Do Not Track / Global Privacy Control are not counted (setting). Logged-in staff are skipped (setting).
- No customer names, emails, phones or addresses are stored from Square orders.
- Suggested privacy-policy text is added under Settings > Privacy > Policy Guide.
- Visit data is deleted after 400 days (setting). Deleting the plugin removes its tables.

SETUP
1. Upload + activate the plugin (first time only; later updates come through Dashboard > Updates).
2. Insights > Square setup: copy the snippet into Square Dashboard > Online > Settings > Tracking tools >
   Add new code (End of body), save and publish the Square site. The tab shows when data starts arriving.
   Square only runs custom code on paid Square Online plans and never on its checkout/payment pages; that is why
   completed orders come from the Square API instead.
3. Orders use the Square Bridge connection (SAS_SQUARE_ACCESS_TOKEN + location). Click "Sync orders now" once;
   it then runs hourly. A permissions error means the token lacks ORDERS_READ.

DEVELOPER NOTES
- Tables: {prefix}sas_events, {prefix}sas_orders. Collector: POST /wp-json/sas-insights/v1/e (text/plain JSON,
  accepted only from this site and the Square store host(s); bots and unknown event types are dropped; 300 events/visitor/hour cap).
- Cron: sas_insights_sync_orders (hourly), sas_insights_purge (daily).
