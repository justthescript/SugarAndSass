<?php
/**
 * Plugin Name: Sugar & Sass Insights
 * Description: Cookie-free visitor tracking for the website and the Square Online store, Square online order + abandoned cart reporting, and a dashboard in WordPress admin.
 * Version: 1.0.0
 * Author: OmniScripts, Inc.
 * Requires at least: 6.1
 * Requires PHP: 7.4
 * Update URI: https://github.com/justthescript/SugarAndSass
 * Text Domain: sass-insights
 */
if (!defined('ABSPATH')) exit;
require_once __DIR__ . '/inc/class-sas-github-updater.php';

final class SAS_Insights {
	const VERSION = '1.0.0';
	const DB_VERSION = '1';
	const OPT = 'sas_insights_settings';
	const SALT = 'sas_insights_salt';
	const SYNC = 'sas_insights_order_sync';
	const CRON_ORDERS = 'sas_insights_sync_orders';
	const CRON_PURGE = 'sas_insights_purge';
	const NS = 'sas-insights/v1';

	/** Event types we accept, per source. */
	const WEB_TYPES = ['pageview', 'click_pickup', 'click_delivery', 'click_call', 'click_directions'];
	const SQ_TYPES = ['sq_view', 'sq_item', 'sq_cart', 'sq_add', 'sq_checkout', 'sq_checkout_click', 'sq_order'];

	static function init() {
		register_activation_hook(__FILE__, [__CLASS__, 'activate']);
		register_deactivation_hook(__FILE__, [__CLASS__, 'deactivate']);
		add_action('plugins_loaded', [__CLASS__, 'maybe_upgrade_db']);
		add_action('rest_api_init', [__CLASS__, 'routes']);
		add_action('wp_enqueue_scripts', [__CLASS__, 'tracker']);
		add_action(self::CRON_ORDERS, [__CLASS__, 'sync_orders']);
		add_action(self::CRON_PURGE, [__CLASS__, 'purge']);
		add_action('admin_init', [__CLASS__, 'privacy_text']);
		if (is_admin()) require_once __DIR__ . '/includes/admin.php';
	}

	/* ------------------------------------------------------------ settings */

	static function settings() {
		$d = [
			'track_web'      => 1,
			'exclude_staff'  => 1,
			'honor_dnt'      => 1,
			'square_origins' => '',   // extra allowed hosts for the Square snippet, comma-separated
			'retention_days' => 400,
			'sync_orders'    => 1,
		];
		return wp_parse_args(get_option(self::OPT, []), $d);
	}

	static function home_host() { return strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST)); }
	static function strip_www($h) { return preg_replace('/^www\./', '', strtolower((string) $h)); }

	/** Hosts allowed to send events: this site, the Square pickup site, and any extra hosts in settings. */
	static function allowed_hosts() {
		$hosts = [self::strip_www(self::home_host())];
		if (function_exists('sas_pickup_url')) $hosts[] = self::strip_www(wp_parse_url(sas_pickup_url(), PHP_URL_HOST));
		if (class_exists('SAS_Square_Bridge')) { $p = SAS_Square_Bridge::settings()['pickup'] ?? ''; if ($p) $hosts[] = self::strip_www(wp_parse_url($p, PHP_URL_HOST)); }
		foreach (explode(',', self::settings()['square_origins']) as $h) {
			$h = trim($h); if ($h === '') continue;
			$h = wp_parse_url(strpos($h, '://') ? $h : 'https://' . $h, PHP_URL_HOST);
			if ($h) $hosts[] = self::strip_www($h);
		}
		return array_values(array_unique(array_filter($hosts)));
	}

	/* ------------------------------------------------------------ database */

	static function t($name) { global $wpdb; return $wpdb->prefix . 'sas_' . $name; }

	static function activate() {
		self::install();
		if (!wp_next_scheduled(self::CRON_ORDERS)) wp_schedule_event(time() + 120, 'hourly', self::CRON_ORDERS);
		if (!wp_next_scheduled(self::CRON_PURGE)) wp_schedule_event(time() + 600, 'daily', self::CRON_PURGE);
	}
	static function deactivate() { wp_clear_scheduled_hook(self::CRON_ORDERS); wp_clear_scheduled_hook(self::CRON_PURGE); }
	static function maybe_upgrade_db() {
		if (get_option('sas_insights_db') !== self::DB_VERSION) self::install();
		if (!wp_next_scheduled(self::CRON_ORDERS)) wp_schedule_event(time() + 120, 'hourly', self::CRON_ORDERS);
		if (!wp_next_scheduled(self::CRON_PURGE)) wp_schedule_event(time() + 600, 'daily', self::CRON_PURGE);
	}

	static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
		$e = self::t('events'); $o = self::t('orders');
		dbDelta("CREATE TABLE $e (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  ts datetime NOT NULL,
  day date NOT NULL,
  site varchar(4) NOT NULL,
  type varchar(20) NOT NULL,
  path varchar(191) NOT NULL DEFAULT '',
  ref varchar(100) NOT NULL DEFAULT '',
  utm_source varchar(60) NOT NULL DEFAULT '',
  utm_medium varchar(60) NOT NULL DEFAULT '',
  utm_campaign varchar(80) NOT NULL DEFAULT '',
  device varchar(8) NOT NULL DEFAULT '',
  visitor char(16) NOT NULL,
  session varchar(16) NOT NULL DEFAULT '',
  label varchar(100) NOT NULL DEFAULT '',
  PRIMARY KEY  (id),
  KEY day_type (day,type),
  KEY visitor_ts (visitor,ts)
) $c;");
		dbDelta("CREATE TABLE $o (
  order_id varchar(64) NOT NULL,
  created_at datetime NOT NULL,
  day date NOT NULL,
  updated_at datetime NOT NULL,
  state varchar(12) NOT NULL,
  paid tinyint(1) NOT NULL DEFAULT 0,
  is_online tinyint(1) NOT NULL DEFAULT 0,
  source varchar(80) NOT NULL DEFAULT '',
  fulfillment varchar(16) NOT NULL DEFAULT '',
  total int(11) NOT NULL DEFAULT 0,
  items text NULL,
  PRIMARY KEY  (order_id),
  KEY order_day (day)
) $c;");
		update_option('sas_insights_db', self::DB_VERSION, false);
	}

	/* ------------------------------------------------------------ tracking */

	/** Website tracker: tiny script, no cookies. Not loaded for staff (when excluded) or on admin/preview. */
	static function tracker() {
		$s = self::settings();
		if (empty($s['track_web']) || is_admin() || is_preview() || is_customize_preview()) return;
		if (!empty($s['exclude_staff']) && is_user_logged_in() && current_user_can('edit_posts')) return;
		$hosts = function ($url) { $h = $url ? wp_parse_url($url, PHP_URL_HOST) : ''; return $h ? self::strip_www($h) : ''; };
		wp_enqueue_script('sass-insights', plugins_url('assets/tracker.js', __FILE__), [], self::VERSION, ['strategy' => 'defer', 'in_footer' => true]);
		wp_localize_script('sass-insights', 'sasInsights', [
			'url'      => rest_url(self::NS . '/e'),
			'dnt'      => (int) $s['honor_dnt'],
			'pickup'   => array_values(array_filter(array_unique([$hosts(function_exists('sas_pickup_url') ? sas_pickup_url() : ''), 'square.site']))),
			'delivery' => array_values(array_filter(array_unique([$hosts(function_exists('sas_delivery_url') ? sas_delivery_url() : ''), 'doordash.com']))),
		]);
	}

	static function routes() {
		register_rest_route(self::NS, '/e', ['methods' => 'POST', 'callback' => [__CLASS__, 'collect'], 'permission_callback' => '__return_true']);
	}

	/** Daily-rotating secret, so a visitor can be counted once per day but never followed across days. */
	static function salt() {
		$today = wp_date('Y-m-d');
		$s = get_option(self::SALT);
		if (!is_array($s) || ($s['day'] ?? '') !== $today) { $s = ['day' => $today, 'salt' => wp_generate_password(32, true, true)]; update_option(self::SALT, $s, false); }
		return $s['salt'];
	}

	static function is_bot($ua) {
		return $ua === '' || (bool) preg_match('/bot|crawl|spider|slurp|preview|headless|lighthouse|pingdom|uptime|monitor|curl|wget|python|httpclient|facebookexternalhit|embedly|whatsapp|scan/i', $ua);
	}

	/** Group referrer variants: l.facebook.com / m.facebook.com -> facebook.com, google.co.uk -> google, etc. */
	static function source_name($host) {
		$host = preg_replace('/^(l|lm|m|mobile|web|out|go)\./', '', $host);
		if (preg_match('/(^|\.)google\.[a-z.]+$/', $host)) return 'google';
		if (preg_match('/(^|\.)bing\.com$/', $host)) return 'bing';
		if (preg_match('/(^|\.)(facebook\.com|fb\.me)$/', $host)) return 'facebook.com';
		if (preg_match('/(^|\.)instagram\.com$/', $host)) return 'instagram.com';
		if (preg_match('/(^|\.)(t\.co|twitter\.com|x\.com)$/', $host)) return 'x.com';
		return $host;
	}

	static function clip($v, $n) { return mb_substr(sanitize_text_field((string) $v), 0, $n); }

	static function collect(WP_REST_Request $req) {
		$done = new WP_REST_Response(null, 204);
		$origin = $req->get_header('origin') ?: $req->get_header('referer');
		$host = self::strip_www(wp_parse_url((string) $origin, PHP_URL_HOST));
		if (!$host || !in_array($host, self::allowed_hosts(), true)) return $done;

		$d = json_decode($req->get_body(), true);
		if (!is_array($d)) return $done;
		$site = ($d['s'] ?? '') === 'sq' ? 'sq' : 'web';
		$type = (string) ($d['t'] ?? '');
		if (!in_array($type, $site === 'sq' ? self::SQ_TYPES : self::WEB_TYPES, true)) return $done;
		if ($site === 'web' && $host !== self::strip_www(self::home_host())) return $done;
		if ($site === 'sq' && $host === self::strip_www(self::home_host())) return $done;

		$ua = (string) $req->get_header('user_agent');
		if (self::is_bot($ua)) return $done;
		$ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
		$visitor = substr(hash_hmac('sha256', $ip . '|' . $ua, self::salt()), 0, 16);

		global $wpdb; $t = self::t('events');
		// Basic flood guard: at most 300 events per visitor per hour.
		$recent = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $t WHERE visitor = %s AND ts > %s", $visitor, gmdate('Y-m-d H:i:s', time() - HOUR_IN_SECONDS)));
		if ($recent >= 300) return $done;

		$ref = '';
		if (!empty($d['r'])) {
			$rh = self::strip_www(wp_parse_url((string) $d['r'], PHP_URL_HOST));
			if ($rh && $rh !== $host) $ref = mb_substr(self::source_name($rh), 0, 100);
		}
		$u = is_array($d['u'] ?? null) ? $d['u'] : [];
		$w = (int) ($d['w'] ?? 0);
		$device = $w <= 0 ? '' : ($w < 768 ? 'mobile' : ($w < 1100 ? 'tablet' : 'desktop'));
		$path = (string) ($d['p'] ?? '/');
		$path = '/' . ltrim(mb_substr(preg_replace('/[?#].*$/', '', $path), 0, 190), '/');

		$wpdb->insert($t, [
			'ts' => gmdate('Y-m-d H:i:s'), 'day' => wp_date('Y-m-d'), 'site' => $site, 'type' => $type,
			'path' => self::clip($path, 191), 'ref' => $ref,
			'utm_source' => strtolower(self::clip($u['source'] ?? '', 60)), 'utm_medium' => strtolower(self::clip($u['medium'] ?? '', 60)), 'utm_campaign' => self::clip($u['campaign'] ?? '', 80),
			'device' => $device, 'visitor' => $visitor, 'session' => preg_replace('/[^a-z0-9]/i', '', mb_substr((string) ($d['sid'] ?? ''), 0, 16)),
			'label' => self::clip($d['l'] ?? '', 100),
		]);
		return $done;
	}

	/* ------------------------------------------------------------- orders */

	/**
	 * Pull orders from Square (read-only) for the Square Bridge location. Incremental by updated_at.
	 * Stores no customer details: id, times, state, paid flag, channel, fulfillment type, total and item names/quantities.
	 */
	static function sync_orders($full = false) {
		$s = self::settings();
		if (empty($s['sync_orders'])) return ['ok' => false, 'message' => 'Order sync is turned off.'];
		if (!class_exists('SAS_Square_Bridge')) return self::sync_status(false, 'The Square Bridge plugin is required for order reporting.');
		$bs = SAS_Square_Bridge::settings();
		$token = defined('SAS_SQUARE_ACCESS_TOKEN') ? SAS_SQUARE_ACCESS_TOKEN : '';
		if (!$token || empty($bs['location'])) return self::sync_status(false, 'Square is not connected yet (Settings › Square Integration).');
		if (get_transient('sas_insights_sync_lock')) return ['ok' => false, 'message' => 'A sync is already running.'];
		set_transient('sas_insights_sync_lock', 1, 5 * MINUTE_IN_SECONDS);

		$last = get_option(self::SYNC, []);
		$since = (!$full && !empty($last['since'])) ? (int) $last['since'] - 2 * HOUR_IN_SECONDS : time() - 90 * DAY_IN_SECONDS;
		$base = !empty($bs['sandbox']) ? 'https://connect.squareupsandbox.com' : 'https://connect.squareup.com';
		$body = [
			'location_ids' => [$bs['location']],
			'limit' => 500,
			'query' => [
				'filter' => [
					'date_time_filter' => ['updated_at' => ['start_at' => gmdate('c', $since)]],
					'state_filter' => ['states' => ['OPEN', 'COMPLETED', 'CANCELED', 'DRAFT']],
				],
				'sort' => ['sort_field' => 'UPDATED_AT', 'sort_order' => 'ASC'],
			],
		];
		$count = 0; $started = time();
		try {
			for ($page = 0; $page < 40; $page++) {
				$r = wp_remote_post($base . '/v2/orders/search', ['timeout' => 25, 'headers' => ['Authorization' => 'Bearer ' . $token, 'Square-Version' => '2026-09-16', 'Content-Type' => 'application/json'], 'body' => wp_json_encode($body)]);
				if (is_wp_error($r)) throw new Exception('Could not reach Square: ' . $r->get_error_message());
				$code = wp_remote_retrieve_response_code($r);
				$data = json_decode(wp_remote_retrieve_body($r), true);
				if ($code !== 200 || !is_array($data)) {
					$detail = $data['errors'][0]['code'] ?? ('HTTP ' . $code);
					if ($code === 401 || $code === 403) throw new Exception("Square refused the request ($detail). The access token needs the ORDERS_READ permission.");
					throw new Exception("Square order search failed ($detail).");
				}
				foreach ($data['orders'] ?? [] as $o) { self::store_order($o); $count++; }
				if (empty($data['cursor'])) break;
				$body['cursor'] = $data['cursor'];
			}
			update_option(self::SYNC, ['since' => $started, 'time' => time(), 'ok' => true, 'message' => sprintf('%d order%s updated.', $count, $count === 1 ? '' : 's')], false);
			delete_transient('sas_insights_sync_lock');
			return ['ok' => true, 'message' => sprintf('Synced %d order%s from Square.', $count, $count === 1 ? '' : 's')];
		} catch (Exception $ex) {
			delete_transient('sas_insights_sync_lock');
			return self::sync_status(false, $ex->getMessage());
		}
	}

	static function sync_status($ok, $msg) {
		$last = get_option(self::SYNC, []);
		$last['time'] = time(); $last['ok'] = $ok; $last['message'] = $msg;
		update_option(self::SYNC, $last, false);
		return ['ok' => $ok, 'message' => $msg];
	}

	static function store_order(array $o) {
		global $wpdb;
		if (empty($o['id']) || empty($o['created_at'])) return;
		$state = strtoupper((string) ($o['state'] ?? 'OPEN'));
		$tenders = $o['tenders'] ?? [];
		$paid = ($state !== 'CANCELED' && !empty($tenders)) ? 1 : 0;
		$f = strtoupper((string) ($o['fulfillments'][0]['type'] ?? ''));
		$source = mb_substr((string) ($o['source']['name'] ?? ''), 0, 80);
		$online = (in_array($f, ['PICKUP', 'DELIVERY', 'SHIPMENT', 'DIGITAL'], true) || preg_match('/online|website|weebly|e-?com|square\.site/i', $source)) ? 1 : 0;
		$items = [];
		foreach ($o['line_items'] ?? [] as $li) $items[] = ['n' => mb_substr((string) ($li['name'] ?? 'Item'), 0, 80), 'q' => (float) ($li['quantity'] ?? 1)];
		$created = strtotime($o['created_at']);
		$wpdb->replace(self::t('orders'), [
			'order_id' => mb_substr($o['id'], 0, 64),
			'created_at' => gmdate('Y-m-d H:i:s', $created),
			'day' => wp_date('Y-m-d', $created),
			'updated_at' => gmdate('Y-m-d H:i:s', strtotime($o['updated_at'] ?? $o['created_at'])),
			'state' => mb_substr($state, 0, 12),
			'paid' => $paid,
			'is_online' => $online,
			'source' => $source,
			'fulfillment' => mb_substr($f, 0, 16),
			'total' => (int) ($o['total_money']['amount'] ?? 0),
			'items' => wp_json_encode($items),
		]);
	}

	/* ------------------------------------------------------------ upkeep */

	static function purge() {
		global $wpdb;
		$days = max(30, (int) self::settings()['retention_days']);
		$wpdb->query($wpdb->prepare('DELETE FROM ' . self::t('events') . ' WHERE day < %s', wp_date('Y-m-d', time() - $days * DAY_IN_SECONDS)));
		$wpdb->query($wpdb->prepare('DELETE FROM ' . self::t('orders') . ' WHERE day < %s', wp_date('Y-m-d', time() - 800 * DAY_IN_SECONDS)));
	}

	static function privacy_text() {
		if (!function_exists('wp_add_privacy_policy_content')) return;
		wp_add_privacy_policy_content('Sugar & Sass Insights', wp_kses_post(
			'<p>We count visits to this website and to our online ordering site to understand which pages and links are used. ' .
			'This does not use cookies. Your IP address and browser details are combined with a secret that changes every day and turned into a one-way code, ' .
			'so we can count unique visitors per day without identifying you or following you from one day to the next. The IP address itself is not stored. ' .
			'We record the page visited, the website that sent you, campaign tags in the link, your screen size category (mobile, tablet or desktop) and clicks on ordering, call and directions links. ' .
			'If your browser sends a Do Not Track or Global Privacy Control signal, nothing is recorded. Visit data is deleted after ' . (int) self::settings()['retention_days'] . ' days.</p>'
		));
	}
}
SAS_Insights::init();
