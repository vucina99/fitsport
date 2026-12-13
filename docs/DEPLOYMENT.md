# Fit Sport Pančevo: deployment and launch checklist

## Runtime
- PHP 8.3+ (developed on 8.5) with extensions: pdo_mysql, mbstring, intl, gd (WebP support), fileinfo, openssl, bcmath, zip.
- MySQL 8.x (production). SQLite is used for local development and tests only.
- Node.js 22+ for building assets and for the SSR server.
- Redis is optional. When available set `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`, `SESSION_DRIVER=redis`.

## Environment (`.env`)
`.env.production` in the project root (not in git) is the ready production file: upload it to the server as `.env` and fill in the values marked TODO (database, SMTP, first admin). It sets at least:

| Key | Value |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | `php artisan key:generate` (once, keep it stable: IP hashes depend on it) |
| `APP_URL` | `https://fitsport.co.rs` (canonical host without www, HTTPS is forced in production) |
| `DB_*` | MySQL credentials (never commit them) |
| `MAIL_*`, `MAIL_FROM_ADDRESS` | real SMTP account |
| `FITSPORT_COMPLAINT_EMAIL`, `FITSPORT_CONTACT_EMAIL` | where notifications go |
| `FITSPORT_SHOW_DEMO` | `false` in production |
| `FITSPORT_ENGLISH_APPROVED` | `true` once the English copy in `resources/content` has been reviewed; until then English pages stay noindex |
| `SEO_ALLOW_INDEXING` | `true` only on the live domain, `false` on staging |
| `SESSION_SECURE_COOKIE` | `true` |
| `LOG_LEVEL` | `warning` (with `LOG_STACK=daily`) |
| `INERTIA_SSR_ENABLED` | `true` |
| `TRANSLATION_PROVIDER` | `null` (manual) or `anthropic` with `ANTHROPIC_API_KEY` |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | only for the first `db:seed`, remove afterwards |

## First deploy
```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build          # client bundle + SSR bundle (bootstrap/ssr)
php artisan migrate --force
php artisan db:seed --force      # first deploy only: the first admin (and sample news)
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
```
The site's content (clubs, prices, timetable, FAQ, gallery, page copy, redirects) lives in `resources/content` and ships with the code: a deploy is all it takes to change it. Only news, messages, complaints and user accounts live in the database.

Do not upload `public/hot` (it exists only while `npm run dev` runs locally; on the server it makes every page load scripts from a dev server that is not there), the local `.env`, `node_modules` or `storage/logs`. If you upload files by FTP instead of git, build locally with `npm run build` first and upload `public/build` and `bootstrap/ssr`.

## Every deploy
```bash
git pull && composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan inertia:stop-ssr     # the process manager starts it again
```
The migration `2026_12_03_100000_move_site_content_to_code` (first deploy after 03.12.2026) drops the old content tables, keeps the club id on messages and complaints, and deletes the uploaded club photos from `storage/app/public` (they now live in `public/img`). Uploaded news covers stay. Back up the database before running it.

## Processes
- Web server document root: `public/`. Apache `.htaccess` already redirects trailing slashes; the app also handles them.
- Scheduler: cron `* * * * * php /path/artisan schedule:run`. Every minute it empties the mail queue (`queue:work --stop-when-empty`), daily it prunes old messages and complaints, weekly it cleans failed jobs. Without this cron the form notifications are never sent (the messages are still saved in the admin).
- SSR server (VPS only): `php artisan inertia:start-ssr` under Supervisor, restarted after every deploy (`php artisan inertia:stop-ssr`), with `INERTIA_SSR_ENABLED=true`. Without it pages render in the browser; the SEO head (title, description, canonical, hreflang, structured data) is still server-rendered by Blade.
- On a VPS a permanent worker can replace the scheduled one: `php artisan queue:work --tries=3 --max-time=3600` under Supervisor/systemd.

## Google Tag Manager
- `GTM_ID` (e.g. `GTM-K599PR5R`) turns it on. It is printed once, in `resources/views/partials/google-tag-manager.blade.php` included by `app.blade.php`, early in the head of public pages; never on `/admin`.
- Consent Mode v2: analytics and ad storage start as `denied` (or the visitor's stored answer) and the cookie notice sends `consent update` plus the dataLayer event `fs_consent_update`.
- In the container: turn on Consent Overview (Admin → Container settings). Google tags respect consent on their own; every other tag (Meta Pixel as Custom HTML, etc.) needs "Require additional consent for tag to fire" with `ad_storage` (marketing) or `analytics_storage`. Inertia changes pages with pushState, so page views come from the GA4 "page changes based on browser history events" setting or a History Change trigger.

### Hostinger shared hosting (current)
- No long-running processes: `INERTIA_SSR_ENABLED=false`, and the queue is emptied by the scheduler.
- hPanel → Advanced → Cron Jobs, every minute: `/usr/bin/php /home/u285099598/domains/fitsport.co.rs/public_html/artisan schedule:run` (check the exact path in the File Manager).
- SMTP: `MAIL_HOST=smtp.hostinger.com`, `MAIL_PORT=465`, `MAIL_SCHEME=smtps`, user and password of the mailbox from hPanel → Emails.
- After changing `.env` run `php artisan config:cache` (or delete `bootstrap/cache/config.php`).

## Domain and redirects
- Hostinger (shared hosting): the project sits in `public_html`, so the web root is the project root, not `public/`. The `.htaccess` in the project root serves everything from `public/`: the site answers on `https://fitsport.co.rs/` and project files (`vendor`, `composer.json`, docs, `.env`) are not reachable. Old `/public/...` URLs get a 301 to the clean address. Upload that root `.htaccess` together with the rest, and purge the Hostinger CDN cache after changing it. On a host where the web root can point at `public/`, set it there; the root `.htaccess` is then never read.
- The canonical host is `https://fitsport.co.rs` (without www). `public/.htaccess` sends `www.fitsport.co.rs` and `http://` there with a single 301. On nginx do the same in the server block. The old site used www, so its indexed URLs reach the new pages through this redirect.
- Old URLs: the old site used the same Serbian slugs, so only `/politika-kolacica` needs a redirect; it and the later ones are in `resources/content/redirects.php`. `/api/treninzi` answers 410.
- After launch submit `https://fitsport.co.rs/sitemap.xml` in Google Search Console and Bing Webmaster Tools, and inspect the home page and the Big Fashion page with URL Inspection.

## Performance
Measured locally on 2026-11-22 with Playwright (Pixel 7 profile, 4x CPU slowdown, ~1.6 Mbit/s and 150 ms latency, gzip enabled): LCP 1.9 to 2.5 s, CLS 0.00 on home, Big Fashion, pricing and schedule. These are lab numbers, not field data; check PageSpeed Insights and the Search Console Core Web Vitals report after launch.

The numbers depend on the web server doing two things:
- Compress text responses (gzip or Brotli) for HTML, CSS, JS, JSON, SVG and XML. Without it the public CSS is 213 KB instead of about 33 KB.
- Serve `/build/*` (hashed file names) with `Cache-Control: public, max-age=31536000, immutable`.

On Apache both are already in `public/.htaccess` (they need `mod_deflate`, `mod_headers` and `mod_setenvif`, which are on by default on most hosts). On nginx enable `gzip` for those types and add a `location /build/` block with the same `Cache-Control` header.
Also enable OPcache in PHP-FPM (`opcache.enable=1`, `opcache.validate_timestamps=0` in production, reset on deploy).

What the app already does: SSR HTML, the two needed font files preloaded, admin-only Bootstrap components kept out of the public CSS, lazy-loaded page chunks and below-the-fold images, width/height on images.

## Backups
- Nightly MySQL dump with at least 14 days of retention, stored off the server.
- Back up `storage/app/public/media` (uploaded images) together with the database.
- Test a restore before launch.

## Privacy and retention
- Contact messages are deleted after `FITSPORT_RETENTION_CONTACT_MONTHS` (24), resolved or closed complaints after `FITSPORT_RETENTION_COMPLAINT_MONTHS` (36), activity logs after 24 months.
- IP addresses are never stored raw, only as an HMAC with the app key.
- Complaints are visible only to active admins, never in the sitemap, APIs or logs.
- No analytics script is loaded. If analytics are added later, use a privacy-friendly tool and load it only after consent.

## Launch checklist (owner approvals needed)
- [ ] Big Fashion: address, phone, email, opening hours, holiday hours, parking, payment terms, every price and its conditions.
- [ ] Misa: phone and email, then set `'verified' => true` in `resources/content/clubs.php`.
- [ ] Coach names and photos only with written consent.
- [ ] Partner names and logos (PanSport, Technogym) and any corporate client names only with permission.
- [ ] Real photos with usage rights, alt text in Serbian and English.
- [ ] Legal entity data and lawyer-reviewed privacy and cookie policies (`resources/content/pages.php`; a page with `'legal_draft' => true` stays a noindex draft).
- [ ] English review: a person checks the English copy in `resources/content`, then `FITSPORT_ENGLISH_APPROVED=true`. News posts are approved one by one in the admin.
- [ ] Turn `SEO_ALLOW_INDEXING=true` only on the live domain, then verify robots.txt and the sitemap.
- [ ] Google Business Profile details must match the website exactly.
