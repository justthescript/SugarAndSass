SUGAR & SASS WORDPRESS THEME v2.5.0

NEW IN 2.5.0: when the Sugar & Sass Ads & Tracking plugin has an ID entered, the Privacy Policy adds an
"Advertising cookies" section (naming Google and/or Meta), its "last updated" date follows, and the footer shows a
"Cookie choices" link that reopens the cookie banner. Nothing changes while the plugin is off or empty.

NEW IN 2.4.0: Privacy Policy page at /privacy-policy/ (template page-privacy-policy.php). It is published and set in
Settings > Privacy automatically the first time an administrator opens the dashboard after the update. The text is in
the template, not the page editor; update it if forms, tracking or third-party services change.

NEW IN 2.3.1: updates install from GitHub via Dashboard > Updates (see repo README). Requires WordPress 6.1+.

NEW IN 2.3
- Owner photos used across the site (from Media Library, uploads/2026/12) with responsive image sizes:
  hero = Original roll; About = Cinnamon Roll French Toast; Order page = Peppermint Mocha + Pepperoni Pizza;
  Catering = Turtle Cheesecake, Lemon Curd, Cinnamon Roll Waffle; Hours & Location = Apple Cinnamon;
  homepage social box = Cookies and Cream; 404 = Brownie Batter. Swap the file names in the page templates
  (sas_photo('File.jpg', 'alt text')) to change them.
- Monthly flavor list section on Home and Specials, flavor lookbook gallery on Menu
  (requires the Sugar & Sass Monthly Flavors plugin).
- Homepage Square sections are hidden until the Square catalog is connected and fresh,
  so the homepage never shows empty "see the pickup menu" blocks.


Pages: Home, Menu, Specials, Catering & Large Orders, Our Story, Hours & Location, Order Online, FAQ, Privacy Policy and 404.

NEW IN 2.2
- Appearance > Customize > Bakery Details: phone, address, Square pickup URL, DoorDash URL, Instagram, Facebook,
  hours for each day (24-hour "07:00-17:00", blank/"closed" = closed), announcement bar, hero photo, social share image.
  Everything on the site and in Google structured data reads from these settings.
- Store hours on Hours & Location page and footer; "Open now / Closed · opens 7 AM" badge in a top bar
  (calculated in the browser in Central time, so it stays correct behind page caching). Today's row is highlighted.
- Structured data: Bakery (hours, sameAs social, EntryPoint order actions) on Home and Hours & Location;
  Menu + MenuItem (from the Square Bridge cache, only when fresh) on Menu; FAQPage on FAQ.
- Hero/share image now hosted on eatsugarandsass.com instead of a hotlinked DoorDash image.
- "Large Orders" presented as "Catering & Large Orders" and added to main navigation (slug unchanged: /large-orders/).
- Delivery named as DoorDash throughout. Customer-facing copy cleaned up (no integration/WordPress jargon).
- Homepage: catering teaser and social follow block. Specials: social follow block.
- Footer: hours, social links, Privacy Policy link (shows once a Privacy page is set in Settings > Privacy).
- Admin toolbar hidden only for customers/subscribers; editors and admins keep it.
- Removed unused assets/menu.js. Escape key closes the mobile menu.

STILL TO DO BEFORE LAUNCH
- Upload a 1200x630 JPG for "Social share image" for nicer Facebook/text previews (currently the Original roll photo).
- Set holiday hours via the announcement bar when needed.

Requires companion plugins: Square Bridge v1.3.0, Large Order Inquiries v1.2.0, Monthly Flavors v1.0.0.
If an SEO plugin (Yoast, Rank Math, AIOSEO, SEOPress) is active, the theme stops printing its own title/description/OG tags;
the structured data above is still printed. On first activation the theme creates missing pages without overwriting content.
