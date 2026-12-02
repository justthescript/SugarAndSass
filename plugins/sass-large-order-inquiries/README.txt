Sugar & Sass Large Order Inquiries v1.2.0

CHANGES IN 1.2.0: Notification email is no longer hard-coded. After updating, enter it under Large Orders > Settings (an admin reminder shows until saved). Sites that already saved settings in 1.1.0 keep their address.

CHANGES IN 1.1.0: Settings page (Large Orders > Settings) for notification email(s), minimum notice in days, and an optional customer confirmation email (on by default). Clearer message when a visitor submits twice within 90 seconds. Added "Wedding or shower" and "School or team event" occasions.

INSTALL
1. WordPress > Plugins > Add New > Upload Plugin.
2. Upload sass-large-order-inquiries.zip and Activate.
3. The theme's /large-orders/ page automatically renders shortcode [sass_large_order_form].
4. Form submissions are stored privately in WordPress > Large Orders (administrators only).
5. Open a request, choose follow-up status (New, Contacted, Quote Sent, Confirmed, Closed) and click Update.
6. The plugin sends an email notification (set the address under Large Orders > Settings; until saved, the WordPress admin email is used and a reminder shows in admin) via wp_mail(). If wp_mail fails, the inquiry remains saved. Review email status column.

IMPORTANT EMAIL SETUP
WordPress wp_mail() requires working server mail delivery. Configure and test a reputable SMTP/transactional mail plugin with a properly authenticated domain (SPF/DKIM/DMARC). Use a site-owned From address. Do not assume form notifications will arrive until tested. Send a test inquiry and confirm it reaches the notification address (check spam).

PRIVACY / SECURITY
Submissions include customer contact details and are retained in the WordPress database until manually removed. Form includes consent checkbox. Only administrator accounts can view inquiries. Consider a privacy policy describing inquiry storage, purpose, contact method and retention period; decide a regular deletion schedule. Keep WordPress, theme and plugins updated. HTTPS is required. The plugin uses a nonce, honeypot, basic time check and rate limiting. For a high-traffic/public site, add server-side spam protection as needed.

NOTE
This is an inquiry system, not order acceptance or payment. Test on staging, then test delivery, database storage, status editing, and deletion on live hosting.
