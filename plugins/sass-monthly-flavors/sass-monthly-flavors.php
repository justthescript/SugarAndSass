<?php
/**
 * Plugin Name: Sugar & Sass Monthly Flavors
 * Description: Monthly flavor list (flyer image + text list) and a flavor photo gallery, managed from WordPress admin. Shortcodes: [sass_monthly_flavors], [sass_flavor_gallery].
 * Version: 1.0.1
 * Update URI: https://github.com/justthescript/SugarAndSass
 * Author: OmniScripts, Inc.
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Text Domain: sass-flavors
 */
if (!defined('ABSPATH')) exit;
require_once __DIR__ . '/inc/class-sas-github-updater.php';

final class SAS_Monthly_Flavors {
	const OPT = 'sas_flavors_settings';
	const RESOLVED = 'sas_flavors_resolved';
	const VERSION = '1.0.1';

	static function init() {
		add_action('admin_menu', [__CLASS__, 'menu']);
		add_action('admin_post_sas_save_flavors', [__CLASS__, 'save']);
		add_action('admin_enqueue_scripts', [__CLASS__, 'admin_assets']);
		add_action('admin_notices', [__CLASS__, 'stale_notice']);
		add_action('wp_enqueue_scripts', [__CLASS__, 'assets']);
		add_shortcode('sass_monthly_flavors', [__CLASS__, 'monthly_shortcode']);
		add_shortcode('sass_flavor_gallery', [__CLASS__, 'gallery_shortcode']);
		// Lets the Square Bridge show an owner photo when a Square item has no image.
		add_filter('sas_square_fallback_image', function ($url, $name) { $p = self::photo_for($name); return $url ?: ($p['url'] ?? ''); }, 10, 2);
	}

	/* ------------------------------------------------------------------ data */

	static function upload_url($path) { $u = wp_upload_dir(null, false); return trailingslashit($u['baseurl']) . ltrim($path, '/'); }

	static function name_from_file($file) {
		$n = preg_replace('/\.[a-z0-9]+$/i', '', basename($file));
		$n = str_replace('_', "'", $n);
		return trim(preg_replace('/\s+/', ' ', str_replace('-', ' ', $n)));
	}

	static function defaults() {
		$files = ['Original', 'Gluten-Free-Original', 'Apple-Cinnamon', 'Peppermint-Mocha', 'Cherry-Cobbler', 'Gingerbread-Cheesecake', 'Cookie-Butter-Cheesecake', 'Christmas-Sugar-Cookie', 'Pepperoni-Pizza', 'Bowl-of-Chili',
			'Apple-Cinnamon-Coffee-Cake', 'Apple-Crumble', 'Banana-Foster', 'Banana-Pudding', 'Blueberry-Cream', 'Brownie-Batter', 'Cinnamon-Roll-French-Toast', 'Cinnamon-Roll-Waffle', 'Cinnamon-Toast-Crunch',
			'Cocoa-Pebbles', 'Cookies-and-Cream', 'Fruity-Pebbles', 'Lemon-Curd', 'S_More', 'Turtle-Cheesecake', 'White-Chocolate-Raspberry'];
		return [
			'month'      => '2026-12',
			'title'      => '',
			'flyer_id'   => 0,
			'flyer_url'  => self::upload_url('2026/12/Weekly-Flavor-List.-9.png'),
			'link'       => '',
			'link_label' => '',
			'flavors'    => "Original\nGluten Free Original\nGluten Free Apple Cinnamon\nPeppermint Mocha\nCherry Cobbler\nGingerbread Cheesecake\nCookie Butter Cheesecake\nChristmas Sugar Cookie\nPepperoni Pizza\nCheesy Garlic",
			'extras'     => "Chili\nChicken Pot Pie Soup",
			'note'       => 'Flavors change every month and popular ones sell out, so order ahead!',
			'gallery'    => array_map(function ($f) { return ['id' => 0, 'url' => self::upload_url('2026/12/' . $f . '.jpg'), 'name' => self::name_from_file($f)]; }, $files),
		];
	}

	static function settings() {
		$saved = get_option(self::OPT, null);
		return is_array($saved) ? wp_parse_args($saved, self::defaults()) : self::defaults();
	}

	static function lines($text) { return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $text)), 'strlen')); }
	static function flavors() { return self::lines(self::settings()['flavors']); }
	static function extras() { return self::lines(self::settings()['extras']); }

	static function month_label($ym = null) {
		$ym = $ym ?: self::settings()['month'];
		$t = DateTime::createFromFormat('!Y-m', (string) $ym, wp_timezone());
		return $t ? wp_date('F', $t->getTimestamp()) : '';
	}
	static function title() { $s = self::settings(); return $s['title'] !== '' ? $s['title'] : trim(self::month_label() . ' Flavors'); }

	/** Gallery rows with attachment IDs resolved (cached) so WordPress can serve responsive sizes. */
	static function gallery() {
		$rows = self::settings()['gallery'];
		$key = md5(wp_json_encode($rows));
		$cache = get_transient(self::RESOLVED);
		if (is_array($cache) && ($cache['key'] ?? '') === $key) return $cache['rows'];
		foreach ($rows as &$r) {
			if (empty($r['id']) && !empty($r['url'])) $r['id'] = (int) attachment_url_to_postid($r['url']);
			if (!empty($r['id']) && empty($r['url'])) $r['url'] = (string) wp_get_attachment_url($r['id']);
		}
		unset($r);
		$rows = array_values(array_filter($rows, function ($r) { return !empty($r['url']); }));
		set_transient(self::RESOLVED, ['key' => $key, 'rows' => $rows], 12 * HOUR_IN_SECONDS);
		return $rows;
	}

	static function norm($s) { return preg_replace('/[^a-z0-9]/', '', strtolower(remove_accents((string) $s))); }

	/** Best gallery photo for a flavor name: exact match, then the longest photo name contained in the flavor, then the flavor contained in a photo name. */
	static function photo_for($name) {
		$n = self::norm($name); if ($n === '') return null;
		$best = null; $bestLen = 0;
		foreach (self::gallery() as $r) {
			$p = self::norm($r['name']); if ($p === '') continue;
			if ($p === $n) return $r;
			if (strlen($p) >= 5 && strpos($n, $p) !== false && strlen($p) > $bestLen) { $best = $r; $bestLen = strlen($p); }
		}
		if ($best) return $best;
		if (strlen($n) >= 4) foreach (self::gallery() as $r) if (strpos(self::norm($r['name']), $n) !== false) return $r;
		return null;
	}

	static function img($row, $size = 'medium_large', $attrs = []) {
		$attrs = array_merge(['loading' => 'lazy', 'decoding' => 'async', 'alt' => $row['name'] ?? ''], $attrs);
		if (!empty($row['id']) && wp_attachment_is_image($row['id'])) return wp_get_attachment_image($row['id'], $size, false, $attrs);
		$html = '<img src="' . esc_url($row['url']) . '"';
		foreach ($attrs as $k => $v) $html .= ' ' . esc_attr($k) . '="' . esc_attr($v) . '"';
		return $html . '>';
	}

	static function flyer() {
		$s = self::settings();
		$id = (int) $s['flyer_id']; $url = $s['flyer_url'];
		if ($id && !$url) $url = (string) wp_get_attachment_url($id);
		if (!$id && $url) $id = (int) attachment_url_to_postid($url);
		return $url ? ['id' => $id, 'url' => $url] : null;
	}

	static function is_stale() { return self::settings()['month'] !== wp_date('Y-m'); }

	/* -------------------------------------------------------------- frontend */

	static function assets() {
		wp_register_style('sass-flavors', plugins_url('assets/flavors.css', __FILE__), [], self::VERSION);
		wp_register_script('sass-flavors', plugins_url('assets/flavors.js', __FILE__), [], self::VERSION, true);
	}
	static function enqueue() { wp_enqueue_style('sass-flavors'); wp_enqueue_script('sass-flavors'); }

	static function monthly_shortcode($atts) {
		$a = shortcode_atts(['photos' => 'yes', 'limit' => 8, 'heading' => 'h2'], $atts, 'sass_monthly_flavors');
		self::enqueue();
		$s = self::settings(); $flavors = self::flavors(); $extras = self::extras(); $flyer = self::flyer(); $title = self::title();
		$h = in_array($a['heading'], ['h1', 'h2', 'h3'], true) ? $a['heading'] : 'h2';
		$alt = $title . ($flavors ? ': ' . implode(', ', $flavors) : '') . ($extras ? '. Also available: ' . implode(', ', $extras) : '');
		ob_start(); ?>
		<div class="sf-monthly<?php echo $flyer ? '' : ' sf-no-flyer'; ?>">
			<?php if ($flyer) : ?>
			<div class="sf-flyer">
				<a href="<?php echo esc_url($flyer['url']); ?>" data-sf-lightbox aria-label="<?php echo esc_attr('View the full ' . $title . ' list'); ?>">
					<?php echo self::img(['id' => $flyer['id'], 'url' => $flyer['url'], 'name' => $alt], 'large', ['alt' => $alt, 'class' => 'sf-flyer-img']); ?>
				</a>
				<span class="sf-zoom" aria-hidden="true">Tap to enlarge</span>
			</div>
			<?php endif; ?>
			<div class="sf-list">
				<span class="eyebrow">This month at Sugar &amp; Sass</span>
				<<?php echo $h; ?> class="sf-title"><?php echo esc_html($title); ?></<?php echo $h; ?>>
				<?php if ($flavors) : ?><ul class="sf-chips"><?php foreach ($flavors as $f) echo '<li>' . esc_html($f) . '</li>'; ?></ul><?php endif; ?>
				<?php if ($extras) : ?><p class="sf-extras-label">Also available</p><ul class="sf-chips sf-extras"><?php foreach ($extras as $f) echo '<li>' . esc_html($f) . '</li>'; ?></ul><?php endif; ?>
				<?php if ($s['note']) echo '<p class="sf-note">' . esc_html($s['note']) . '</p>'; ?>
				<div class="actions">
					<?php if (function_exists('sas_button')) sas_button('pickup', 'btn', 'Order This Month’s Flavors'); ?>
					<?php if ($s['link']) printf('<a class="btn alt" href="%s" target="_blank" rel="noopener">%s</a>', esc_url($s['link']), esc_html($s['link_label'] ?: 'See the announcement')); ?>
				</div>
			</div>
		</div>
		<?php
		if ($a['photos'] === 'yes') {
			$cards = []; $seen = [];
			foreach (array_merge($flavors, $extras) as $f) {
				$p = self::photo_for($f);
				if (!$p || isset($seen[$p['url']])) continue;
				$seen[$p['url']] = 1; $cards[] = [$f, $p];
				if (count($cards) >= max(1, (int) $a['limit'])) break;
			}
			if ($cards) {
				echo '<ul class="sf-cards" aria-label="' . esc_attr($title . ' photos') . '">';
				foreach ($cards as [$f, $p]) echo '<li><figure>' . self::img($p, 'medium_large', ['alt' => $f . ' from Sugar & Sass']) . '<figcaption>' . esc_html($f) . '</figcaption></figure></li>';
				echo '</ul>';
			}
		}
		return ob_get_clean();
	}

	static function gallery_shortcode($atts) {
		$a = shortcode_atts(['limit' => 0, 'badge' => 'yes'], $atts, 'sass_flavor_gallery');
		self::enqueue();
		$rows = self::gallery(); if (!$rows) return '';
		$current = [];
		if ($a['badge'] === 'yes') foreach (array_merge(self::flavors(), self::extras()) as $f) { $p = self::photo_for($f); if ($p) $current[$p['url']] = 1; }
		// Current-month flavors first, then the rest in the owner's order.
		usort($rows, function ($x, $y) use ($current) { return (int) isset($current[$y['url']]) - (int) isset($current[$x['url']]); });
		if ((int) $a['limit'] > 0) $rows = array_slice($rows, 0, (int) $a['limit']);
		$out = '<ul class="sf-gallery">';
		foreach ($rows as $r) {
			$now = isset($current[$r['url']]);
			$out .= '<li' . ($now ? ' class="is-current"' : '') . '><figure>' . self::img($r, 'medium_large', ['alt' => $r['name'] . ' from Sugar & Sass bakery']) . '<figcaption>' . esc_html($r['name']) . ($now ? ' <span class="sf-badge">On the menu this month</span>' : '') . '</figcaption></figure></li>';
		}
		return $out . '</ul>';
	}

	/* ----------------------------------------------------------------- admin */

	static function menu() {
		add_menu_page('Monthly Flavors', 'Monthly Flavors', 'edit_pages', 'sas-monthly-flavors', [__CLASS__, 'screen'], 'dashicons-carrot', 26);
	}

	static function admin_assets($hook) {
		if ($hook !== 'toplevel_page_sas-monthly-flavors') return;
		wp_enqueue_media();
		wp_enqueue_script('sass-flavors-admin', plugins_url('assets/admin.js', __FILE__), ['jquery', 'jquery-ui-sortable'], self::VERSION, true);
		wp_enqueue_style('sass-flavors-admin', plugins_url('assets/admin.css', __FILE__), [], self::VERSION);
	}

	static function stale_notice() {
		if (!current_user_can('edit_pages') || !self::is_stale()) return;
		$screen = function_exists('get_current_screen') ? get_current_screen() : null;
		if ($screen && !in_array($screen->id, ['dashboard', 'toplevel_page_sas-monthly-flavors'], true)) return;
		printf('<div class="notice notice-warning"><p><strong>Monthly flavors:</strong> the website still shows the <strong>%s</strong> list. <a href="%s">Update it for %s</a>.</p></div>',
			esc_html(self::month_label() ?: 'previous'), esc_url(admin_url('admin.php?page=sas-monthly-flavors')), esc_html(wp_date('F')));
	}

	static function screen() {
		if (!current_user_can('edit_pages')) return;
		$s = self::settings(); $flyer = self::flyer(); ?>
		<div class="wrap sf-admin">
			<h1>Monthly Flavors</h1>
			<?php if (isset($_GET['saved'])) echo '<div class="notice notice-success is-dismissible"><p>Saved! The website now shows <strong>' . esc_html(self::title()) . '</strong>. <a href="' . esc_url(home_url('/')) . '" target="_blank">View site</a></p></div>'; ?>
			<p class="sf-intro">Each month: pick the month, upload the new flavor list picture, and paste the flavor names (one per line). Flavor names with a matching photo in the gallery below show up as photo cards automatically.</p>
			<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
				<?php wp_nonce_field('sas_save_flavors'); ?><input type="hidden" name="action" value="sas_save_flavors">
				<div class="sf-admin-grid">
					<div class="sf-box">
						<h2>1. This month’s list</h2>
						<table class="form-table" role="presentation">
							<tr><th><label for="sf-month">Month</label></th><td><input type="month" id="sf-month" name="month" value="<?php echo esc_attr($s['month']); ?>" required></td></tr>
							<tr><th><label for="sf-title">Heading</label></th><td><input type="text" id="sf-title" class="regular-text" name="title" value="<?php echo esc_attr($s['title']); ?>" placeholder="<?php echo esc_attr(self::month_label() . ' Flavors'); ?>"><p class="description">Leave blank to use “[Month] Flavors”.</p></td></tr>
							<tr><th><label for="sf-flavors">Flavors</label></th><td><textarea id="sf-flavors" name="flavors" rows="11" class="large-text"><?php echo esc_textarea($s['flavors']); ?></textarea><p class="description">One flavor per line. Typed out so Google and screen readers can read the list.</p></td></tr>
							<tr><th><label for="sf-extras">Also available</label></th><td><textarea id="sf-extras" name="extras" rows="3" class="large-text"><?php echo esc_textarea($s['extras']); ?></textarea><p class="description">Optional: soups, chili, drinks, etc.</p></td></tr>
							<tr><th><label for="sf-note">Short note</label></th><td><input type="text" id="sf-note" class="large-text" name="note" value="<?php echo esc_attr($s['note']); ?>"></td></tr>
						</table>
					</div>
					<div class="sf-box">
						<h2>2. Flavor list picture</h2>
						<div class="sf-flyer-preview" data-sf-flyer-preview><?php if ($flyer) echo '<img src="' . esc_url($flyer['url']) . '" alt="">'; else echo '<p>No picture selected.</p>'; ?></div>
						<input type="hidden" name="flyer_id" value="<?php echo esc_attr((int) $s['flyer_id']); ?>" data-sf-flyer-id>
						<p><button type="button" class="button button-primary" data-sf-choose-flyer>Choose or upload picture</button> <button type="button" class="button" data-sf-clear-flyer>Remove</button></p>
						<p><label for="sf-flyer-url">Or paste the picture’s link</label><br><input type="url" id="sf-flyer-url" class="large-text" name="flyer_url" value="<?php echo esc_attr($s['flyer_url']); ?>" data-sf-flyer-url placeholder="https://eatsugarandsass.com/wp-content/uploads/..."></p>
						<h3>Optional button</h3>
						<p><label for="sf-link">Link (e.g. the Facebook or Instagram post)</label><br><input type="url" id="sf-link" class="large-text" name="link" value="<?php echo esc_attr($s['link']); ?>"></p>
						<p><label for="sf-link-label">Button text</label><br><input type="text" id="sf-link-label" class="regular-text" name="link_label" value="<?php echo esc_attr($s['link_label']); ?>" placeholder="See the announcement"></p>
					</div>
				</div>
				<div class="sf-box">
					<h2>3. Flavor photo gallery</h2>
					<p class="description">Drag to reorder. The name is used as the caption and to match this month’s flavors.</p>
					<ul class="sf-rows" data-sf-rows>
						<?php foreach (self::gallery() as $i => $r) self::row_html($i, $r); ?>
					</ul>
					<p><button type="button" class="button" data-sf-add-photos>Add photos</button></p>
					<script type="text/html" id="tmpl-sf-row"><?php self::row_html('__i__', ['id' => '__id__', 'url' => '__url__', 'name' => '__name__']); ?></script>
				</div>
				<?php submit_button('Save Monthly Flavors'); ?>
			</form>
		</div>
	<?php }

	static function row_html($i, $r) { ?>
		<li class="sf-row">
			<span class="sf-handle dashicons dashicons-menu" aria-hidden="true"></span>
			<img src="<?php echo esc_attr($r['url']); ?>" alt="" loading="lazy">
			<input type="hidden" name="gallery[<?php echo esc_attr($i); ?>][id]" value="<?php echo esc_attr($r['id']); ?>">
			<input type="hidden" name="gallery[<?php echo esc_attr($i); ?>][url]" value="<?php echo esc_attr($r['url']); ?>">
			<label class="screen-reader-text" for="sf-name-<?php echo esc_attr($i); ?>">Flavor name</label>
			<input type="text" id="sf-name-<?php echo esc_attr($i); ?>" name="gallery[<?php echo esc_attr($i); ?>][name]" value="<?php echo esc_attr($r['name']); ?>" class="regular-text">
			<button type="button" class="button-link sf-remove" data-sf-remove>Remove</button>
		</li>
	<?php }

	static function save() {
		if (!current_user_can('edit_pages')) wp_die('Access denied.');
		check_admin_referer('sas_save_flavors');
		$p = wp_unslash($_POST);
		$month = preg_match('/^\d{4}-\d{2}$/', $p['month'] ?? '') ? $p['month'] : wp_date('Y-m');
		$gallery = [];
		foreach ((array) ($p['gallery'] ?? []) as $r) {
			$id = absint($r['id'] ?? 0); $url = esc_url_raw($r['url'] ?? '');
			if ($id && !$url) $url = (string) wp_get_attachment_url($id);
			if (!$url) continue;
			$name = sanitize_text_field($r['name'] ?? '');
			$gallery[] = ['id' => $id, 'url' => $url, 'name' => $name !== '' ? $name : self::name_from_file($url)];
		}
		$flyer_id = absint($p['flyer_id'] ?? 0); $flyer_url = esc_url_raw($p['flyer_url'] ?? '');
		if ($flyer_id && $flyer_url && wp_get_attachment_url($flyer_id) !== $flyer_url) $flyer_id = (int) attachment_url_to_postid($flyer_url);
		update_option(self::OPT, [
			'month' => $month,
			'title' => sanitize_text_field($p['title'] ?? ''),
			'flyer_id' => $flyer_id,
			'flyer_url' => $flyer_url,
			'link' => esc_url_raw($p['link'] ?? ''),
			'link_label' => sanitize_text_field($p['link_label'] ?? ''),
			'flavors' => sanitize_textarea_field($p['flavors'] ?? ''),
			'extras' => sanitize_textarea_field($p['extras'] ?? ''),
			'note' => sanitize_text_field($p['note'] ?? ''),
			'gallery' => $gallery,
		], false);
		delete_transient(self::RESOLVED);
		do_action('sas_flavors_saved');
		do_action('litespeed_purge_all'); // so visitors see the new list right away
		wp_safe_redirect(admin_url('admin.php?page=sas-monthly-flavors&saved=1')); exit;
	}
}
SAS_Monthly_Flavors::init();
