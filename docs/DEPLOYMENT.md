# Fit Sport Pančevo: deployment and launch checklist

## Runtime
- PHP 8.3+ (developed on 8.5) with extensions: pdo_mysql, mbstring, intl, gd (WebP support), fileinfo, openssl, bcmath, zip.
- MySQL 8.x (production). SQLite is used for local development and tests only.
- Node.js 22+ for building assets and for the SSR server.
- Redis is optional. When available set `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`, `SESSION_DRIVER=redis`.

## Environment (`.env`)
Copy `.env.example` and set at least:

| Key | Value |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | `php artisan key:generate` (once, keep it stable: IP hashes depend on it) |
| `APP_URL` | `https://www.fitsport.co.rs` (canonical host, HTTPS is forced in production) |
| `DB_*` | MySQL credentials (never commit them) |
| `MAIL_*`, `MAIL_FROM_ADDRESS` | real SMTP account |
| `FITSPORT_COMPLAINT_EMAIL`, `FITSPORT_CONTACT_EMAIL` | where notifications go |
| `FITSPORT_SHOW_DEMO` | `false` in production |
| `FITSPORT_DEMO_PREVIEW_REQUIRES_AUTH` | `true` |
| `SEO_ALLOW_INDEXING` | `true` only on the live domain, `false` on staging |
| `INERTIA_SSR_ENABLED` | `true` |
| `TRANSLATION_PROVIDER` | `null` (manual) or `anthropic` with `ANTHROPIC_API_KEY` |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | only for the first `db:seed`, remove afterwards |

## First deploy
```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build          # client bundle + SSR bundle (bootstrap/ssr)
php artisan migrate --force
php artisan db:seed --force      # first deploy only: seeds content and the first admin
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
```
Re-running the seeders overwrites seeded rows with the copy in `database/seeders/Content`. Do not re-seed production after editors have changed content.

## Processes
- Web server document root: `public/`. Apache `.htaccess` already redirects trailing slashes; the app also handles them.
- Queue worker (mails, translation drafts): `php artisan queue:work --tries=3 --max-time=3600` under Supervisor/systemd.
- SSR server: `php artisan inertia:start-ssr` (or `node bootstrap/ssr/ssr.js`) under Supervisor; restart it after every deploy (`php artisan inertia:stop-ssr`). If it is down, pages still render client side and the SEO head is still server-rendered by Blade.
- Scheduler: cron `* * * * * php /path/artisan schedule:run` (daily retention pruning, weekly failed-job cleanup).

## Domain and redirects
- Choose one canonical host (`https://www.fitsport.co.rs`) and 301 the apex `fitsport.co.rs` and `http://` to it at the web server or CDN.
- Old URLs: the old site used the same Serbian slugs, so only `/politika-kolacica` needs a redirect (seeded, editable in the CMS under "SEO i preusmerenja"). `/api/treninzi` answers 410.
- After launch submit `https://www.fitsport.co.rs/sitemap.xml` in Google Search Console and Bing Webmaster Tools, and inspect the home page and the Big Fashion page with URL Inspection.

## Performance
Measured locally on 2026-11-22 with Playwright (Pixel 7 profile, 4x CPU slowdown, ~1.6 Mbit/s and 150 ms latency, gzip enabled): LCP 1.9 to 2.5 s, CLS 0.00 on home, Big Fashion, pricing and schedule. These are lab numbers, not field data; check PageSpeed Insights and the Search Console Core Web Vitals report after launch.

The numbers depend on the web server doing two things:
- Compress text responses (gzip or Brotli) for HTML, CSS, JS, JSON, SVG and XML. Without it the public CSS is 213 KB instead of about 33 KB.
- Serve `/build/*` (hashed file names) with `Cache-Control: public, max-age=31536000, immutable`.

Apache example (`public/.htaccess` or vhost):
```apache
<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/html text/css text/plain application/javascript application/json image/svg+xml application/xml
</IfModule>
<IfModule mod_headers.c>
    <LocationMatch "^/build/">
        Header set Cache-Control "public, max-age=31536000, immutable"
    </LocationMatch>
</IfModule>
```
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
- [ ] Decide what happens to the two demo locations (Nova Misa, Zagrebačka): confirm real name, address and data, or keep them as unpublished drafts.
- [ ] Coach names and photos only with written consent.
- [ ] Partner names and logos (PanSport, Technogym) and any corporate client names only with permission.
- [ ] Real photos with usage rights, alt text in Serbian and English.
- [ ] Legal entity data and lawyer-reviewed privacy policy, cookie policy and terms. Approve them in the CMS (they stay noindex drafts until then).
- [ ] English review: every record marked "needs review" in the CMS translation queue must be checked by a person.
- [ ] Turn `SEO_ALLOW_INDEXING=true` only on the live domain, then verify robots.txt and the sitemap.
- [ ] Google Business Profile details must match the website exactly.
