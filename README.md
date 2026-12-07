# Sugar & Sass — WordPress site

Theme and plugins for [eatsugarandsass.com](https://eatsugarandsass.com), the cinnamon roll bakery at 186 S West St, Crown Point, IN.

| Folder | What it is | Version |
|---|---|---|
| `theme/sugar-and-sass` | Custom theme: pages, hours, SEO/schema, owner photos | 2.5.0 |
| `plugins/sass-monthly-flavors` | Monthly flavor list + flavor photo gallery, managed in **WP admin › Monthly Flavors** | 1.0.2 |
| `plugins/sass-square-bridge` | Read-only Square catalog display + Square pickup ordering links | 1.4.1 |
| `plugins/sass-insights` | Cookie-free visitor tracking (site + Square store), Square online orders & abandoned carts, **WP admin › Insights** dashboard | 1.0.0 |
| `plugins/sass-ads-tracking` | Paste-in IDs for Google Tag Manager / GA4 / Google Ads / Meta Pixel, conversion events, cookie consent banner, **Settings › Ads & Tracking** | 1.0.0 |
| `plugins/sass-large-order-inquiries` | Catering / large order inquiry form, private tracker, emails | 1.2.2 |

Each folder has its own `README.txt` with setup details.

## Install (first time only)

1. Download the zips: Releases → latest → assets (or Actions → latest run → `sugar-and-sass-install-zips`, or `./build.sh` locally).
2. Back up the site.
3. **Theme:** Appearance › Themes › Add New › Upload → `sugar-and-sass-vX.zip` → *Replace current with uploaded*.
4. **Plugins:** Plugins › Add New › Upload Plugin → each plugin zip → *Replace current with uploaded*, then activate.

After that, never upload zips again: updates come through WordPress.

## Releasing an update

1. Make changes, then bump the `Version:` header of each package you changed
   (theme `style.css`, plugin main file, plus `SAS_THEME_VERSION` / `VERSION` constants and enqueue versions).
2. Run `./build.sh` (copies the shared updater into every package, checks everything builds), commit, push to `main`.
3. GitHub Actions notices a version went up and publishes a Release with the zips + `manifest.json`
   (no tagging needed; pushing a `v*` tag also forces a release). Pushes without a version bump don't release.
4. On the site: **Dashboard › Updates** → *Check again* → select the Sugar & Sass items → *Update*.
   (Or enable *auto-updates* for them on the Plugins/Themes screens.) WordPress checks GitHub on its own about twice a day.

Only packages whose version went up show an update. LiteSpeed Cache is purged automatically after an update,
after saving Monthly Flavors and after saving Bakery Details in the Customizer.

**How the updater works:** each package has `Update URI: https://github.com/justthescript/SugarAndSass` and ships
`inc/class-sas-github-updater.php` (edit the master copy in `shared/`). It reads
`releases/latest/download/manifest.json` (cached 1 h; "Check again" always refetches) through WordPress's built-in `update_plugins_github.com` /
`update_themes_github.com` hooks and downloads the zip from the same release. No tokens or server access needed
because the repo is public. If the repo is ever made private, the updater will need a token.

## Updating the monthly flavors (owner task)

WP admin › **Monthly Flavors** → set month → upload the new flavor list picture → type the flavors one per line → Save.
The homepage and Specials page update right away. A reminder shows on the Dashboard when a new month starts.

## Where things live

- Contact info, hours, ordering links, social links, hero photo: **Appearance › Customize › Bakery Details**
- Square connection: **Settings › Square Integration**
- Catering inquiry email + options: **Large Orders › Settings**
- Visitor + order dashboard, Square snippet, tracking settings: **Insights**
- Ad agency tracking IDs (Google Tag Manager, GA4, Google Ads, Meta Pixel) + cookie banner: **Settings › Ads & Tracking**
- Page photos: `sas_photo('File.jpg', 'alt text')` calls in `theme/sugar-and-sass/page-*.php` (files from `wp-content/uploads/2026/12/`)

## Development notes

- No build step for code; `build.sh` syncs the shared updater, zips folders and writes the manifest. CI runs `php -l`, `node --check` and checks the updater copies are in sync on every push.
- Bump the `Version:` header (theme `style.css`, plugin main file) and the matching constant/enqueue version when you change CSS/JS so caches refresh.
- *Our Story* copy is approved by the owners (Dec 2026).
- Privacy Policy text lives in `theme/sugar-and-sass/page-privacy-policy.php`; update it if forms, tracking or third-party services change.
