# Sugar & Sass — WordPress site

Theme and plugins for [eatsugarandsass.com](https://eatsugarandsass.com), the cinnamon roll bakery at 186 S West St, Crown Point, IN.

| Folder | What it is | Version |
|---|---|---|
| `theme/sugar-and-sass` | Custom theme: pages, hours, SEO/schema, owner photos | 2.3.0 |
| `plugins/sass-monthly-flavors` | Monthly flavor list + flavor photo gallery, managed in **WP admin › Monthly Flavors** | 1.0.0 |
| `plugins/sass-square-bridge` | Read-only Square catalog display + Square pickup ordering links | 1.3.0 |
| `plugins/sass-large-order-inquiries` | Catering / large order inquiry form, private tracker, emails | 1.2.0 |

Each folder has its own `README.txt` with setup details.

## Install / update on WordPress

1. Get the zips:
   - **From GitHub:** Actions tab → latest "Lint & build" run → download `sugar-and-sass-install-zips`. Pushing a tag like `v2.3.0` also attaches the zips to a Release.
   - **Locally:** `./build.sh` → `dist/`
2. Back up the site.
3. **Theme:** Appearance › Themes › Add New › Upload → `sugar-and-sass-theme-vX.zip` → *Replace current with uploaded*.
4. **Plugins:** Plugins › Add New › Upload Plugin → each plugin zip → *Replace current with uploaded*, then activate.
5. Clear any page cache.

## Updating the monthly flavors (owner task)

WP admin › **Monthly Flavors** → set month → upload the new flavor list picture → type the flavors one per line → Save.
The homepage and Specials page update right away. A reminder shows on the Dashboard when a new month starts.

## Where things live

- Contact info, hours, ordering links, social links, hero photo: **Appearance › Customize › Bakery Details**
- Square connection: **Settings › Square Integration**
- Catering inquiry email + options: **Large Orders › Settings**
- Page photos: `sas_photo('File.jpg', 'alt text')` calls in `theme/sugar-and-sass/page-*.php` (files from `wp-content/uploads/2026/12/`)

## Development notes

- No build step for code; `build.sh` just zips folders. CI runs `php -l` and `node --check` on every push.
- Bump the `Version:` header (theme `style.css`, plugin main file) and the matching constant/enqueue version when you change CSS/JS so caches refresh.
- Before launch: *Our Story* copy is still placeholder and needs owner approval.
