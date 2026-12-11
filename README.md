# Fit Sport Pančevo

Bilingual (Serbian / English) marketing website for Fit Sport Pančevo, with a small admin for the inbox, news and accounts.

- Laravel 13, PHP 8.3+, MySQL (SQLite for local dev and tests)
- Inertia v3 + Vue 3 (Options API only) + TypeScript strict, server-side rendering for public pages
- Bootstrap 5.3 (themed SCSS subset) + custom CSS in `resources/css/`
- Archivo Variable (self-hosted, width axis) as the single type family

## Local setup
```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed          # set ADMIN_EMAIL / ADMIN_PASSWORD first to create an admin
npm install
npm run build                       # client + SSR bundles
php artisan serve                   # http://127.0.0.1:8000
node bootstrap/ssr/ssr.js           # optional SSR server on :13714
```
Sample news and the prices of a club that is not verified yet are visible locally because `FITSPORT_SHOW_DEMO` defaults to true when `APP_ENV=local`.

## Quality gates
| Command | What |
|---|---|
| `php artisan test` | PHPUnit feature + unit tests (SQLite in memory, `.env.testing`) |
| `npm run test:unit` | Vitest component and helper tests |
| `npm run typecheck` | vue-tsc strict |
| `npm run lint` | ESLint (Vue + TypeScript, Options API enforced) |
| `npm run build` | Vite client and SSR build |
| `npx playwright test` | E2E against `E2E_BASE_URL` (default `http://127.0.0.1:8010`) |
| `vendor/bin/pint --test` | PHP code style |

## Structure
- `app/Http/Controllers/Public`: thin controllers for the public site, `app/Http/Presenters/PublicPresenter.php` shapes props.
- `resources/content`: the site's content, in code: clubs, page copy, FAQ, prices, programmes and coaches, the weekly timetable, club photos, partners, contact details and old-URL redirects. Change a file and deploy; there is no database copy and no admin screen for it. `app/Content` reads these files.
- `public/img/big`, `public/img/oct`: club photos listed in `resources/content/gallery.php`. After adding one, run `php artisan fitsport:photo-sizes` and commit the small copies it writes (`sm/`, `md/`).
- `app/Http/Controllers/Admin`: the admin: contact messages, complaints and suggestions, news (with the cover upload) and user accounts. News save rules in `app/Services/Admin/ContentEditor.php`.
- `app/Support/LocalizedRoutes.php`: every public slug per locale. `app/Support/Seo`: canonical, hreflang, robots, JSON-LD.
- `app/Services`: domain services (One Pass offer, translations, news covers, complaints, contact messages, publishing rules).
- `resources/js/pages/{public,admin}`: Inertia pages. `resources/js/components`: UI. `lang/{sr,en}/ui.php`: interface strings.
- `database/seeders`: the first admin account (from env) and sample news.
- `docs/DEPLOYMENT.md`: production setup and launch checklist. `.claude/docs`: brief, architecture, audit of the old site.

## Content rules
- Serbian is the source language. English pages from `resources/content` are indexed while `FITSPORT_ENGLISH_APPROVED=true` (the default since the owner approved the English copy on 12.12.2026); `false` takes English out of the index. News posts have their own English approval in the admin: any Serbian edit sends the English version back to review, and publishing requires an approved English translation.
- A club that is not verified yet (`'verified' => false` in clubs.php) is public but noindex, without a map link or structured data, and its prices only show as demo.
- Sample news is flagged `is_demo`, labelled DEMO, noindex and excluded from the sitemap.
