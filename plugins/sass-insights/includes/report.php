<?php
/** Report queries for the Insights dashboard. All dates are local (site time zone) calendar days. */
if (!defined('ABSPATH')) exit;

final class SAS_Insights_Report {
	public $days, $start, $end, $prev_start, $prev_end;

	function __construct($days) {
		$this->days = max(1, (int) $days);
		$today = strtotime(wp_date('Y-m-d') . ' 00:00:00');
		$this->end = wp_date('Y-m-d');
		$this->start = gmdate('Y-m-d', $today - ($this->days - 1) * DAY_IN_SECONDS);
		$this->prev_end = gmdate('Y-m-d', $today - $this->days * DAY_IN_SECONDS);
		$this->prev_start = gmdate('Y-m-d', $today - (2 * $this->days - 1) * DAY_IN_SECONDS);
	}

	private function e() { return SAS_Insights::t('events'); }
	private function o() { return SAS_Insights::t('orders'); }

	/** Distinct visitor-days matching a WHERE fragment (already prepared) in a date range. */
	private function uniques($where, $from, $to) {
		global $wpdb;
		return (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(DISTINCT CONCAT(day, '|', visitor)) FROM {$this->e()} WHERE day BETWEEN %s AND %s AND $where", $from, $to));
	}
	private function events($where, $from, $to) {
		global $wpdb;
		return (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$this->e()} WHERE day BETWEEN %s AND %s AND $where", $from, $to));
	}
	private function orders_agg($from, $to) {
		global $wpdb;
		$r = $wpdb->get_row($wpdb->prepare("SELECT COUNT(*) n, COALESCE(SUM(total),0) rev FROM {$this->o()} WHERE is_online = 1 AND paid = 1 AND day BETWEEN %s AND %s", $from, $to), ARRAY_A);
		return ['n' => (int) $r['n'], 'rev' => (int) $r['rev']];
	}
	/** Online orders Square still shows as unpaid an hour after they were started. */
	private function abandoned_count($from, $to) {
		global $wpdb;
		return (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$this->o()} WHERE is_online = 1 AND paid = 0 AND state IN ('OPEN','DRAFT') AND created_at < %s AND day BETWEEN %s AND %s", gmdate('Y-m-d H:i:s', time() - HOUR_IN_SECONDS), $from, $to));
	}

	function kpis() {
		$out = [];
		foreach (['cur' => [$this->start, $this->end], 'prev' => [$this->prev_start, $this->prev_end]] as $k => [$a, $b]) {
			$orders = $this->orders_agg($a, $b);
			$visitors = $this->uniques("site = 'web'", $a, $b);
			$checkout = $this->uniques("site = 'sq' AND type IN ('sq_checkout','sq_checkout_click')", $a, $b);
			$out[$k] = [
				'visitors'  => $visitors,
				'pageviews' => $this->events("site = 'web' AND type = 'pageview'", $a, $b),
				'clicks'    => $this->uniques("site = 'web' AND type IN ('click_pickup','click_delivery')", $a, $b),
				'checkout'  => $checkout,
				'orders'    => $orders['n'],
				'revenue'   => $orders['rev'],
				'aov'       => $orders['n'] ? (int) round($orders['rev'] / $orders['n']) : 0,
				'abandoned' => $this->abandoned_count($a, $b),
				'conv'      => $visitors ? $orders['n'] / $visitors : null,
			];
		}
		return $out;
	}

	function funnel() {
		[$a, $b] = [$this->start, $this->end];
		$steps = [
			['Visited the website', $this->uniques("site = 'web'", $a, $b)],
			['Clicked an order button', $this->uniques("site = 'web' AND type IN ('click_pickup','click_delivery')", $a, $b)],
			['Browsed the Square store', $this->uniques("site = 'sq'", $a, $b)],
			['Added to cart', $this->uniques("site = 'sq' AND type IN ('sq_add','sq_cart')", $a, $b)],
			['Started checkout', $this->uniques("site = 'sq' AND type IN ('sq_checkout','sq_checkout_click')", $a, $b)],
			['Paid online orders', $this->orders_agg($a, $b)['n']],
		];
		return $steps;
	}

	/** One value per day for the current range. */
	function daily() {
		global $wpdb;
		$v = $wpdb->get_results($wpdb->prepare("SELECT day, COUNT(DISTINCT visitor) n FROM {$this->e()} WHERE site = 'web' AND day BETWEEN %s AND %s GROUP BY day", $this->start, $this->end), OBJECT_K);
		$o = $wpdb->get_results($wpdb->prepare("SELECT day, COUNT(*) n, SUM(total) rev FROM {$this->o()} WHERE is_online = 1 AND paid = 1 AND day BETWEEN %s AND %s GROUP BY day", $this->start, $this->end), OBJECT_K);
		$rows = [];
		$t = strtotime($this->start . ' 12:00:00');
		for ($i = 0; $i < $this->days; $i++) {
			$d = gmdate('Y-m-d', $t + $i * DAY_IN_SECONDS);
			$rows[] = ['day' => $d, 'visitors' => (int) ($v[$d]->n ?? 0), 'orders' => (int) ($o[$d]->n ?? 0), 'revenue' => (int) ($o[$d]->rev ?? 0)];
		}
		return $rows;
	}

	function top($col, $where = "site = 'web' AND type = 'pageview'", $limit = 10) {
		global $wpdb;
		$col = in_array($col, ['path', 'ref', 'device', 'label'], true) ? $col : 'path';
		return $wpdb->get_results($wpdb->prepare(
			"SELECT $col k, COUNT(*) events, COUNT(DISTINCT CONCAT(day, '|', visitor)) visitors FROM {$this->e()} WHERE day BETWEEN %s AND %s AND $where GROUP BY $col ORDER BY visitors DESC, events DESC LIMIT %d",
			$this->start, $this->end, $limit), ARRAY_A);
	}

	function campaigns($limit = 10) {
		global $wpdb;
		return $wpdb->get_results($wpdb->prepare(
			"SELECT utm_source s, utm_medium m, utm_campaign c, COUNT(DISTINCT CONCAT(day, '|', visitor)) visitors FROM {$this->e()} WHERE site = 'web' AND type = 'pageview' AND utm_source <> '' AND day BETWEEN %s AND %s GROUP BY utm_source, utm_medium, utm_campaign ORDER BY visitors DESC LIMIT %d",
			$this->start, $this->end, $limit), ARRAY_A);
	}

	function clicks_by_type() {
		global $wpdb;
		return $wpdb->get_results($wpdb->prepare(
			"SELECT type k, COUNT(*) events, COUNT(DISTINCT CONCAT(day, '|', visitor)) visitors FROM {$this->e()} WHERE site = 'web' AND type LIKE 'click_%%' AND day BETWEEN %s AND %s GROUP BY type ORDER BY visitors DESC",
			$this->start, $this->end), OBJECT_K);
	}

	function top_items($limit = 10) {
		global $wpdb;
		$rows = $wpdb->get_col($wpdb->prepare("SELECT items FROM {$this->o()} WHERE is_online = 1 AND paid = 1 AND day BETWEEN %s AND %s", $this->start, $this->end));
		$agg = [];
		foreach ($rows as $json) foreach ((array) json_decode((string) $json, true) as $it) { $n = $it['n'] ?? 'Item'; $agg[$n] = ($agg[$n] ?? 0) + (float) ($it['q'] ?? 1); }
		arsort($agg);
		return array_slice($agg, 0, $limit, true);
	}

	function recent_orders($limit = 12) {
		global $wpdb;
		return $wpdb->get_results($wpdb->prepare("SELECT * FROM {$this->o()} WHERE is_online = 1 AND day BETWEEN %s AND %s ORDER BY created_at DESC LIMIT %d", $this->start, $this->end, $limit), ARRAY_A);
	}

	function abandoned_orders($limit = 12) {
		global $wpdb;
		return $wpdb->get_results($wpdb->prepare("SELECT * FROM {$this->o()} WHERE is_online = 1 AND paid = 0 AND state IN ('OPEN','DRAFT') AND created_at < %s AND day BETWEEN %s AND %s ORDER BY created_at DESC LIMIT %d", gmdate('Y-m-d H:i:s', time() - HOUR_IN_SECONDS), $this->start, $this->end, $limit), ARRAY_A);
	}

	function sources() {
		global $wpdb;
		return $wpdb->get_results($wpdb->prepare("SELECT IF(source = '', '(none)', source) k, is_online, COUNT(*) n, SUM(paid) paid FROM {$this->o()} WHERE day BETWEEN %s AND %s GROUP BY k, is_online ORDER BY n DESC LIMIT 10", $this->start, $this->end), ARRAY_A);
	}

	function has_square_events() {
		global $wpdb;
		return (bool) $wpdb->get_var("SELECT 1 FROM {$this->e()} WHERE site = 'sq' LIMIT 1");
	}
}
