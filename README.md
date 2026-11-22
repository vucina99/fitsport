# Fit Sport Pančevo

Bilingual (Serbian / English) marketing website and lightweight CMS for Fit Sport Pančevo.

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
Demo locations are visible locally because `FITSPORT_SHOW_DEMO` defaults to true when `APP_ENV=local`.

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
- `app/Http/Controllers/Admin`: CMS. Shared save rules in `app/Services/Admin/ContentEditor.php`.
- `app/Support/LocalizedRoutes.php`: every public slug per locale. `app/Support/Seo`: canonical, hreflang, robots, JSON-LD.
- `app/Services`: domain services (schedule, translations, media, complaints, publishing rules, cache).
- `resources/js/pages/{public,admin}`: Inertia pages. `resources/js/components`: UI. `lang/{sr,en}/ui.php`: interface strings.
- `database/seeders/Content`: editorial seed copy (Serbian source, English marked for review).
- `docs/DEPLOYMENT.md`: production setup and launch checklist. `.claude/docs`: brief, architecture, audit of the old site.

## Content rules
- Serbian is the source language. Any Serbian edit sends the English version back to review; publishing requires an approved English translation.
- Demo content (two placeholder locations, sample schedules, sample news) is flagged `is_demo`, labelled DEMO, noindex and excluded from the sitemap and structured data.
