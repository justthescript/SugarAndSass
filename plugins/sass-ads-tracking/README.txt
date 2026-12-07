SUGAR & SASS ADS & TRACKING v1.0.0

A place to paste the tracking IDs an ad agency sends (Google Tag Manager, Google Analytics 4, Google Ads,
Meta/Facebook Pixel), conversion events for the actions that matter, and a cookie consent banner.
Nothing is added to the website until at least one ID is entered.

WHEN THE AGENCY SENDS THEIR INFO
1. WordPress admin > Settings > Ads & Tracking.
2. Easiest: paste only their Google Tag Manager ID (GTM-XXXXXXX). They manage everything else in Tag Manager.
   Otherwise paste what they sent: GA4 ID (G-...), Google Ads ID (AW-...) + conversion labels, Meta Pixel ID.
3. Save. The cookie banner, the Privacy Policy "Advertising cookies" section and the footer "Cookie choices"
   link turn on by themselves.
4. Send the agency the "Send this to the agency" table at the bottom of the settings page.
5. Test in a private/incognito window (logged-in staff are skipped): accept the banner, then use Google Tag Assistant
   or Meta's Pixel Helper.

CONVERSION EVENTS (sent to Tag Manager's data layer, GA4/Google Ads and the Meta Pixel)
  Order Pickup click (Square)  begin_checkout   Meta InitiateCheckout
  DoorDash click               order_doordash   Meta OrderDoorDash (custom)
  Phone call tap               contact_call     Meta Contact
  Directions click             get_directions   Meta FindLocation
  Catering request sent        generate_lead    Meta Lead
Data layer variables: sas_action, link_text, link_url.

SQUARE ONLINE STORE
Purchases happen on Square. Add the agency's Google/Meta tags in Square Dashboard > Online > Settings > Tracking tools.
Square runs them only on paid Square Online plans and never on its checkout/payment pages.

CONSENT
- "Ask first" (default): tags load only after Accept. "Notice with opt-out": tags load unless the visitor opts out.
- Google Consent Mode v2 defaults are "denied" and switch to "granted" only with consent (basic mode: no Google or
  Meta request is made before that).
- Global Privacy Control = opt-out; no banner is shown to those visitors.
- Choice is kept in the browser's localStorage for 13 months and asked again if a new service (e.g. Meta) is added.
- Any link to #ad-choices or element with data-sas-ads-choices reopens the banner (the theme footer has one).

DEVELOPER NOTES
- Option: sas_ads_settings. SAS_Ads_Tracking::active() / ::vendors() are used by the theme.
- Event list lives in two places: SAS_Ads_Tracking::actions() and EVENTS in assets/ads.js.
- Saving settings purges LiteSpeed Cache (the privacy page and footer change).
