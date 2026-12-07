<?php
if (!defined('ABSPATH')) exit;
define('SAS_THEME_VERSION', '2.4.0');
require_once __DIR__ . '/inc/class-sas-github-updater.php';
// Purge LiteSpeed Cache when Bakery Details (hours, links, photos) are saved.
add_action('customize_save_after', function () { do_action('litespeed_purge_all'); });

/* -------------------------------------------------------------------------
 * Setup & assets
 * ---------------------------------------------------------------------- */
function sas_setup() {
	add_theme_support('title-tag');
	add_theme_support('post-thumbnails');
	add_theme_support('custom-logo', ['height' => 180, 'width' => 360, 'flex-height' => true, 'flex-width' => true]);
	add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);
}
add_action('after_setup_theme', 'sas_setup');

function sas_assets() {
	wp_enqueue_style('sugar-sass', get_stylesheet_uri(), [], SAS_THEME_VERSION);
	wp_enqueue_script('sass-theme', get_theme_file_uri('/assets/theme.js'), [], SAS_THEME_VERSION, true);
	wp_localize_script('sass-theme', 'sasHours', ['tz' => sas_timezone(), 'days' => sas_hours_machine()]);
}
add_action('wp_enqueue_scripts', 'sas_assets');

/* -------------------------------------------------------------------------
 * Business details (editable in Appearance > Customize > Bakery Details)
 * ---------------------------------------------------------------------- */
function sas_upload_url($path) { $u = wp_upload_dir(null, false); return trailingslashit($u['baseurl']) . ltrim($path, '/'); }

/**
 * Owner photo from the Media Library (uploaded under 2026/12). Uses the attachment, when found,
 * so WordPress serves responsive sizes; falls back to the plain URL.
 */
function sas_photo($file, $alt, $class = '', $size = 'large', $eager = false) {
	$url = (strpos($file, '://') !== false) ? $file : sas_upload_url('2026/12/' . $file);
	static $ids = null;
	if ($ids === null) { $ids = get_transient('sas_photo_ids'); if (!is_array($ids)) $ids = []; }
	if (!array_key_exists($url, $ids)) { $ids[$url] = (int) attachment_url_to_postid($url); set_transient('sas_photo_ids', $ids, DAY_IN_SECONDS); }
	$attrs = ['alt' => $alt, 'class' => $class, 'decoding' => 'async', 'loading' => $eager ? 'eager' : 'lazy'];
	if ($eager) $attrs['fetchpriority'] = 'high';
	if ($ids[$url]) return wp_get_attachment_image($ids[$url], $size, false, $attrs);
	$html = '<img src="' . esc_url($url) . '"';
	foreach ($attrs as $k => $v) if ($v !== '') $html .= ' ' . $k . '="' . esc_attr($v) . '"';
	return $html . ' width="900" height="900">';
}
add_action('add_attachment', function () { delete_transient('sas_photo_ids'); });
add_action('delete_attachment', function () { delete_transient('sas_photo_ids'); });

/** True when the Square Bridge has a fresh, enabled catalog to show. */
function sas_square_live() {
	if (!class_exists('SAS_Square_Bridge')) return false;
	$s = SAS_Square_Bridge::settings(); $c = get_option(SAS_Square_Bridge::CACHE, []);
	return !empty($s['enabled']) && !empty($c['time']) && time() - $c['time'] <= 3 * HOUR_IN_SECONDS && ($c['location'] ?? '') === ($s['location'] ?? '');
}

/** Monthly flavor list section (Sugar & Sass Monthly Flavors plugin). */
function sas_monthly_flavors($attrs = '') { if (shortcode_exists('sass_monthly_flavors')) { echo do_shortcode('[sass_monthly_flavors ' . $attrs . ']'); return true; } return false; }

function sas_defaults() {
	return [
		'sas_phone'        => '(219) 226-4078',
		'sas_street'       => '186 S West St',
		'sas_city'         => 'Crown Point',
		'sas_region'       => 'IN',
		'sas_zip'          => '46307',
		'sas_pickup_url'   => 'https://sugar-and-sass.square.site/#items',
		'sas_delivery_url' => 'https://sugarandsass46307.com/business/25112723?delivery=true',
		'sas_instagram'    => 'https://www.instagram.com/rolls_n_mugs/',
		'sas_facebook'     => 'https://www.facebook.com/sugarandsass',
		'sas_hero_image'   => sas_upload_url('2026/12/Original.jpg'),
		'sas_share_image'  => sas_upload_url('2026/12/Original.jpg'),
		'sas_announcement' => '',
		'sas_hours_mon'    => '07:00-17:00',
		'sas_hours_tue'    => '07:00-17:00',
		'sas_hours_wed'    => '07:00-17:00',
		'sas_hours_thu'    => '07:00-17:00',
		'sas_hours_fri'    => '07:00-17:00',
		'sas_hours_sat'    => '08:00-16:00',
		'sas_hours_sun'    => '10:00-15:00',
	];
}
function sas_opt($key) {
	$d = sas_defaults();
	$v = get_theme_mod($key, $d[$key] ?? '');
	return is_string($v) ? trim($v) : $v;
}
function sas_phone() { return sas_opt('sas_phone'); }
function sas_tel() { $digits = preg_replace('/\D+/', '', sas_phone()); if (strlen($digits) === 10) $digits = '1' . $digits; return 'tel:+' . $digits; }
function sas_address_line() { return sprintf('%s, %s, %s %s', sas_opt('sas_street'), sas_opt('sas_city'), sas_opt('sas_region'), sas_opt('sas_zip')); }
function sas_address_html() { return esc_html(sas_opt('sas_street')) . '<br>' . esc_html(sprintf('%s, %s %s', sas_opt('sas_city'), sas_opt('sas_region'), sas_opt('sas_zip'))); }
function sas_maps_url() { return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode('Sugar & Sass ' . sas_address_line()); }
function sas_map_embed_url() { return 'https://www.google.com/maps?output=embed&z=16&q=' . rawurlencode('Sugar & Sass, ' . sas_address_line()); }
function sas_timezone() { $tz = wp_timezone_string(); return (strpos($tz, '/') !== false) ? $tz : 'America/Chicago'; }

function sas_pickup_url() {
	$url = sas_opt('sas_pickup_url');
	if (!$url && class_exists('SAS_Square_Bridge')) $url = SAS_Square_Bridge::pickup();
	return $url ?: 'https://sugar-and-sass.square.site/#items';
}
function sas_delivery_url() { return sas_opt('sas_delivery_url'); }
function sas_logo_url() { $id = get_theme_mod('custom_logo'); $url = $id ? wp_get_attachment_image_url($id, 'full') : false; return $url ?: 'https://eatsugarandsass.com/wp-content/uploads/2026/11/Sugarsass-logo.avif'; }
function sas_hero_url() { return sas_opt('sas_hero_image'); }
function sas_share_url() { return sas_opt('sas_share_image') ?: sas_hero_url(); }
function sas_social() { return array_filter(['Instagram' => sas_opt('sas_instagram'), 'Facebook' => sas_opt('sas_facebook')]); }

/* Hours ---------------------------------------------------------------- */
function sas_days() { return ['mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday']; }
/** Parse "07:00-17:00" (or "closed"/blank) into [open, close] or null. */
function sas_parse_hours($raw) {
	if (!preg_match('/^\s*(\d{1,2}):(\d{2})\s*-\s*(\d{1,2}):(\d{2})\s*$/', (string) $raw, $m)) return null;
	$o = sprintf('%02d:%02d', $m[1], $m[2]); $c = sprintf('%02d:%02d', $m[3], $m[4]);
	return ($o < $c && (int) $m[1] < 24 && (int) $m[3] < 24) ? [$o, $c] : null;
}
function sas_hours_machine() { $out = []; foreach (sas_days() as $k => $label) $out[$k] = sas_parse_hours(sas_opt('sas_hours_' . $k)); return $out; }
function sas_time_label($hhmm) { $t = DateTime::createFromFormat('H:i', $hhmm); return $t ? $t->format('g:i A') : $hhmm; }
function sas_hours_label($k) { $h = sas_hours_machine()[$k] ?? null; return $h ? sas_time_label($h[0]) . ' – ' . sas_time_label($h[1]) : 'Closed'; }
function sas_hours_table($class = 'hours') {
	echo '<table class="' . esc_attr($class) . '"><caption class="screen-reader-text">Store hours</caption><tbody>';
	foreach (sas_days() as $k => $label) printf('<tr data-day="%s"><th scope="row">%s</th><td>%s</td></tr>', esc_attr($k), esc_html($label), esc_html(sas_hours_label($k)));
	echo '</tbody></table>';
}
function sas_open_daily() { return count(array_filter(sas_hours_machine())) === 7; }
function sas_open_status() { echo '<span class="open-status" data-open-status hidden></span>'; }

/* Customizer ----------------------------------------------------------- */
function sas_customize($wp) {
	$wp->add_section('sas_details', ['title' => 'Bakery Details', 'priority' => 30, 'description' => 'Contact info, ordering links, hours and photos used across the site and in Google structured data.']);
	$text = [
		'sas_phone' => 'Phone', 'sas_street' => 'Street address', 'sas_city' => 'City', 'sas_region' => 'State', 'sas_zip' => 'ZIP',
		'sas_announcement' => 'Announcement bar (leave blank to hide)',
	];
	$urls = ['sas_pickup_url' => 'Square pickup ordering URL', 'sas_delivery_url' => 'DoorDash delivery URL', 'sas_instagram' => 'Instagram URL', 'sas_facebook' => 'Facebook URL'];
	$d = sas_defaults();
	foreach ($text as $k => $label) { $wp->add_setting($k, ['default' => $d[$k], 'sanitize_callback' => 'sanitize_text_field']); $wp->add_control($k, ['label' => $label, 'section' => 'sas_details', 'type' => 'text']); }
	foreach ($urls as $k => $label) { $wp->add_setting($k, ['default' => $d[$k], 'sanitize_callback' => 'esc_url_raw']); $wp->add_control($k, ['label' => $label, 'section' => 'sas_details', 'type' => 'url']); }
	foreach (sas_days() as $k => $label) {
		$wp->add_setting('sas_hours_' . $k, ['default' => $d['sas_hours_' . $k], 'sanitize_callback' => 'sas_sanitize_hours']);
		$wp->add_control('sas_hours_' . $k, ['label' => $label . ' hours', 'description' => '24-hour format, e.g. 07:00-17:00. Leave blank or type "closed" for closed.', 'section' => 'sas_details', 'type' => 'text']);
	}
	foreach (['sas_hero_image' => 'Homepage hero photo', 'sas_share_image' => 'Social share image (ideally 1200×630 JPG)'] as $k => $label) {
		$wp->add_setting($k, ['default' => $d[$k], 'sanitize_callback' => 'esc_url_raw']);
		$wp->add_control(new WP_Customize_Image_Control($wp, $k, ['label' => $label, 'section' => 'sas_details']));
	}
}
add_action('customize_register', 'sas_customize');
function sas_sanitize_hours($v) { $v = sanitize_text_field($v); return sas_parse_hours($v) ? $v : 'closed'; }

/* -------------------------------------------------------------------------
 * Navigation helpers & buttons
 * ---------------------------------------------------------------------- */
function sas_page_url($slug) { if ($slug === 'home') return home_url('/'); $page = get_page_by_path($slug); return $page ? get_permalink($page) : home_url('/' . trim($slug, '/') . '/'); }
function sas_is_current($slug) { return $slug === 'home' ? is_front_page() : is_page($slug); }
function sas_button($type = 'pickup', $class = 'btn', $label = '') {
	$pickup = $type === 'pickup';
	$url = $pickup ? sas_pickup_url() : sas_delivery_url();
	if (!$url) return;
	$label = $label ?: ($pickup ? 'Order Pickup' : 'Delivery on DoorDash');
	printf('<a class="%s" href="%s"%s>%s</a>', esc_attr($class), esc_url($url), $pickup ? '' : ' target="_blank" rel="noopener"', esc_html($label));
}
function sas_order_buttons() { echo '<div class="actions order-actions">'; sas_button('pickup', 'btn', 'Order Pickup'); sas_button('delivery', 'btn alt', 'Delivery on DoorDash'); echo '</div>'; }
function sas_square_menu_section($attrs = '') {
	if (shortcode_exists('sass_square_menu')) echo do_shortcode('[sass_square_menu ' . $attrs . ']');
	else echo '<div class="empty-state"><p>See everything that’s fresh today on our pickup menu.</p><a class="btn" href="' . esc_url(sas_pickup_url()) . '">View Pickup Menu</a></div>';
}
function sas_social_links($class = 'social-links') {
	$s = sas_social(); if (!$s) return;
	echo '<div class="' . esc_attr($class) . '">';
	foreach ($s as $name => $url) printf('<a href="%s" target="_blank" rel="noopener me">%s</a>', esc_url($url), esc_html($name));
	echo '</div>';
}

/* -------------------------------------------------------------------------
 * SEO metadata (skipped when a recognized SEO plugin is active)
 * ---------------------------------------------------------------------- */
function sas_meta_map() {
	return [
		'home'         => ['Bakery & Cinnamon Rolls in Crown Point, IN | Sugar & Sass', 'Sugar & Sass is a Crown Point, Indiana bakery for creative cinnamon rolls, breakfast pastries and seasonal treats. Order pickup online or get DoorDash delivery.'],
		'menu'         => ['Cinnamon Rolls & Bakery Menu | Sugar & Sass Crown Point', 'See the Sugar & Sass bakery menu in Crown Point, IN: cinnamon rolls, breakfast favorites and seasonal treats, with prices and online pickup ordering.'],
		'about'        => ['Our Story | Sugar & Sass Bakery in Crown Point, IN', 'Meet the people behind Sugar & Sass, the Crown Point bakery known for creative cinnamon rolls and a little extra sass.'],
		'specials'     => ['This Month’s Cinnamon Roll Flavors | Sugar & Sass Crown Point', 'See this month’s cinnamon roll flavor list at Sugar & Sass in Crown Point, Indiana, plus seasonal specials. Flavors change monthly, so order ahead before they sell out.'],
		'visit'        => ['Hours & Location | Sugar & Sass Bakery, Crown Point IN', 'Visit Sugar & Sass at 186 S West St, Crown Point, IN 46307. Open 7 days: store hours, directions, phone and online ordering.'],
		'order'        => ['Order Pickup or DoorDash Delivery | Sugar & Sass Crown Point', 'Order Sugar & Sass bakery treats in Crown Point, Indiana. Order ahead for pickup through Square or get delivery through DoorDash.'],
		'faq'          => ['Bakery FAQ | Sugar & Sass Crown Point', 'Answers about Sugar & Sass hours, pickup orders, DoorDash delivery, seasonal flavors and catering in Crown Point, Indiana.'],
		'privacy-policy' => ['Privacy Policy | Sugar & Sass Crown Point', 'How Sugar & Sass handles information from catering requests, website visits, online ordering and the embedded map.'],
		'large-orders' => ['Catering & Large Bakery Orders | Sugar & Sass Crown Point', 'Cinnamon rolls and bakery treats for offices, parties and holiday gatherings in Crown Point and Northwest Indiana. Request a catering quote online.'],
	];
}
function sas_current_key() { if (is_front_page()) return 'home'; if (is_page()) return get_post_field('post_name', get_queried_object_id()); return ''; }
function sas_seo_active() { return defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION') || class_exists('AIOSEO\\Plugin\\AIOSEO') || defined('SEOPRESS_VERSION'); }
add_filter('pre_get_document_title', function ($title) { if (sas_seo_active()) return $title; $d = sas_meta_map(); $k = sas_current_key(); return $d[$k][0] ?? $title; }, 20);
function sas_head() {
	if (sas_seo_active()) return;
	$d = sas_meta_map(); $k = sas_current_key(); if (!isset($d[$k])) return;
	$url = $k === 'home' ? home_url('/') : sas_page_url($k);
	[$title, $desc] = $d[$k];
	echo '<meta name="description" content="' . esc_attr($desc) . '">' . "\n";
	echo '<meta property="og:type" content="website"><meta property="og:site_name" content="Sugar &amp; Sass"><meta property="og:locale" content="en_US">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr($title) . '"><meta property="og:description" content="' . esc_attr($desc) . '">' . "\n";
	echo '<meta property="og:url" content="' . esc_url($url) . '">' . "\n";
	echo '<meta property="og:image" content="' . esc_url(sas_share_url()) . '">' . "\n";
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
}
add_action('wp_head', 'sas_head', 2);
function sas_preload_hero() { if (is_front_page() && sas_hero_url()) echo '<link rel="preload" as="image" href="' . esc_url(sas_hero_url()) . '" fetchpriority="high">' . "\n"; }

/* -------------------------------------------------------------------------
 * Structured data
 * ---------------------------------------------------------------------- */
function sas_opening_hours_spec() {
	$map = ['mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday'];
	$groups = [];
	foreach (sas_hours_machine() as $k => $h) { if (!$h) continue; $groups[$h[0] . '|' . $h[1]][] = $map[$k]; }
	$out = [];
	foreach ($groups as $key => $days) { [$o, $c] = explode('|', $key); $out[] = ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => $days, 'opens' => $o, 'closes' => $c]; }
	return $out;
}
function sas_business_schema() {
	$data = [
		'@type' => 'Bakery', '@id' => home_url('/#bakery'), 'name' => 'Sugar & Sass', 'url' => home_url('/'),
		'image' => array_values(array_unique(array_filter([sas_hero_url(), sas_share_url()]))), 'logo' => sas_logo_url(),
		'telephone' => str_replace('tel:', '', sas_tel()),
		'address' => ['@type' => 'PostalAddress', 'streetAddress' => sas_opt('sas_street'), 'addressLocality' => sas_opt('sas_city'), 'addressRegion' => sas_opt('sas_region'), 'postalCode' => sas_opt('sas_zip'), 'addressCountry' => 'US'],
		'openingHoursSpecification' => sas_opening_hours_spec(),
		'servesCuisine' => ['Bakery', 'Cinnamon rolls', 'Pastries'],
		'hasMenu' => sas_page_url('menu'),
		'sameAs' => array_values(sas_social()),
		'potentialAction' => [],
	];
	foreach ([sas_pickup_url(), sas_delivery_url()] as $target) if ($target) $data['potentialAction'][] = ['@type' => 'OrderAction', 'target' => ['@type' => 'EntryPoint', 'urlTemplate' => $target, 'actionPlatform' => ['http://schema.org/DesktopWebPlatform', 'http://schema.org/MobileWebPlatform']]];
	return array_filter($data, function ($v) { return $v !== [] && $v !== ''; });
}
/** Menu items from the Square Bridge cache, only when the public menu is enabled and fresh. */
function sas_menu_schema() {
	if (!class_exists('SAS_Square_Bridge')) return null;
	$s = SAS_Square_Bridge::settings(); $c = get_option(SAS_Square_Bridge::CACHE, []);
	if (empty($s['enabled']) || !empty($s['sandbox']) || empty($c['time']) || time() - $c['time'] > 3600 || ($c['location'] ?? '') !== $s['location']) return null;
	$items = [];
	foreach ($c['rows'] ?? [] as $r) {
		if (!SAS_Square_Bridge::included($r, $s)) continue;
		$item = ['@type' => 'MenuItem', 'name' => $r['name']];
		if (!empty($r['desc'])) $item['description'] = wp_trim_words($r['desc'], 40, '…');
		if (!empty($r['image'])) $item['image'] = $r['image'];
		if (!empty($r['price']) && preg_match('/^\$([\d,]+\.\d{2})$/', $r['price'], $m)) $item['offers'] = ['@type' => 'Offer', 'price' => str_replace(',', '', $m[1]), 'priceCurrency' => 'USD'];
		$items[] = $item;
		if (count($items) >= 60) break;
	}
	return $items ? ['@type' => 'Menu', '@id' => sas_page_url('menu') . '#menu', 'name' => 'Sugar & Sass Bakery Menu', 'url' => sas_page_url('menu'), 'hasMenuItem' => $items] : null;
}
function sas_faq_items() {
	return [
		['Where is Sugar & Sass located?', 'Sugar & Sass is at ' . sas_address_line() . ', in Crown Point, Indiana.'],
		['What are your hours?', implode('; ', array_map(function ($k, $label) { return $label . ' ' . sas_hours_label($k); }, array_keys(sas_days()), sas_days())) . '.'],
		['Can I order online for pickup?', 'Yes. Order ahead on our Square pickup menu, pay online and choose an available pickup time.'],
		['Do you offer delivery?', 'Yes. Sugar & Sass delivers through DoorDash. Enter your address on our DoorDash page to see if delivery is available where you are.'],
		['Are seasonal flavors always available?', 'Seasonal and specialty flavors rotate and can sell out, so check the pickup menu or order ahead to make sure you get yours.'],
		['Do you do catering or large orders?', 'Yes. Tell us about your office breakfast, party or holiday gathering using the catering inquiry form, and we will follow up to confirm details, pricing and timing.'],
		['How can I find out about new flavors?', 'Follow Sugar & Sass on Instagram and Facebook, where new and seasonal flavors are announced first.'],
	];
}
function sas_schema() {
	$graph = [];
	if (is_front_page() || is_page('visit')) $graph[] = sas_business_schema();
	if (is_page('menu') && ($menu = sas_menu_schema())) $graph[] = $menu;
	if (is_page('faq')) {
		$graph[] = ['@type' => 'FAQPage', 'mainEntity' => array_map(function ($q) { return ['@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q[1]]]; }, sas_faq_items())];
	}
	if (!$graph) return;
	echo '<script type="application/ld+json">' . wp_json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>' . "\n";
}
add_action('wp_head', 'sas_schema', 25);

/* -------------------------------------------------------------------------
 * Misc
 * ---------------------------------------------------------------------- */
// Hide the toolbar for customers and subscribers only; site editors keep it.
add_filter('show_admin_bar', function ($show) { return $show && current_user_can('edit_posts'); });

// Create necessary public pages on first activation, without overwriting existing content.
function sas_create_pages() {
	$pages = ['menu' => 'Menu', 'about' => 'Our Story', 'specials' => 'Specials', 'visit' => 'Hours & Location', 'order' => 'Order Online', 'faq' => 'FAQ', 'large-orders' => 'Catering & Large Orders'];
	foreach ($pages as $slug => $title) { if (!get_page_by_path($slug)) wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_content' => '']); }
	if (!get_option('sas_homepage_set') && (get_option('show_on_front') !== 'page' || !get_option('page_on_front'))) {
		$front = get_page_by_path('home');
		$id = $front ? $front->ID : wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Home', 'post_name' => 'home']);
		if ($id && !is_wp_error($id)) { update_option('show_on_front', 'page'); update_option('page_on_front', $id); update_option('sas_homepage_set', 1); }
	}
}
add_action('after_switch_theme', 'sas_create_pages');

// Privacy Policy: publish it at /privacy-policy/ and register it in Settings > Privacy (runs once, also after a theme update).
// Reuses WordPress's own Privacy Policy draft when there is one. The text comes from page-privacy-policy.php.
function sas_setup_privacy_page() {
	if (get_option('sas_privacy_page_v1') || !current_user_can('manage_options')) return;
	$id = (int) get_option('wp_page_for_privacy_policy');
	$page = $id ? get_post($id) : null;
	if (!$page || $page->post_type !== 'page' || $page->post_status === 'trash') $page = get_page_by_path('privacy-policy');
	if ($page && $page->post_status === 'trash') $page = null;
	$id = $page ? wp_update_post(['ID' => $page->ID, 'post_status' => 'publish', 'post_name' => 'privacy-policy', 'post_title' => 'Privacy Policy'])
		: wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Privacy Policy', 'post_name' => 'privacy-policy', 'post_content' => '']);
	if (!$id || is_wp_error($id)) return;
	update_option('wp_page_for_privacy_policy', (int) $id);
	update_option('sas_privacy_page_v1', 1);
}
add_action('admin_init', 'sas_setup_privacy_page');
add_action('after_switch_theme', 'sas_setup_privacy_page');
// Use the theme's privacy template for whichever page is set as the Privacy Policy, even if its address changes.
add_filter('page_template', function ($template) {
	$pid = (int) get_option('wp_page_for_privacy_policy');
	return ($pid && get_queried_object_id() === $pid) ? get_theme_file_path('page-privacy-policy.php') : $template;
});
