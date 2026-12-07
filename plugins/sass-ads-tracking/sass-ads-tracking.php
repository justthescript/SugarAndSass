<?php
/**
 * Plugin Name: Sugar & Sass Ads & Tracking
 * Description: Paste-in IDs for Google Tag Manager, Google Analytics 4, Google Ads and the Meta (Facebook) Pixel, conversion events for order, DoorDash, call, directions and catering-request actions, and a cookie consent banner (Google Consent Mode v2). Nothing loads until an ID is entered.
 * Version: 1.0.0
 * Author: OmniScripts, Inc.
 * Requires at least: 6.1
 * Requires PHP: 7.4
 * Update URI: https://github.com/justthescript/SugarAndSass
 * Text Domain: sass-ads-tracking
 */
if (!defined('ABSPATH')) exit;
require_once __DIR__ . '/inc/class-sas-github-updater.php';

final class SAS_Ads_Tracking {
	const VERSION = '1.0.0';
	const OPT = 'sas_ads_settings';
	const PAGE = 'sas-ads-tracking';

	/**
	 * Conversion actions the site reports. key => [label, GA4 / GTM event name, Meta event, Meta standard event?, when it fires].
	 * Keep in sync with EVENTS in assets/ads.js.
	 */
	static function actions() {
		return [
			'pickup'     => ['Order Pickup click (Square)', 'begin_checkout', 'InitiateCheckout', true, 'A visitor clicks any Order Pickup / Square online store link.'],
			'delivery'   => ['DoorDash click', 'order_doordash', 'OrderDoorDash', false, 'A visitor clicks any DoorDash delivery link.'],
			'call'       => ['Phone call tap', 'contact_call', 'Contact', true, 'A visitor taps the bakery phone number.'],
			'directions' => ['Directions click', 'get_directions', 'FindLocation', true, 'A visitor clicks a Google Maps directions link.'],
			'lead'       => ['Catering request sent', 'generate_lead', 'Lead', true, 'A visitor successfully sends the Catering & Large Orders form.'],
		];
	}

	static function init() {
		add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue'], 1);
		add_action('admin_init', [__CLASS__, 'register']);
		add_action('admin_init', [__CLASS__, 'privacy_text']);
		add_action('admin_menu', [__CLASS__, 'menu']);
		add_filter('plugin_action_links_' . plugin_basename(__FILE__), function ($links) {
			array_unshift($links, '<a href="' . esc_url(admin_url('options-general.php?page=' . self::PAGE)) . '">Settings</a>');
			return $links;
		});
	}

	/* ------------------------------------------------------------ settings */

	static function defaults() {
		$d = ['gtm' => '', 'ga4' => '', 'gads' => '', 'pixel' => '', 'consent' => 'ask', 'exclude_staff' => 1];
		foreach (array_keys(self::actions()) as $k) $d['label_' . $k] = '';
		return $d;
	}

	static function settings() { return wp_parse_args(get_option(self::OPT, []), self::defaults()); }

	/** Which ad/analytics services are switched on (an ID is entered). */
	static function vendors() {
		$s = self::settings();
		return ['google' => (bool) ($s['gtm'] || $s['ga4'] || $s['gads']), 'meta' => (bool) $s['pixel']];
	}

	/** True when at least one tracking ID is entered. The theme uses this for the privacy policy + footer link. */
	static function active() { return in_array(true, self::vendors(), true); }

	/** Formats we accept, so a typo can't break the page. */
	static function patterns() {
		return [
			'gtm'   => ['/^GTM-[A-Z0-9]{4,12}$/', 'GTM-XXXXXXX'],
			'ga4'   => ['/^G-[A-Z0-9]{4,15}$/', 'G-XXXXXXXXXX'],
			'gads'  => ['/^AW-\d{6,15}$/', 'AW-123456789'],
			'pixel' => ['/^\d{10,20}$/', '1234567890123456'],
		];
	}

	static function register() {
		register_setting(self::PAGE, self::OPT, ['type' => 'array', 'sanitize_callback' => [__CLASS__, 'sanitize'], 'default' => self::defaults()]);
	}

	static function sanitize($in) {
		$in = is_array($in) ? wp_unslash($in) : [];
		$old = self::settings();
		$out = self::defaults();
		$names = ['gtm' => 'Google Tag Manager ID', 'ga4' => 'Google Analytics 4 ID', 'gads' => 'Google Ads conversion ID', 'pixel' => 'Meta Pixel ID'];
		foreach (self::patterns() as $k => [$re, $example]) {
			$v = strtoupper(preg_replace('/\s+/', '', (string) ($in[$k] ?? '')));
			if ($k === 'gads' && preg_match('/^\d{6,15}$/', $v)) $v = 'AW-' . $v; // agencies often send just the number
			if ($v === '' || preg_match($re, $v)) { $out[$k] = $v; continue; }
			$out[$k] = $old[$k];
			add_settings_error(self::OPT, 'bad_' . $k, sprintf('%s "%s" doesn\'t look right (expected something like %s). The previous value was kept.', $names[$k], esc_html($v), $example));
		}
		foreach (array_keys(self::actions()) as $k) {
			$v = trim((string) ($in['label_' . $k] ?? ''));
			if (strpos($v, '/') !== false) $v = substr($v, strrpos($v, '/') + 1); // accept "AW-123/abcDEF" pasted whole
			if ($v === '' || preg_match('/^[A-Za-z0-9_-]{4,40}$/', $v)) { $out['label_' . $k] = $v; continue; }
			$out['label_' . $k] = $old['label_' . $k];
			add_settings_error(self::OPT, 'bad_label_' . $k, sprintf('The Google Ads label for "%s" doesn\'t look right. The previous value was kept.', self::actions()[$k][0]));
		}
		$out['consent'] = ($in['consent'] ?? '') === 'notice' ? 'notice' : 'ask';
		$out['exclude_staff'] = empty($in['exclude_staff']) ? 0 : 1;
		// The theme's Privacy Policy shows this as its "last updated" date once ads are on.
		if (($out['gtm'] || $out['ga4'] || $out['gads'] || $out['pixel']) && !get_option('sas_ads_since')) update_option('sas_ads_since', wp_date('Y-m-d'), false);
		do_action('litespeed_purge_all'); // privacy page + footer link depend on these settings
		return $out;
	}

	/* ------------------------------------------------------------ front end */

	static function skip() {
		if (is_admin() || is_preview() || is_customize_preview() || !self::active()) return true;
		return !empty(self::settings()['exclude_staff']) && is_user_logged_in() && current_user_can('edit_posts');
	}

	static function host($url) { $h = $url ? wp_parse_url($url, PHP_URL_HOST) : ''; return $h ? preg_replace('/^www\./', '', strtolower($h)) : ''; }

	static function enqueue() {
		if (self::skip()) return;
		$s = self::settings();
		$pickup = [function_exists('sas_pickup_url') ? self::host(sas_pickup_url()) : '', 'square.site'];
		if (class_exists('SAS_Square_Bridge')) $pickup[] = self::host(SAS_Square_Bridge::settings()['pickup'] ?? '');
		$labels = [];
		foreach (array_keys(self::actions()) as $k) if ($s['label_' . $k]) $labels[$k] = $s['label_' . $k];
		$privacy = function_exists('get_privacy_policy_url') ? get_privacy_policy_url() : '';
		$cfg = [
			'gtm'     => $s['gtm'],
			'ga4'     => $s['ga4'],
			'gads'    => $s['gads'],
			'labels'  => (object) $labels,
			'pixel'   => $s['pixel'],
			'mode'    => $s['consent'],
			// Visitors are asked again when the set of services changes (e.g. the agency adds Meta later).
			'cv'      => substr(md5(implode(',', array_keys(array_filter(self::vendors())))), 0, 8),
			'pickup'  => array_values(array_unique(array_filter($pickup))),
			'delivery'=> array_values(array_unique(array_filter([function_exists('sas_delivery_url') ? self::host(sas_delivery_url()) : '', 'doordash.com']))),
			'leadPath'=> wp_parse_url(home_url('/large-orders/'), PHP_URL_PATH),
			'privacy' => $privacy,
			'names'   => implode(' and ', array_keys(array_filter(['Google' => self::vendors()['google'], 'Meta' => self::vendors()['meta']]))),
		];
		wp_enqueue_style('sass-ads-tracking', plugins_url('assets/ads.css', __FILE__), [], self::VERSION);
		wp_enqueue_script('sass-ads-tracking', plugins_url('assets/ads.js', __FILE__), [], self::VERSION, ['in_footer' => false]);
		wp_add_inline_script('sass-ads-tracking', 'window.sasAds=' . wp_json_encode($cfg) . ';', 'before');
	}

	/* ------------------------------------------------------------ privacy */

	static function privacy_text() {
		if (!function_exists('wp_add_privacy_policy_content')) return;
		wp_add_privacy_policy_content('Sugar & Sass Ads & Tracking', wp_kses_post(
			'<p>When advertising tags are turned on, this site can use Google (Tag Manager, Analytics, Ads) and/or Meta (Facebook/Instagram) tags to measure '
			. 'and improve our ads. These services set cookies and receive your IP address, browser details, the pages you visit and actions such as clicking to order, '
			. 'call or get directions. Visitors choose in a cookie banner and can change their choice any time from the "Cookie choices" link in the footer. '
			. 'A Global Privacy Control signal is treated as an opt-out. The theme\'s Privacy Policy page adds this section automatically.</p>'
		));
	}

	/* ------------------------------------------------------------ admin */

	static function menu() {
		add_options_page('Ads & Tracking', 'Ads & Tracking', 'manage_options', self::PAGE, [__CLASS__, 'page']);
	}

	static function field($name, $value, $placeholder, $help = '') {
		printf('<input type="text" class="regular-text code" name="%s[%s]" value="%s" placeholder="%s" autocomplete="off" spellcheck="false">',
			esc_attr(self::OPT), esc_attr($name), esc_attr($value), esc_attr($placeholder));
		if ($help) echo '<p class="description">' . wp_kses_post($help) . '</p>';
	}

	static function page() {
		if (!current_user_can('manage_options')) return;
		$s = self::settings();
		$v = self::vendors();
		$live = [];
		if ($s['gtm']) $live[] = 'Google Tag Manager <code>' . esc_html($s['gtm']) . '</code>';
		if ($s['ga4']) $live[] = 'Google Analytics 4 <code>' . esc_html($s['ga4']) . '</code>';
		if ($s['gads']) $live[] = 'Google Ads <code>' . esc_html($s['gads']) . '</code>';
		if ($s['pixel']) $live[] = 'Meta Pixel <code>' . esc_html($s['pixel']) . '</code>';
		?>
		<div class="wrap">
		<h1>Ads &amp; Tracking</h1>
		<p>Paste in the IDs your ad agency sends. Nothing is added to the website until at least one ID is entered.
		The easiest setup is <strong>only a Google Tag Manager ID</strong>: the agency then manages Google Ads, Analytics and the Meta Pixel inside their Tag Manager account without needing changes here.</p>
		<?php settings_errors(self::OPT); ?>

		<div class="notice <?php echo $live ? 'notice-success' : 'notice-info'; ?> inline"><p>
			<?php if ($live) : ?><strong>Live on the website:</strong> <?php echo implode(' &middot; ', $live); ?>.
				Visitors see a cookie banner<?php echo $s['consent'] === 'ask' ? ' and these load only after they click Accept' : ' and these load unless they opt out'; ?>.
				<?php if (!empty($s['exclude_staff'])) echo 'You are logged in, so they don\'t load for you; test in a private/incognito window.'; ?>
			<?php else : ?><strong>Off.</strong> No ad or analytics tags are on the website yet.<?php endif; ?>
		</p></div>
		<?php if ($s['gtm'] && ($s['ga4'] || $s['gads'] || $s['pixel'])) : ?>
			<div class="notice notice-warning inline"><p>You entered a Tag Manager ID <em>and</em> other IDs. If the agency also set those up inside Tag Manager, visits and conversions will be counted twice. Ask them which they want, and clear the others if Tag Manager handles them.</p></div>
		<?php endif; ?>

		<form method="post" action="options.php">
		<?php settings_fields(self::PAGE); $o = esc_attr(self::OPT); ?>

		<h2>1. Google Tag Manager <span style="font-weight:normal">(recommended)</span></h2>
		<table class="form-table" role="presentation">
			<tr><th scope="row">Container ID</th><td><?php self::field('gtm', $s['gtm'], 'GTM-XXXXXXX', 'Starts with <code>GTM-</code>. If you use this, you can usually leave everything below blank.'); ?></td></tr>
		</table>

		<h2>2. Or add tags directly</h2>
		<p>Only if the agency doesn't use Tag Manager, or asks for these specifically.</p>
		<table class="form-table" role="presentation">
			<tr><th scope="row">Google Analytics 4 ID</th><td><?php self::field('ga4', $s['ga4'], 'G-XXXXXXXXXX', 'Starts with <code>G-</code> (Measurement ID).'); ?></td></tr>
			<tr><th scope="row">Google Ads conversion ID</th><td><?php self::field('gads', $s['gads'], 'AW-123456789', 'Starts with <code>AW-</code>.'); ?></td></tr>
			<tr><th scope="row">Google Ads conversion labels</th><td>
				<p class="description" style="margin-bottom:8px">Optional. The agency creates a conversion action in Google Ads for each one they want and sends a label (the part after the <code>/</code> in <code>AW-123456789/AbC-D_efG</code>; pasting the whole thing is fine).</p>
				<?php foreach (self::actions() as $k => $a) : ?>
					<p><label style="display:inline-block;min-width:210px"><?php echo esc_html($a[0]); ?></label>
					<input type="text" class="regular-text code" name="<?php echo $o; ?>[label_<?php echo esc_attr($k); ?>]" value="<?php echo esc_attr($s['label_' . $k]); ?>" placeholder="AbC-D_efG" autocomplete="off" spellcheck="false"></p>
				<?php endforeach; ?>
			</td></tr>
			<tr><th scope="row">Meta (Facebook) Pixel ID</th><td><?php self::field('pixel', $s['pixel'], '1234567890123456', 'A 15–16 digit number from Meta Events Manager (also called Dataset ID).'); ?></td></tr>
		</table>

		<h2>3. Cookie consent</h2>
		<table class="form-table" role="presentation">
			<tr><th scope="row">Cookie banner</th><td><fieldset>
				<label><input type="radio" name="<?php echo $o; ?>[consent]" value="ask" <?php checked($s['consent'], 'ask'); ?>> <strong>Ask first</strong> (recommended): tags load only after the visitor clicks Accept.</label><br>
				<label><input type="radio" name="<?php echo $o; ?>[consent]" value="notice" <?php checked($s['consent'], 'notice'); ?>> <strong>Notice with opt-out</strong>: tags load right away; the banner lets visitors opt out. Counts more visitors, common in the US.</label>
				<p class="description">Either way: a browser Global Privacy Control signal counts as an opt-out, visitors can change their choice from the "Cookie choices" link in the footer, and Google Consent Mode v2 signals are sent.</p>
			</fieldset></td></tr>
			<tr><th scope="row">Staff</th><td><label><input type="checkbox" name="<?php echo $o; ?>[exclude_staff]" value="1" <?php checked(!empty($s['exclude_staff'])); ?>> Don't load tags for logged-in staff (keeps your own visits out of the ad numbers)</label></td></tr>
		</table>
		<?php submit_button('Save'); ?>
		</form>

		<hr>
		<h2>Send this to the agency</h2>
		<p>The website reports these actions automatically. With Tag Manager they arrive as <strong>Custom Event</strong> triggers with the event name below (plus <code>sas_action</code>, <code>link_text</code> and <code>link_url</code> variables in the data layer).</p>
		<table class="widefat striped" style="max-width:980px">
			<thead><tr><th>Action</th><th>When it fires</th><th>GTM / GA4 event</th><th>Meta event</th></tr></thead>
			<tbody>
			<?php foreach (self::actions() as $k => $a) : ?>
				<tr><td><strong><?php echo esc_html($a[0]); ?></strong></td><td><?php echo esc_html($a[4]); ?></td><td><code><?php echo esc_html($a[1]); ?></code></td><td><code><?php echo esc_html($a[2]); ?></code><?php echo $a[3] ? ' (standard)' : ' (custom)'; ?></td></tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<p><strong>Consent:</strong> the site sets Google Consent Mode v2 defaults to <em>denied</em> and only loads tags after consent (basic mode). Tags inside Tag Manager don't need their own consent banner.</p>
		<p><strong>Online orders happen on Square, not on this website.</strong> To track purchases, the agency (or you) adds the Google and Meta tags in
		<em>Square Dashboard › Online › Settings › Tracking tools</em>. Square only runs them on paid Square Online plans and not on its checkout/payment pages,
		so on this website the best purchase signal is the <code>begin_checkout</code> (Order Pickup click) event.</p>
		<p><strong>Testing:</strong> open the site in a private/incognito window, accept the cookie banner, then check with Google Tag Assistant (tagassistant.google.com) or Meta's Pixel Helper / Test Events.</p>
		</div>
		<?php
	}
}
SAS_Ads_Tracking::init();
