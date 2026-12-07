# Changelog

## 2026-12-07 — Ads & Tracking 1.0.0 (new), theme 2.5.0
- New **Sugar & Sass Ads & Tracking** plugin (**Settings › Ads & Tracking**) for the ad agency's tracking: paste a Google Tag
  Manager container ID (recommended), or GA4 / Google Ads (+ conversion labels) / Meta Pixel IDs directly. IDs are checked
  for the right format. Nothing loads until an ID is entered.
- Conversion events sent to Tag Manager's data layer, GA4/Google Ads and Meta: Order Pickup click (`begin_checkout` /
  InitiateCheckout), DoorDash click (`order_doordash`), phone tap (`contact_call` / Contact), directions (`get_directions` /
  FindLocation), catering request sent (`generate_lead` / Lead). The settings page has a table to send the agency.
- Cookie banner with Google Consent Mode v2 (defaults denied; tags load only after consent). "Ask first" (default) or
  "Notice with opt-out". Global Privacy Control = opt-out. Logged-in staff skipped by default.
- Theme: Privacy Policy gets an "Advertising cookies" section and footer "Cookie choices" link only while the plugin is on
  with an ID entered; the policy's "last updated" date follows the day ads were turned on.

## 2026-12-07 — theme 2.4.0
- New **Privacy Policy** page at /privacy-policy/, written for what the site actually does: catering request form,
  cookie-free visit statistics (retention follows the Insights setting), Square/DoorDash ordering, the Google Maps embed,
  social links, choices and contact. Footer "Privacy Policy" link appears automatically.
- The page is published and set under Settings › Privacy the first time an administrator opens the dashboard after
  updating (reuses WordPress's own Privacy Policy draft if there is one).
- Our Story copy approved by the owners; removed the "placeholder" notes from the READMEs.

## 2026-12-07 — theme 2.3.6
- Hours & Location: the map is now a standard Google Maps embed of the bakery's address (from Bakery Details), which needs no
  API key. Replaces the commutes map from 2.3.5, which Google blocked because its API key wasn't allowed to load maps.
- Removed the "Map embed URL" Customizer setting; the map follows the address automatically.

## 2026-12-07 — theme 2.3.5
- Hours & Location: new "Map & drive times" section with the embedded Google Maps commutes map, below the address and hours.
- New Customizer setting (Bakery Details › Map embed URL) to change the map or leave it blank to hide the section.

## 2026-12-02 — Insights 1.0.0 (new), theme 2.3.4
- New **Sugar & Sass Insights** plugin: cookie-free visitor tracking on the website (visitors, page views, sources, UTM campaigns,
  devices, order/DoorDash/call/directions clicks); snippet for the Square Online store (visits, product views, add to cart,
  checkout clicks); hourly read-only sync of Square orders (paid online orders, revenue, average order, top items, unpaid
  "abandoned" carts, in-store kept separate); admin dashboard with KPIs vs previous period, visit-to-order funnel, daily charts
  and tables; 7-day Dashboard widget; retention + privacy-policy text.
- Theme: removed the homepage "A sweet reason to come back" (Seasonal) section, which duplicated "Find your next craving"
  when items are in both Featured and Seasonal.

## 2026-12-02 — updater fix: theme 2.3.3, Square Bridge 1.4.1, Monthly Flavors 1.0.2, Large Order Inquiries 1.2.2
- **Fix:** Dashboard › Updates › "Check again" could keep showing "up to date" after a new release. WordPress skips a check made
  within 60 seconds of the last one, and the updater cached the release manifest for 6 hours. Now "Check again" always refetches
  and forces WordPress to re-check; the cache is 1 hour (2 minutes while the Updates screen is open).
- Updater class renamed to `SAS_GitHub_Updater_2`; it unhooks the older v1 copy still shipped by not-yet-updated packages.

## 2026-12-02 — Square Bridge 1.4.0, theme 2.3.2
- **Fix:** menu filter buttons disappeared when "Allowed categories" listed real categories (1.2.0 hid every allowed category).
  Filters now show the allowed categories, in the order typed in settings.
- New "Hidden categories" setting (default "Website Menu") for internal categories that should never show.
- Category matching ignores capitals, spaces, hyphens and &/and ("Gluten Free" = "Gluten-Free").
- Items in a Square subcategory count toward the parent category (re-sync to apply).
- Homepage "Limited time" and Specials "Seasonal menu" sections hide themselves when there are no Seasonal items.
- Our Story: Kathy's husband named (Chris).

## 2026-12-02 — v2.3.1: updates from GitHub (theme 2.3.1, Monthly Flavors 1.0.1, Square Bridge 1.3.1, Large Order Inquiries 1.2.1)
- All packages now update from GitHub Releases through WordPress's normal Dashboard › Updates screen (shared updater in `shared/`).
- LiteSpeed Cache purged automatically after updates, after saving Monthly Flavors and after saving Bakery Details.
- Theme now requires WordPress 6.1+ (needed for theme update headers).

## 2026-12-02 — Theme 2.3.0, Monthly Flavors 1.0.0, Square Bridge 1.3.0, Large Order Inquiries 1.2.0
- New **Monthly Flavors** plugin: admin screen for the monthly flavor list picture, typed flavor list, "also available", optional link button, and a sortable flavor photo gallery. Automatic photo cards for this month's flavors, lightbox for the flyer, Dashboard reminder when the month rolls over.
- Theme: owner photos throughout (hero, About, Order, Catering, Hours & Location, 404); monthly flavors on Home and Specials; flavor lookbook on Menu; homepage Square sections hidden until the catalog is live.
- Square Bridge: items without a Square photo fall back to the matching flavor gallery photo.
- Inquiries: notification email no longer hard-coded (repo is public). Set it in Large Orders › Settings after updating.

## 2026-11-24 — Theme 2.2.0, Square Bridge 1.2.0, Large Order Inquiries 1.1.0
- Hours, open-now badge, Bakery Details customizer settings, richer schema (hours, social, menu, FAQ), DoorDash naming, copy cleanup, catering rename, footer hours/social/privacy.
- Square Bridge: internal categories hidden from customers.
- Inquiries: settings page, customer confirmation email, minimum notice, rate-limit message.
