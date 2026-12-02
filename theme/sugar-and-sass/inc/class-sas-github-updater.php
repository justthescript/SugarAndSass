<?php
/**
 * Sugar & Sass GitHub updater.
 *
 * Shared by the theme and every plugin (each package ships an identical copy, so any one of them
 * can run alone). Packages opt in with the header:  Update URI: https://github.com/justthescript/SugarAndSass
 *
 * How it works: each GitHub release carries manifest.json plus one zip per package (built by build.sh).
 * WordPress asks this class for updates through the core "update_plugins_github.com" /
 * "update_themes_github.com" filters; we answer from the manifest of the latest release,
 * cached for 6 hours (Dashboard > Updates > "Check again" refreshes it).
 *
 * Edit the copy in /shared, then run build.sh, which copies it into every package.
 */
if (!defined('ABSPATH')) exit;

if (!class_exists('SAS_GitHub_Updater_1')) {
	final class SAS_GitHub_Updater_1 {
		const REPO = 'https://github.com/justthescript/SugarAndSass';
		const CACHE = 'sas_github_manifest';
		const TTL = 6 * HOUR_IN_SECONDS;

		static function boot() {
			static $booted = false;
			if ($booted) return;
			$booted = true;
			add_filter('update_plugins_github.com', [__CLASS__, 'plugin_update'], 10, 3);
			add_filter('update_themes_github.com', [__CLASS__, 'theme_update'], 10, 3);
			add_filter('plugins_api', [__CLASS__, 'plugin_info'], 20, 3);
			add_action('upgrader_process_complete', [__CLASS__, 'after_upgrade'], 10, 2);
		}

		static function ours($data) { return isset($data['UpdateURI']) && untrailingslashit($data['UpdateURI']) === self::REPO; }

		/** Latest release manifest: {"packages": {"<slug>": {"version": "1.2.3", "file": "<zip>", "name": "..."}}}. */
		static function manifest() {
			static $mem = null;
			if ($mem !== null) return $mem;
			$force = is_admin() && isset($_GET['force-check']);
			$cached = get_site_transient(self::CACHE);
			if (!$force && is_array($cached)) return $mem = $cached;
			$res = wp_remote_get(self::REPO . '/releases/latest/download/manifest.json', ['timeout' => 10, 'redirection' => 5, 'headers' => ['Accept' => 'application/json']]);
			$body = is_wp_error($res) ? null : json_decode(wp_remote_retrieve_body($res), true);
			if (wp_remote_retrieve_response_code($res) !== 200 || !is_array($body) || empty($body['packages']) || !is_array($body['packages'])) {
				// Remember the failure briefly so a GitHub outage doesn't slow every admin page.
				set_site_transient(self::CACHE, ['packages' => []], HOUR_IN_SECONDS);
				return $mem = ['packages' => []];
			}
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
			if ($update || !self::ours($data)) return $update;
			$slug = dirname($file);
			$p = self::package($slug); if (!$p) return $update;
			return ['slug' => $slug, 'version' => $p['version'], 'url' => self::REPO, 'package' => $p['package'], 'requires_php' => $data['RequiresPHP'] ?? '', 'requires' => $data['RequiresWP'] ?? ''];
		}

		static function theme_update($update, $data, $stylesheet) {
			if ($update || !self::ours($data)) return $update;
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
SAS_GitHub_Updater_1::boot();
