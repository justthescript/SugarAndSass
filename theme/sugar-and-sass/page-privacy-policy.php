<?php
/* Privacy Policy (/privacy-policy/). Written for what this site actually does; update it if forms, tracking or services change. */
get_header();
$sas_insights = class_exists('SAS_Insights');
$sas_retention = $sas_insights ? max(30, (int) (SAS_Insights::settings()['retention_days'] ?? 400)) : 400;
$sas_ads = class_exists('SAS_Ads_Tracking') && SAS_Ads_Tracking::active();
$sas_ad_vendors = $sas_ads ? SAS_Ads_Tracking::vendors() : [];
$sas_ad_names = implode(' and ', array_filter([!empty($sas_ad_vendors['google']) ? '<strong>Google</strong> (Google Ads, Google Analytics and Google Tag Manager)' : '', !empty($sas_ad_vendors['meta']) ? '<strong>Meta</strong> (Facebook and Instagram)' : '']));
?>
<main id="main-content">
<section class="pagehead"><span class="eyebrow">Privacy Policy</span><h1>How we handle your information.</h1><p>Last updated <?php $sas_since = $sas_ads ? (string) get_option('sas_ads_since') : ''; echo esc_html(wp_date('F j, Y', strtotime(max('2026-12-07', $sas_since ?: '2026-12-07') . ' 12:00:00'))); ?>.</p></section>
<section class="wrap section compact privacy-policy">
  <p>Sugar &amp; Sass (“we,” “us”) is a bakery at <?php echo esc_html(sas_address_line()); ?>. This policy explains what information we collect through eatsugarandsass.com, how we use it, and the choices you have. We keep it simple: we collect only what we need to run the bakery and answer your requests, and we never sell your information.</p>

  <h2>Information you give us</h2>
  <p><strong>Catering &amp; large order requests.</strong> When you send a request on our <a class="text-link" href="<?php echo esc_url(sas_page_url('large-orders')); ?>">Catering &amp; Large Orders</a> page, we collect your name, email address, phone number, and the details of your request (such as pickup date, quantity, and occasion). We use this only to respond to you, prepare a quote, and plan your order. Your request is saved in our private website records, which only the bakery’s administrators can see, and is emailed to our staff. We may also email you a confirmation that we received it.</p>
  <p>Please don’t include payment card details or sensitive medical information in the form. If you tell us about allergies, we use that only to help with your order.</p>
  <p><strong>Calls, messages and emails.</strong> If you contact us by phone, email or social media, we use what you share to reply and help with your order.</p>

  <?php if ($sas_insights) : ?>
  <h2>Website visit statistics</h2>
  <p>We count visits to this website and to our online ordering store so we can see which pages, links and menu items people use. <strong>We do not use cookies for this.</strong></p>
  <ul class="check-list">
    <li>Your IP address and browser details are combined with a secret code that changes every day and turned into a one-way code, so we can count unique visitors per day without knowing who you are or following you from one day to the next. Your IP address itself is not stored.</li>
    <li>We record the page you visited, the website that sent you, campaign tags in the link, your device type (mobile, tablet or desktop), and clicks on ordering, phone and directions links.</li>
    <li>A short random ID is kept in your browser tab’s session storage while the tab is open, so a visit isn’t counted twice. It is erased when you close the tab.</li>
    <li>If your browser sends a Do Not Track or Global Privacy Control signal, we don’t record your visit.</li>
    <li>Visit statistics are deleted after <?php echo (int) $sas_retention; ?> days.</li>
  </ul>
  <?php endif; ?>

  <?php if ($sas_ads) : ?>
  <h2>Advertising cookies</h2>
  <p>We advertise online, and with your permission we use tools from <?php echo $sas_ad_names; ?> to see which ads bring people to the bakery and to show our ads to people likely to be interested.</p>
  <ul class="check-list">
    <li>These tools set cookies and receive your IP address, browser and device details, the pages you visit here, and actions such as clicking to order, call, get directions or send a catering request. They don’t receive what you type into our forms.</li>
    <li>They may combine this with information they already have about you, such as your Google or Facebook account, under their own privacy policies. This can be considered “targeted advertising.”</li>
    <li>You choose in the cookie banner, and you can change your choice any time with the <a class="text-link" href="#ad-choices" data-sas-ads-choices>Cookie choices</a> link at the bottom of every page.</li>
    <li>If your browser sends a Global Privacy Control signal, we treat it as an opt-out and don’t load these tools.</li>
  </ul>
  <?php endif; ?>

  <h2>Ordering, payment and delivery</h2>
  <p>We don’t take payments on this website. Online pickup orders are placed and paid for through <strong>Square</strong>, our point-of-sale and online ordering provider, and delivery is ordered through <strong>DoorDash</strong>. When you use them, they collect and process your order, contact and payment details under their own privacy policies. Square shares order details with us so we can make your order. Our website reports use order totals and items only; we don’t copy customer names, emails, phone numbers or addresses from Square into this website.</p>

  <h2>Maps, social media and other sites</h2>
  <p>Our Hours &amp; Location page shows an embedded <strong>Google Maps</strong> map. When that map loads, Google receives your IP address and may set cookies, under Google’s privacy policy. Our links to Instagram, Facebook, Square, DoorDash and Google Maps take you to those services, which have their own privacy practices. We aren’t responsible for how other websites handle your information.</p>

  <h2>How we use and share information</h2>
  <p>We use your information to answer your questions, prepare quotes and orders, run and improve the bakery and this website, and keep the website secure. We don’t sell or rent your personal information<?php echo $sas_ads ? '. Apart from the advertising cookies described above, which you control, we don’t share it for advertising' : ', and we don’t share it for advertising'; ?>. We share it only with the service providers that help us operate (such as our website host, email delivery, Square and DoorDash), or when the law requires it.</p>

  <h2>How long we keep it</h2>
  <p>We keep catering requests only as long as we need them to respond to you, fulfill your order, and keep reasonable business records, and then we delete them. You can ask us to delete your request sooner at any time.</p>

  <h2>Your choices</h2>
  <ul class="check-list">
    <li>Ask us what information we have about you, or ask us to correct or delete it.</li>
    <li>Turn on Do Not Track or Global Privacy Control in your browser to stop visit statistics.</li>
    <?php if ($sas_ads) : ?><li>Opt out of advertising cookies with the <a class="text-link" href="#ad-choices" data-sas-ads-choices>Cookie choices</a> link, or turn on Global Privacy Control in your browser.</li><?php endif; ?>
    <li>Block or delete cookies in your browser settings. This website works without them.</li>
  </ul>
  <p>To make a request, call us at <a class="text-link" href="<?php echo esc_attr(sas_tel()); ?>"><?php echo esc_html(sas_phone()); ?></a> or stop by the bakery.</p>

  <h2>Children</h2>
  <p>This website is meant for adults placing bakery orders. We don’t knowingly collect personal information from children under 13. If you believe a child has sent us information, contact us and we’ll delete it.</p>

  <h2>Security</h2>
  <p>This website uses HTTPS encryption, and catering requests are visible only to the bakery’s administrators. No website is perfectly secure, but we take reasonable steps to protect your information.</p>

  <h2>Changes to this policy</h2>
  <p>If we change how we handle information, we’ll update this page and the date at the top.</p>

  <h2>Contact us</h2>
  <address>Sugar &amp; Sass<br><?php echo sas_address_html(); ?><br><a class="text-link" href="<?php echo esc_attr(sas_tel()); ?>"><?php echo esc_html(sas_phone()); ?></a></address>
</section>
</main><?php get_footer(); ?>
