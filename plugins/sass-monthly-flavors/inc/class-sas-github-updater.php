<?php
/**
 * Sugar & Sass GitHub updater (v2).
 *
 * Shared by the theme and every plugin (each package ships an identical copy, so any one of them
 * can run alone). Packages opt in with the header:  Update URI: https://github.com/justthescript/SugarAndSass
 *
 * How it works: each GitHub release carries manifest.json plus one zip per package (built by build.sh).
 * WordPress asks this class for updates through the core "update_plugins_github.com" /
 * "update_themes_github.com" filters; we answer from the latest release's manifest.
 *
 * Freshness: the manifest is cached for 1 hour for background checks, at most 2 minutes while
 * Dashboard > Updates is open, and "Check again" always refetches it and makes WordPress re-run
 * its own plugin/theme checks (WordPress otherwise skips a check made within 60 seconds of the last one).
 *
 * Edit the copy in /shared, then run build.sh, which copies it into every package.
 * When changing behavior, bump the class suffix so the newest copy wins over older ones still installed.
 */
if (!defined('ABSPATH')) exit;

if (!class_exists('SAS_GitHub_Updater_2')) {
	final class SAS_GitHub_Updater_2 {
		const REPO = 'https://github.com/justthescript/SugarAndSass';
		const CACHE = 'sas_github_manifest';
		const TTL = HOUR_IN_SECONDS;
		const UPDATES_SCREEN_TTL = 2 * MINUTE_IN_SECONDS;

		static function boot() {
			static $booted = false;
			if ($booted) return;
			$booted = true;
			self::retire_v1();
			add_action('init', [__CLASS__, 'retire_v1'], 0); // in case an older copy loads after this one
			add_filter('update_plugins_github.com', [__CLASS__, 'plugin_update'], 10, 3);
			add_filter('update_themes_github.com', [__CLASS__, 'theme_update'], 10, 3);
			add_filter('plugins_api', [__CLASS__, 'plugin_info'], 20, 3);
			add_action('upgrader_process_complete', [__CLASS__, 'after_upgrade'], 10, 2);
			add_action('load-update-core.php', [__CLASS__, 'check_again'], 1);
		}

		/** Older packages ship v1 of this class; unhook it so its longer cache can't hide new releases. */
		static function retire_v1() {
			if (!class_exists('SAS_GitHub_Updater_1', false)) return;
			remove_filter('update_plugins_github.com', ['SAS_GitHub_Updater_1', 'plugin_update'], 10);
			remove_filter('update_themes_github.com', ['SAS_GitHub_Updater_1', 'theme_update'], 10);
			remove_filter('plugins_api', ['SAS_GitHub_Updater_1', 'plugin_info'], 20);
			remove_action('upgrader_process_complete', ['SAS_GitHub_Updater_1', 'after_upgrade'], 10);
		}

		static function cache_age() {
			$c = get_site_transient(self::CACHE);
			return time() - (int) (is_array($c) ? ($c['_fetched'] ?? 0) : 0);
		}

		/**
		 * Dashboard > Updates: on "Check again", or when our info is more than 2 minutes old, drop our cache
		 * and make WordPress re-check right now instead of reusing a check from the last 60 seconds.
		 */
		static function check_again() {
			if (!current_user_can('update_plugins')) return;
			if (empty($_GET['force-check']) && self::cache_age() < self::UPDATES_SCREEN_TTL) return;
			delete_site_transient(self::CACHE);
			foreach (['update_plugins', 'update_themes'] as $t) {
				$c = get_site_transient($t);
				if (is_object($c)) { $c->last_checked = 0; set_site_transient($t, $c); }
			}
		}

		static function ours($data) { return isset($data['UpdateURI']) && untrailingslashit($data['UpdateURI']) === self::REPO; }

		/** Latest release manifest: {"packages": {"<slug>": {"version": "1.2.3", "file": "<zip>", "name": "..."}}}. */
		static function manifest() {
			static $mem = null;
			if ($mem !== null) return $mem;
			$cached = get_site_transient(self::CACHE);
			$max_age = doing_action('load-update-core.php') ? self::UPDATES_SCREEN_TTL : self::TTL;
			if (is_array($cached) && self::cache_age() < $max_age) return $mem = $cached;

			$res = wp_remote_get(self::REPO . '/releases/latest/download/manifest.json', ['timeout' => 10, 'redirection' => 5, 'headers' => ['Accept' => 'application/json']]);
			$body = is_wp_error($res) ? null : json_decode(wp_remote_retrieve_body($res), true);
			if (is_wp_error($res) || wp_remote_retrieve_response_code($res) !== 200 || !is_array($body) || empty($body['packages']) || !is_array($body['packages'])) {
				// Remember the failure briefly so a GitHub outage doesn't slow every admin page.
				$fail = ['packages' => [], '_fetched' => time(), '_error' => is_wp_error($res) ? $res->get_error_message() : 'HTTP ' . wp_remote_retrieve_response_code($res)];
				set_site_transient(self::CACHE, $fail, 10 * MINUTE_IN_SECONDS);
				return $mem = $fail;
			}
			$body['_fetched'] = time();
			set_site_transient(self::CACHE, $body, self::TTL);
			return $mem = $body;
		}

		static function package($slug) {
			$p = self::manifest()['packages'][$slug] ?? null;
			if (!is_array($p) || empty($p['version']) || empty($p['file']) || !preg_match('/^[A-Za-z0-9._-]+\.zip$/', $p['file'])) return null;
			$p['package'] = self::REPO . '/releases/latest/download/' . $p['file'];
			return $p;
		}

		static function plugin_update($update, $data, $file) {
			if (!self::ours($data)) return $update;
			$slug = dirname($file);
			$p = self::package($slug); if (!$p) return $update;
			return ['slug' => $slug, 'version' => $p['version'], 'url' => self::REPO, 'package' => $p['package'], 'requires_php' => $data['RequiresPHP'] ?? '', 'requires' => $data['RequiresWP'] ?? ''];
		}

		static function theme_update($update, $data, $stylesheet) {
			if (!self::ours($data)) return $update;
			$p = self::package($stylesheet); if (!$p) return $update;
			return ['theme' => $stylesheet, 'version' => $p['version'], 'url' => self::REPO . '/blob/main/CHANGELOG.md', 'package' => $p['package']];
		}

		/** "View details" popup for our plugins. */
		static function plugin_info($result, $action, $args) {
			if ($action !== 'plugin_information' || empty($args->slug)) return $result;
			$p = self::package($args->slug); if (!$p) return $result;
			return (object) [
				'name' => $p['name'] ?? $args->slug, 'slug' => $args->slug, 'version' => $p['version'],
				'author' => 'OmniScripts, Inc.', 'homepage' => self::REPO, 'download_link' => $p['package'],
				'sections' => ['changelog' => '<p>See the <a href="' . esc_url(self::REPO . '/blob/main/CHANGELOG.md') . '" target="_blank" rel="noopener">changelog on GitHub</a>.</p>'],
			];
		}

		/** After one of our packages updates: drop the manifest cache and purge LiteSpeed so visitors see the new version. */
		static function after_upgrade($upgrader, $opts) {
			if (($opts['action'] ?? '') !== 'update') return;
			$items = array_merge((array) ($opts['plugins'] ?? []), (array) ($opts['themes'] ?? []));
			$ours = false;
			foreach ($items as $item) {
				$slug = strpos($item, '/') !== false ? dirname($item) : $item;
				if (isset(self::manifest()['packages'][$slug])) { $ours = true; break; }
			}
			if (!$ours) return;
			delete_site_transient(self::CACHE);
			do_action('litespeed_purge_all');
		}
	}
}
SAS_GitHub_Updater_2::boot();
