Sugar & Sass Square Bridge 1.4.0

CHANGES IN 1.4.0: Allowed categories now drive the filter buttons (in the order typed) instead of being hidden. New "Hidden categories" setting (default Website Menu). Tolerant category matching (case, spaces, hyphens, &/and). Subcategories count toward their parent (Sync now to apply). New shortcode option hide_empty="yes".

CHANGES IN 1.3.0: Items without a Square photo use the matching flavor photo from the Monthly Flavors plugin gallery (filter: sas_square_fallback_image).

CHANGES IN 1.2.0: Allowed and featured category names (e.g. "Website Menu", "Featured") are no longer shown to customers in card tags or filter buttons. Customer-facing status text simplified (Available / Sold out).
Standalone read-only Square catalog integration. Requires WordPress 6.2+, PHP 7.4+.

INSTALL
1. Back up WordPress database and files. Upload this plugin ZIP via Plugins > Add New > Upload Plugin. Replace the existing Square Bridge if installed. Activate it.
2. Deactivate the original Sass Menu Manager (do not delete until testing is complete). This plugin registers [sass_square_menu], [sass_menu] and [sugar_sass_menu] independently.
3. In wp-config.php before the stop-editing line, define SAS_SQUARE_ACCESS_TOKEN with the bakery's production access token. Never share or commit it. Prefer a scoped OAuth token with ITEMS_READ and INVENTORY_READ if you manage renewal; this release does not implement OAuth or renewal. A production personal token has broad account permissions.
4. Settings > Square Integration: enter the published Square pickup URL and location ID. Leave sandbox unchecked for live data. Set Allowed Square categories to a comma-separated list of approved category names, e.g. Website Menu. Blank permits every active catalog item at the location, including POS-only items. Do not enable until reviewed.
5. Save, click Sync now, check preview. Configure featured and seasonal category names (defaults Featured and Seasonal), assign those categories in Square. Also assign an allowed category if filtering. Enable automatic Square menu and save.
6. Install matching theme ZIP, or replace the changed files. Clear page caches. Verify menu, links, checkout and order receipts with owner approval.

OPERATION
Catalog and inventory read from Square every 15 minutes via WP-Cron, or Sync now. Changes to items, category assignments, images, descriptions, prices and stock arrive on the next successful sync. Newly added items in allowed categories appear without a WordPress selection step. Removed/archived items disappear after sync. No writes to Square, no payment data in WordPress. Square-hosted checkout determines actual pickup eligibility, sellability, tax, modifiers and final price. Category selection is not a Square Online visibility API. Configure website publishing categories carefully. No guarantee of instant sync; configure hosting cron if needed and clear full-page caches. After one hour without successful sync, suppress price and availability claims and available-only sections. Sandbox data never renders publicly. Existing bridge configuration retained except manual product selection is replaced by category rules; public automatic catalog requires fresh approval/save. Local Menu Manager data is not imported or deleted by this plugin.

SHORTCODES
[sass_square_menu show_unavailable="yes" filters="yes"]
[sass_square_menu featured="yes" limit="3" show_unavailable="no" filters="no" ordering_link="no"]
[sass_square_menu category="Seasonal" show_unavailable="no" filters="no"]
[sass_pickup]

TEST STATUS: PHP and JS syntax checks, sample-data rendering tests. Not connected to a live Square or WordPress instance. Test on staging prior to production.
