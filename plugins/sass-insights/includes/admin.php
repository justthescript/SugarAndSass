<?php
/** Insights admin: dashboard, Square setup, settings, Dashboard widget. */
if (!defined('ABSPATH')) exit;
require_once __DIR__ . '/report.php';

final class SAS_Insights_Admin {
	const CAP = 'manage_options';
	const RANGES = [7 => 'Last 7 days', 30 => 'Last 30 days', 90 => 'Last 90 days'];

	static function init() {
		add_action('admin_menu', [__CLASS__, 'menu']);
		add_action('admin_enqueue_scripts', [__CLASS__, 'assets']);
		add_action('admin_post_sas_insights_sync', [__CLASS__, 'do_sync']);
		add_action('admin_post_sas_insights_save', [__CLASS__, 'save']);
		add_action('wp_dashboard_setup', [__CLASS__, 'widget']);
	}

	static function menu() {
		add_menu_page('Insights', 'Insights', self::CAP, 'sas-insights', [__CLASS__, 'screen'], 'dashicons-chart-area', 3);
	}

	static function assets($hook) {
		if ($hook !== 'toplevel_page_sas-insights' && $hook !== 'index.php') return;
		wp_enqueue_style('sass-insights-admin', plugins_url('assets/admin.css', dirname(__FILE__)), [], SAS_Insights::VERSION);
		wp_enqueue_script('sass-insights-admin', plugins_url('assets/admin.js', dirname(__FILE__)), [], SAS_Insights::VERSION, true);
	}

	/* ---------------------------------------------------------- formatting */

	static function money($cents) { $d = $cents / 100; return '$' . number_format($d, ($d >= 1000 || floor($d) == $d) ? 0 : 2); }
	static function num($n) { return $n >= 10000 ? round($n / 1000, $n >= 100000 ? 0 : 1) . 'K' : number_format((int) $n); }
	static function pct($x) { return $x === null ? '–' : (($x * 100) < 10 ? number_format($x * 100, 1) : number_format($x * 100)) . '%'; }
	static function day_label($d, $fmt = 'M j') { return wp_date($fmt, strtotime($d . ' 12:00:00')); }

	/** Signed change vs the previous period. $up_good=false flips good/bad (e.g. abandoned carts). */
	static function delta($cur, $prev, $days, $up_good = true) {
		if ($cur === null || $prev === null) return '';
		if ((float) $prev == 0.0) return $cur > 0 ? '<span class="sasi-delta">New this period</span>' : '';
		$ch = ($cur - $prev) / $prev;
		if (abs($ch) < 0.005) return '<span class="sasi-delta">No change vs previous ' . (int) $days . ' days</span>';
		$good = ($ch > 0) === $up_good;
		return sprintf('<span class="sasi-delta %s"><span aria-hidden="true">%s</span> %s%% vs previous %d days</span>', $good ? 'is-good' : 'is-bad', $ch > 0 ? '▲' : '▼', number_format(abs($ch) * 100), (int) $days);
	}

	static function tile($label, $value, $delta = '', $hint = '') {
		printf('<div class="sasi-tile"><div class="sasi-tile-label">%s%s</div><div class="sasi-tile-value">%s</div>%s</div>',
			esc_html($label), $hint ? ' <span class="sasi-hint" title="' . esc_attr($hint) . '" aria-label="' . esc_attr($hint) . '" tabindex="0">?</span>' : '', esc_html($value), $delta);
	}

	/** Clean axis maximum (1, 2, 5 x 10^n) and its tick step. */
	static function nice_max($v) {
		if ($v <= 4) return [4, 1];
		$exp = pow(10, floor(log10($v / 4)));
		foreach ([1, 2, 2.5, 5, 10] as $m) { $step = $m * $exp; if ($step * 4 >= $v) return [$step * 4, $step]; }
		return [$v, $v / 4];
	}

	/** Single-series column chart (SVG) with hover/focus tooltips and a table view. */
	static function columns($rows, $key, $title, $unit_one, $unit_many, $money = false) {
		$W = 760; $H = 210; $L = 44; $R = 8; $T = 10; $B = 28;
		$n = count($rows); $pw = $W - $L - $R; $ph = $H - $T - $B;
		$max = 0; foreach ($rows as $r) $max = max($max, $r[$key]);
		[$top, $step] = self::nice_max($money ? $max / 100 : $max);
		$scale = $money ? 100 : 1;
		$slot = $pw / max(1, $n); $bw = max(2, min(24, $slot - 2));
		$id = 'sasi-' . $key;
		echo '<figure class="sasi-chart"><figcaption class="sasi-chart-title">' . esc_html($title) . '</figcaption>';
		echo '<div class="sasi-plot"><svg viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-labelledby="' . $id . '-d" preserveAspectRatio="none"><desc id="' . $id . '-d">' . esc_html($title . ', ' . self::day_label($rows[0]['day']) . ' to ' . self::day_label($rows[$n - 1]['day'])) . '</desc>';
		for ($v = 0; $v <= $top + 0.0001; $v += $step) {
			$y = $T + $ph - ($v / $top) * $ph;
			printf('<line x1="%d" x2="%d" y1="%.1f" y2="%.1f" class="sasi-grid"/>', $L, $W - $R, $y, $y);
			printf('<text x="%d" y="%.1f" class="sasi-axis" text-anchor="end" dominant-baseline="middle">%s</text>', $L - 8, $y, esc_html($money ? '$' . self::num($v) : self::num($v)));
		}
		foreach ($rows as $i => $r) {
			$val = $r[$key] / $scale; $h = $top ? ($val / $top) * $ph : 0;
			$x = $L + $i * $slot + ($slot - $bw) / 2; $y0 = $T + $ph;
			if ($h > 0.5) {
				$rad = min(4, $bw / 2, $h);
				printf('<path class="sasi-bar" d="M%.1f %.1f V%.1f Q%.1f %.1f %.1f %.1f H%.1f Q%.1f %.1f %.1f %.1f V%.1f Z"/>',
					$x, $y0, $y0 - $h + $rad, $x, $y0 - $h, $x + $rad, $y0 - $h, $x + $bw - $rad, $x + $bw, $y0 - $h, $x + $bw, $y0 - $h + $rad, $y0);
			}
			$tip = $money ? self::money($r[$key]) : (number_format($r[$key]) . ' ' . ($r[$key] == 1 ? $unit_one : $unit_many));
			printf('<rect class="sasi-hit" x="%.1f" y="%d" width="%.1f" height="%d" tabindex="0" data-tip-value="%s" data-tip-label="%s"><title>%s</title></rect>',
				$L + $i * $slot, $T, $slot, $ph, esc_attr($tip), esc_attr(self::day_label($r['day'], 'D, M j')), esc_html(self::day_label($r['day'], 'D, M j') . ': ' . $tip));
		}
		$labels = array_unique([0, (int) floor(($n - 1) / 2), $n - 1]);
		foreach ($labels as $i) {
			$x = $L + $i * $slot + $slot / 2;
			$anchor = $i === 0 ? 'start' : ($i === $n - 1 ? 'end' : 'middle');
			if ($i === 0) $x = $L; if ($i === $n - 1) $x = $W - $R;
			printf('<text x="%.1f" y="%d" class="sasi-axis" text-anchor="%s">%s</text>', $x, $H - 8, $anchor, esc_html(self::day_label($rows[$i]['day'])));
		}
		echo '</svg><div class="sasi-tip" role="status" hidden></div></div>';
		echo '<details class="sasi-table-view"><summary>Show as table</summary><table class="widefat striped"><thead><tr><th>Day</th><th>' . esc_html(ucfirst($unit_many)) . '</th></tr></thead><tbody>';
		foreach (array_reverse($rows) as $r) printf('<tr><td>%s</td><td>%s</td></tr>', esc_html(self::day_label($r['day'], 'D, M j')), esc_html($money ? self::money($r[$key]) : number_format($r[$key])));
		echo '</tbody></table></details></figure>';
	}

	static function table($title, $head, $rows, $empty = 'No data yet for this period.') {
		echo '<div class="sasi-card"><h3>' . esc_html($title) . '</h3>';
		if (!$rows) { echo '<p class="sasi-empty">' . esc_html($empty) . '</p></div>'; return; }
		echo '<table class="widefat striped sasi-table"><thead><tr>';
		$is_num = function ($v) { return (bool) preg_match('/^[\$\d.,%K–-]+$/', trim((string) $v)); };
		$numcol = []; foreach ($head as $i => $h) $numcol[$i] = $i > 0 && $is_num($rows[0][$i] ?? array_values($rows[0])[$i] ?? '');
		foreach ($head as $i => $h) echo '<th' . ($numcol[$i] ? ' class="num"' : '') . '>' . esc_html($h) . '</th>';
		echo '</tr></thead><tbody>';
		foreach ($rows as $r) { echo '<tr>'; foreach (array_values($r) as $i => $c) echo '<td' . (!empty($numcol[$i]) ? ' class="num"' : '') . '>' . esc_html((string) $c) . '</td>'; echo '</tr>'; }
		echo '</tbody></table></div>';
	}

	/* ---------------------------------------------------------------- page */

	static function screen() {
		if (!current_user_can(self::CAP)) return;
		$tab = sanitize_key($_GET['tab'] ?? 'dashboard');
		$tabs = ['dashboard' => 'Dashboard', 'square' => 'Square setup', 'settings' => 'Settings'];
		echo '<div class="wrap sasi"><h1>Insights</h1>';
		if (isset($_GET['sasi_msg'])) {
			$ok = !empty($_GET['sasi_ok']);
			printf('<div class="notice notice-%s is-dismissible"><p>%s</p></div>', $ok ? 'success' : 'error', esc_html(wp_unslash($_GET['sasi_msg'])));
		}
		echo '<nav class="nav-tab-wrapper">';
		foreach ($tabs as $k => $label) printf('<a class="nav-tab%s" href="%s">%s</a>', $tab === $k ? ' nav-tab-active' : '', esc_url(admin_url('admin.php?page=sas-insights&tab=' . $k)), esc_html($label));
		echo '</nav>';
		if ($tab === 'square') self::square_tab(); elseif ($tab === 'settings') self::settings_tab(); else self::dashboard();
		echo '</div>';
	}

	static function dashboard() {
		$days = (int) ($_GET['range'] ?? 30); if (!isset(self::RANGES[$days])) $days = 30;
		$rep = new SAS_Insights_Report($days);
		$k = $rep->kpis(); $c = $k['cur']; $p = $k['prev'];
		$sync = get_option(SAS_Insights::SYNC, []);

		echo '<div class="sasi-toolbar"><div class="sasi-ranges" role="group" aria-label="Date range">';
		foreach (self::RANGES as $d => $label) printf('<a class="button%s" href="%s"%s>%s</a>', $d === $days ? ' button-primary' : '', esc_url(admin_url('admin.php?page=sas-insights&range=' . $d)), $d === $days ? ' aria-current="true"' : '', esc_html($label));
		echo '</div><div class="sasi-sync">';
		if (!empty($sync['time'])) printf('<span class="sasi-sync-status %s">Square orders: %s · %s ago</span> ', !empty($sync['ok']) ? 'is-ok' : 'is-err', esc_html($sync['message'] ?? ''), esc_html(human_time_diff($sync['time'])));
		else echo '<span class="sasi-sync-status">Square orders not synced yet</span> ';
		echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
		wp_nonce_field('sas_insights_sync');
		echo '<input type="hidden" name="action" value="sas_insights_sync"><input type="hidden" name="range" value="' . esc_attr($days) . '"><button class="button">Sync orders now</button></form></div></div>';

		echo '<p class="sasi-period">' . esc_html(self::day_label($rep->start, 'M j, Y') . ' – ' . self::day_label($rep->end, 'M j, Y')) . '</p>';

		echo '<div class="sasi-tiles">';
		self::tile('Visitors', self::num($c['visitors']), self::delta($c['visitors'], $p['visitors'], $days), 'People who visited the website, counted once per day.');
		self::tile('Page views', self::num($c['pageviews']), self::delta($c['pageviews'], $p['pageviews'], $days));
		self::tile('Clicked to order', self::num($c['clicks']), self::delta($c['clicks'], $p['clicks'], $days), 'Visitors who clicked an Order Pickup or DoorDash button.');
		self::tile('Started checkout', self::num($c['checkout']), self::delta($c['checkout'], $p['checkout'], $days), 'Shoppers on the Square store who started checkout (needs the Square snippet).');
		self::tile('Paid online orders', self::num($c['orders']), self::delta($c['orders'], $p['orders'], $days), 'From Square: online pickup/delivery orders that were paid.');
		self::tile('Online revenue', self::money($c['revenue']), self::delta($c['revenue'], $p['revenue'], $days), 'Total of paid online orders, from Square.');
		self::tile('Average order', $c['orders'] ? self::money($c['aov']) : '–', $c['orders'] && $p['orders'] ? self::delta($c['aov'], $p['aov'], $days) : '');
		self::tile('Abandoned carts', self::num($c['abandoned']), self::delta($c['abandoned'], $p['abandoned'], $days, false), 'Online orders Square still shows as unpaid an hour after they were started.');
		self::tile('Visitor → order rate', self::pct($c['conv']), self::delta($c['conv'], $p['conv'], $days), 'Paid online orders divided by website visitors.');
		echo '</div>';

		// Funnel
		$f = $rep->funnel(); $first = max(1, $f[0][1]);
		echo '<div class="sasi-card"><h3>From visit to order</h3><p class="sasi-sub">Each step counts people once per day. The Square steps need the Square snippet; orders come from Square directly. Some shoppers go straight to the Square store, so a later step can be larger than an earlier one.</p><ol class="sasi-funnel">';
		$fmax = max(1, max(array_column($f, 1)));
		foreach ($f as $i => [$label, $val]) {
			printf('<li><span class="sasi-f-label">%s</span><span class="sasi-f-track"><span class="sasi-f-bar" style="width:%.2f%%"></span></span><span class="sasi-f-val"><strong>%s</strong>%s</span></li>',
				esc_html($label), $val ? max(0.8, $val / $fmax * 100) : 0, esc_html(number_format($val)), $i ? ' <span class="sasi-f-pct">' . esc_html(self::pct($val / $first)) . ' of visitors</span>' : '');
		}
		echo '</ol>';
		if (!$rep->has_square_events()) echo '<p class="sasi-note">No activity from the Square store yet. Add the snippet from the <a href="' . esc_url(admin_url('admin.php?page=sas-insights&tab=square')) . '">Square setup</a> tab.</p>';
		echo '</div>';

		$daily = $rep->daily();
		echo '<div class="sasi-grid2">';
		self::columns($daily, 'visitors', 'Website visitors per day', 'visitor', 'visitors');
		self::columns($daily, 'orders', 'Paid online orders per day', 'order', 'orders');
		echo '</div>';

		echo '<div class="sasi-grid3">';
		self::table('Top pages', ['Page', 'Visitors', 'Views'], array_map(function ($r) { return [$r['k'], number_format($r['visitors']), number_format($r['events'])]; }, $rep->top('path')));
		self::table('Where visitors came from', ['Source', 'Visitors'], array_map(function ($r) { return [$r['k'] !== '' ? $r['k'] : 'Direct / unknown', number_format($r['visitors'])]; }, $rep->top('ref')));
		$clk = $rep->clicks_by_type();
		$names = ['click_pickup' => 'Order pickup (Square)', 'click_delivery' => 'Delivery (DoorDash)', 'click_call' => 'Call the bakery', 'click_directions' => 'Get directions'];
		$crow = []; foreach ($names as $t => $label) if (isset($clk[$t])) $crow[] = [$label, number_format($clk[$t]->visitors), number_format($clk[$t]->events)];
		self::table('Button clicks', ['Action', 'Visitors', 'Clicks'], $crow);
		$dev = $rep->top('device'); $dtotal = array_sum(array_column($dev, 'visitors')) ?: 1;
		self::table('Devices', ['Device', 'Visitors', 'Share'], array_map(function ($r) use ($dtotal) { return [$r['k'] !== '' ? ucfirst($r['k']) : 'Unknown', number_format($r['visitors']), self::pct($r['visitors'] / $dtotal)]; }, $dev));
		self::table('Campaigns (UTM links)', ['Source / medium / campaign', 'Visitors'], array_map(function ($r) { return [trim($r['s'] . ' / ' . ($r['m'] ?: '–') . ' / ' . ($r['c'] ?: '–')), number_format($r['visitors'])]; }, $rep->campaigns()), 'No tagged links yet. Add ?utm_source=instagram&utm_medium=social to links you share to see them here.');
		$items = $rep->top_items(); $irow = []; foreach ($items as $n => $q) $irow[] = [$n, rtrim(rtrim(number_format($q, 2), '0'), '.')];
		self::table('Top items ordered online', ['Item', 'Qty'], $irow, 'No paid online orders synced for this period.');
		self::table('Square store pages', ['Page', 'Visitors', 'Views'], array_map(function ($r) { return [$r['k'], number_format($r['visitors']), number_format($r['events'])]; }, $rep->top('path', "site = 'sq'")), 'No Square store activity yet.');
		self::table('Recent online orders', ['When', 'Type', 'Status', 'Total'], array_map(function ($o) {
			$status = $o['state'] === 'CANCELED' ? 'Canceled' : ($o['paid'] ? 'Paid' : 'Unpaid');
			return [wp_date('M j, g:i a', strtotime($o['created_at'] . ' UTC')), ucfirst(strtolower($o['fulfillment'] ?: 'online')), $status, self::money((int) $o['total'])];
		}, $rep->recent_orders()), 'No online orders synced for this period.');
		self::table('Abandoned carts (from Square)', ['Started', 'Items', 'Total'], array_map(function ($o) {
			$it = array_map(function ($i) { return $i['n']; }, (array) json_decode((string) $o['items'], true));
			return [wp_date('M j, g:i a', strtotime($o['created_at'] . ' UTC')), wp_trim_words(implode(', ', $it), 8, '…'), self::money((int) $o['total'])];
		}, $rep->abandoned_orders()), 'None in this period.');
		echo '</div>';

		echo '<details class="sasi-card sasi-howto"><summary>How these numbers work</summary><ul>';
		echo '<li><strong>No cookies.</strong> Visitors are counted once per day using a one-way code that changes daily, so the same person on two days counts twice, and nobody can be identified or followed.</li>';
		echo '<li><strong>Not counted:</strong> logged-in staff (setting), bots, and browsers sending Do Not Track / Global Privacy Control.</li>';
		echo '<li><strong>Orders and revenue come from Square</strong> (synced hourly), so they are accurate even though Square does not allow tracking code on its checkout pages.</li>';
		echo '<li><strong>Abandoned carts</strong> are online orders Square created at checkout but that were never paid. Square only creates these for some checkouts, so the “Started checkout” step is the better measure of drop-off.</li>';
		echo '<li>Order source breakdown: ';
		$src = $rep->sources();
		echo $src ? esc_html(implode('; ', array_map(function ($s) { return $s['k'] . ($s['is_online'] ? ' (online)' : ' (in store)') . ': ' . $s['n']; }, $src))) : 'none yet';
		echo '.</li></ul></details>';
	}

	/* ------------------------------------------------------------- square */

	static function snippet() {
		$url = rest_url(SAS_Insights::NS . '/e');
		$js = <<<JS
<script>
/* Sugar & Sass Insights for Square Online. No cookies. */
(function(){var U=%s;if(navigator.webdriver)return;if(navigator.doNotTrack==='1'||window.doNotTrack==='1'||navigator.globalPrivacyControl)return;
var S='';try{S=sessionStorage.getItem('sas_sid')||'';if(!S){S=Math.random().toString(36).slice(2,12);sessionStorage.setItem('sas_sid',S)}}catch(e){}
function send(t,x){var d={t:t,s:'sq',p:location.pathname,sid:S,w:innerWidth||0};for(var k in x)d[k]=x[k];var b=JSON.stringify(d);
try{if(navigator.sendBeacon&&navigator.sendBeacon(U,new Blob([b],{type:'text/plain'})))return}catch(e){}
try{fetch(U,{method:'POST',body:b,mode:'no-cors',keepalive:true,credentials:'omit',headers:{'Content-Type':'text/plain'}})}catch(e){}}
var last='',first=true;function page(){var p=location.pathname;if(p===last)return;last=p;var t='sq_view';
if(/confirmation|\/status\//i.test(p))t='sq_order';else if(/checkout/i.test(p))t='sq_checkout';else if(/\/cart/i.test(p))t='sq_cart';else if(/\/product|\/item/i.test(p))t='sq_item';
send(t,first?{r:document.referrer||''}:{});first=false}
['pushState','replaceState'].forEach(function(m){var o=history[m];history[m]=function(){var r=o.apply(this,arguments);setTimeout(page,50);return r}});
addEventListener('popstate',function(){setTimeout(page,50)});setInterval(page,1500);page();
document.addEventListener('click',function(e){var b=e.target&&e.target.closest?e.target.closest('button,a,[role=button]'):null;if(!b)return;
var x=((b.innerText||b.getAttribute('aria-label')||'')+'').trim().toLowerCase().slice(0,80);
if(/add to (cart|order|bag)|add item/.test(x))send('sq_add',{l:(document.title||'').slice(0,100)});
else if(/check ?out|place order|continue to payment|pay now/.test(x))send('sq_checkout_click',{})},true)})();
</script>
JS;
		return sprintf($js, wp_json_encode($url, JSON_UNESCAPED_SLASHES));
	}

	static function square_tab() {
		global $wpdb;
		$hosts = SAS_Insights::allowed_hosts();
		$last = $wpdb->get_row("SELECT ts, path, type FROM " . SAS_Insights::t('events') . " WHERE site = 'sq' ORDER BY id DESC LIMIT 1", ARRAY_A);
		$bridge = class_exists('SAS_Square_Bridge') ? SAS_Square_Bridge::settings() : [];
		echo '<div class="sasi-card sasi-setup"><h2>1. Track the Square store</h2>';
		echo '<p>Paste this code into Square so visits, add-to-cart and checkout clicks on your Square ordering site show up in the funnel:</p><ol>';
		echo '<li>Square Dashboard → <strong>Online</strong> → <strong>Settings</strong> → <strong>Tracking tools</strong>.</li>';
		echo '<li>Under “Add custom header code”, click <strong>Add new code</strong>. Name it <code>Sugar &amp; Sass Insights</code>.</li>';
		echo '<li>Paste the code below, choose <strong>End of body</strong>, save, then <strong>publish</strong> the Square site.</li></ol>';
		echo '<textarea class="large-text code sasi-snippet" rows="14" readonly id="sasi-snippet">' . esc_textarea(self::snippet()) . '</textarea>';
		echo '<p><button type="button" class="button button-primary" data-copy="#sasi-snippet">Copy code</button> <span class="sasi-copied" hidden>Copied!</span></p>';
		echo '<p class="description">Square does not run custom code on its checkout and payment pages, so completed orders are read from Square directly (step 2) rather than from this code. Square may require a paid Square Online plan for custom code.</p>';
		echo '<p class="description">Accepted from: ' . implode(', ', array_map(function ($h) { return '<code>' . esc_html($h) . '</code>'; }, $hosts)) . '. If your Square store uses a different address, add it under Settings.</p>';
		echo $last ? '<p class="sasi-ok">✓ Receiving data. Last Square event: ' . esc_html(human_time_diff(strtotime($last['ts'] . ' UTC'))) . ' ago (' . esc_html($last['type'] . ' ' . $last['path']) . ').</p>' : '<p class="sasi-waiting">Waiting for the first visit from the Square store. Open your Square site in a private window after publishing to test.</p>';
		echo '</div>';

		$sync = get_option(SAS_Insights::SYNC, []);
		echo '<div class="sasi-card sasi-setup"><h2>2. Online orders from Square</h2>';
		echo '<p>Orders, revenue and abandoned carts are read from Square every hour using the same connection as the menu (Settings › Square Integration). Nothing is changed in Square. No customer names, emails or phone numbers are stored.</p>';
		echo '<ul class="sasi-checks">';
		echo '<li>' . (defined('SAS_SQUARE_ACCESS_TOKEN') && SAS_SQUARE_ACCESS_TOKEN ? '✓ Square access token found' : '✗ Square access token missing (wp-config.php)') . '</li>';
		echo '<li>' . (!empty($bridge['location']) ? '✓ Location selected' : '✗ No Square location selected (Settings › Square Integration)') . '</li>';
		echo '<li>' . (!empty($sync['time']) ? (($sync['ok'] ? '✓ ' : '✗ ') . esc_html($sync['message']) . ' (' . esc_html(human_time_diff($sync['time'])) . ' ago)') : 'Not synced yet') . '</li></ul>';
		echo '<p class="description">If the sync reports a permissions error, the Square access token needs the <code>ORDERS_READ</code> permission. Personal access tokens from the Square Developer Dashboard include it.</p>';
		echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
		wp_nonce_field('sas_insights_sync');
		echo '<input type="hidden" name="action" value="sas_insights_sync"><input type="hidden" name="back" value="square"><label><input type="checkbox" name="full" value="1"> Re-import the last 90 days</label> <button class="button button-primary">Sync orders now</button></form></div>';

		echo '<div class="sasi-card sasi-setup"><h2>3. Tag links you share (optional)</h2><p>Add campaign tags to links you post so the dashboard shows which posts bring visitors, for example:</p>';
		echo '<code>' . esc_html(home_url('/specials/?utm_source=instagram&utm_medium=social&utm_campaign=december-flavors')) . '</code></div>';
	}

	/* ----------------------------------------------------------- settings */

	static function settings_tab() {
		$s = SAS_Insights::settings();
		echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="sasi-card">';
		wp_nonce_field('sas_insights_save');
		echo '<input type="hidden" name="action" value="sas_insights_save"><table class="form-table" role="presentation">';
		$cb = function ($k, $label, $desc = '') use ($s) { printf('<tr><th scope="row">%s</th><td><label><input type="checkbox" name="%s" value="1" %s> %s</label></td></tr>', esc_html($label), esc_attr($k), checked(!empty($s[$k]), true, false), esc_html($desc)); };
		$cb('track_web', 'Website tracking', 'Count visits on this website');
		$cb('exclude_staff', 'Skip staff', 'Don’t count logged-in editors and administrators');
		$cb('honor_dnt', 'Privacy signals', 'Don’t count browsers that send Do Not Track or Global Privacy Control');
		$cb('sync_orders', 'Square orders', 'Read online orders from Square every hour');
		printf('<tr><th scope="row"><label for="sasi-origins">Extra Square store addresses</label></th><td><input id="sasi-origins" class="regular-text" name="square_origins" value="%s" placeholder="order.example.com"><p class="description">Only needed if your Square ordering site uses an address other than %s.</p></td></tr>', esc_attr($s['square_origins']), esc_html(implode(', ', array_slice(SAS_Insights::allowed_hosts(), 1)) ?: 'the Square Bridge pickup URL'));
		printf('<tr><th scope="row"><label for="sasi-ret">Keep visit data for</label></th><td><input id="sasi-ret" type="number" min="30" max="1500" name="retention_days" value="%d"> days</td></tr>', (int) $s['retention_days']);
		echo '</table>';
		submit_button('Save settings');
		echo '</form>';
	}

	static function save() {
		if (!current_user_can(self::CAP)) wp_die('Access denied.');
		check_admin_referer('sas_insights_save');
		$p = wp_unslash($_POST);
		update_option(SAS_Insights::OPT, [
			'track_web' => empty($p['track_web']) ? 0 : 1,
			'exclude_staff' => empty($p['exclude_staff']) ? 0 : 1,
			'honor_dnt' => empty($p['honor_dnt']) ? 0 : 1,
			'sync_orders' => empty($p['sync_orders']) ? 0 : 1,
			'square_origins' => sanitize_text_field($p['square_origins'] ?? ''),
			'retention_days' => min(1500, max(30, absint($p['retention_days'] ?? 400))),
		], false);
		wp_safe_redirect(add_query_arg(['page' => 'sas-insights', 'tab' => 'settings', 'sasi_ok' => 1, 'sasi_msg' => rawurlencode('Settings saved.')], admin_url('admin.php'))); exit;
	}

	static function do_sync() {
		if (!current_user_can(self::CAP)) wp_die('Access denied.');
		check_admin_referer('sas_insights_sync');
		$r = SAS_Insights::sync_orders(!empty($_POST['full']));
		$args = ['page' => 'sas-insights', 'sasi_ok' => $r['ok'] ? 1 : 0, 'sasi_msg' => rawurlencode($r['message'])];
		if (($_POST['back'] ?? '') === 'square') $args['tab'] = 'square';
		if (!empty($_POST['range'])) $args['range'] = absint($_POST['range']);
		wp_safe_redirect(add_query_arg($args, admin_url('admin.php'))); exit;
	}

	/* ------------------------------------------------------------- widget */

	static function widget() {
		if (!current_user_can(self::CAP)) return;
		wp_add_dashboard_widget('sas_insights_widget', 'Sugar & Sass: last 7 days', function () {
			$rep = new SAS_Insights_Report(7); $k = $rep->kpis(); $c = $k['cur']; $p = $k['prev'];
			echo '<div class="sasi-tiles sasi-tiles-sm">';
			self::tile('Visitors', self::num($c['visitors']), self::delta($c['visitors'], $p['visitors'], 7));
			self::tile('Clicked to order', self::num($c['clicks']), self::delta($c['clicks'], $p['clicks'], 7));
			self::tile('Paid online orders', self::num($c['orders']), self::delta($c['orders'], $p['orders'], 7));
			self::tile('Online revenue', self::money($c['revenue']), self::delta($c['revenue'], $p['revenue'], 7));
			echo '</div><p><a class="button" href="' . esc_url(admin_url('admin.php?page=sas-insights')) . '">Open Insights</a></p>';
		});
	}
}
SAS_Insights_Admin::init();
