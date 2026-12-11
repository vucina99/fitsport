# Fit Sport architecture contract (shared by all agents)

Decided 2026-11-21 by the lead agent. Change only through the lead agent.

## Stack
- Laravel 13.43, PHP 8.5 (local), PHPUnit 12 (no Pest), SQLite for local dev/tests (WAMP MySQL service is stopped and needs admin rights to start); all migrations must stay MySQL 8 compatible (no SQLite-only SQL, explicit string lengths on indexed columns, json columns).
- Inertia v3 (`inertiajs/inertia-laravel` 3.7, `@inertiajs/vue3` 3.11), Vue 3.5 Options API only (`defineComponent`), TypeScript strict, Vite 8, Bootstrap 5.3 CSS + custom CSS in `resources/css/`. No Tailwind.
- Ziggy (`tightenco/ziggy`) for admin route URLs. Public localized URLs are generated server-side and passed as props.
- `spatie/laravel-translatable` for translatable JSON columns `{"sr": "...", "en": "..."}`.
- `symfony/html-sanitizer` for rich text, `intervention/image` (GD) for uploads (resize, WebP variants, EXIF stripped by re-encoding).

## Locales and URLs
- `sr` (primary, root, `<html lang="sr-Latn-RS">`, hreflang `sr-RS`) and `en` (`/en` prefix, hreflang `en`). x-default points to the SR URL.
- Page keys and slugs (registry: `App\Support\LocalizedRoutes`):

| key | sr | en |
|---|---|---|
| home | `/` | `/en` |
| about | `/o-nama` | `/en/about` |
| locations | `/lokacije` | `/en/locations` |
| locations.show | `/lokacije/{location:slug}` | `/en/locations/{location:slug}` |
| pricing | `/cenovnik` | `/en/pricing` |
| trainings | `/treninzi` | `/en/trainings` |
| schedule | `/raspored` | `/en/schedule` |
| equipment | `/oprema` | `/en/equipment` |
| gallery | `/galerija` | `/en/gallery` |
| corporate | `/korporativni-fitnes` | `/en/corporate-fitness` |
| partners | `/partneri` | `/en/partners` |
| faq | `/faq` | `/en/faq` |
| news | `/novosti` | `/en/news` |
| news.show | `/novosti/{slug}` | `/en/news/{slug}` (slug per locale: `slug->sr`, `slug->en`) |
| contact | `/kontakt` | `/en/contact` (POST same path) |
| feedback | `/zalbe-i-sugestije` | `/en/feedback` (POST same path) |
| privacy | `/politika-privatnosti` | `/en/privacy-policy` |
| cookies | `/kolacici` | `/en/cookies` |
| terms | `/uslovi-koriscenja` | `/en/terms` |

- Route names: `sr.{key}` and `en.{key}`. `sitemap.xml` and `robots.txt` are dynamic routes. Admin lives under `/admin` (Serbian UI, not localized), route names `admin.*`.
- Old-site URLs are handled by `resources/content/redirects.php` + `HandleRedirects` middleware (301, no chains).

## Content in code (owner, 03.12.2026)
- The site's content is not edited in the admin and has no database tables: clubs (`clubs.php`), page copy (`pages.php`), FAQ (`faq.php`), prices (`pricing.php`), programmes and coaches (`programmes.php`), the fixed weekly timetable (`timetable.php`), club photos (`gallery.php`, files in `public/img/big` and `public/img/oct`), partners, site contact details and profiles (`site.php`) and old-URL redirects (`redirects.php`), all in `resources/content`. Changes go through code and a deploy.
- `app/Content` reads them: `ContentFiles` (singleton, one `require` per file per request; tests replace a file with `set()`), `Clubs`/`Club`, `Gallery`/`Photo`, `Pages`/`Page` (also FAQ and partners), `PriceList`/`PricePlan`, `Programmes`/`Programme`, `Timetable`/`ClassSlot`, `SiteSettings`. `PublicPresenter` turns them into the same props the Vue pages always had.
- Club photos: the grid loads `sm/` (480 px) and `md/` (960 px) copies written by `php artisan fitsport:photo-sizes`; only the lightbox loads the full photo.
- The timetable is the same every week: the schedule shows it on the current week's dates, with filters but no week navigation.
- Club ids in `clubs.php` are stable: contact messages and complaints store them in `location_id`.

## Content visibility rules (critical)
- Rows marked `'hidden' => true` (FAQ, partners, programmes, coaches) wait for the owner and never render; their `note` says what to confirm.
- A club with `'verified' => false` (Misa) is public and in the menu, but noindex, without map link, ExerciseGym markup or sitemap entry, and its prices count as demo.
- `config('fitsport.show_demo_content')` (env `FITSPORT_SHOW_DEMO`, default `true` only when `APP_ENV=local`) controls whether demo content renders publicly: sample news and the prices of an unverified club. Demo content carries a visible DEMO label.
- Any page that renders demo content gets `noindex, nofollow`.
- JSON-LD `ExerciseGym` only for verified clubs. Organization JSON-LD only from values listed under `verified` in `site.php`.
- English pages from `resources/content` are indexed with hreflang and in the sitemap while `config('seo.english_approved')` (env `FITSPORT_ENGLISH_APPROVED`, default true since the owner's approval on 12.12.2026) is on; off keeps them noindex.

## Translation workflow (news posts)
- News posts hold `translation_status`: `approved` | `needs_translation` | `machine_draft` | `needs_review`, plus `translation_reviewed_at`, `translation_reviewed_by`.
- `App\Contracts\TranslationProvider` (`isConfigured(): bool`, `translate(array $texts, string $from, string $to): array`). Bindings: `NullTranslationProvider` (default, not configured) and `AnthropicTranslationProvider` (env `TRANSLATION_PROVIDER=anthropic`, `ANTHROPIC_API_KEY`, `ANTHROPIC_TRANSLATION_MODEL`).
- `App\Services\Translation\TranslationWorkflow`:
  - SR changed, EN not edited: status `needs_translation`; if provider configured dispatch `TranslateContentJob` (queued) which writes EN drafts and sets `machine_draft`. Never sets `approved`.
  - EN edited and editor ticked confirmation: `approved` (+ reviewer/time).
  - EN edited without confirmation: `needs_review`.
- Publishing a post requires `translation_status=approved` (`PublishGuard`, `ContentEditor`).
- A post whose English is not approved shows its English text, but the EN page is `noindex` without hreflang.

## Data model (tables)
Only what changes day to day lives in the database:
- `users`: + `role` (`admin`|`editor`|`reception`), `is_active` bool, `last_login_at`. No registration routes at all.
- `news_posts`: slug* (json, unique per locale enforced in app), title*, excerpt*, body*, cover_media_id, status (`draft`|`scheduled`|`published`), published_at, author_id, is_demo, seo_title*, seo_description*, translation fields. Index (status, published_at).
- `media`: news covers only. disk, path, variants (json: {sm, md, lg} webp paths), mime, size, width, height, alt*, caption*, credit, license, source_url, is_demo, collection, sort_order, uploaded_by.
- `contact_messages`: name, email, phone, subject, message, location_id (club id from `clubs.php`, no foreign key), locale, consent_at, ip_hash (sha256 with app key, never raw IP), status (`new`|`read`|`archived`), read_at. Prunable after `fitsport.retention.contact_months` (default 24).
- `complaints`: reference (unique, e.g. `FS-2611-7Q4K`), type (`complaint`|`suggestion`|`praise`), name (nullable), email, phone (nullable), location_id (club id, nullable), subject, message, locale, status (`new`|`in_review`|`resolved`|`closed`), priority (`low`|`normal`|`high`), assigned_to (nullable), resolved_at, consent_at, ip_hash. Prunable after `fitsport.retention.complaint_months` (default 36, closed/resolved only).
- `complaint_notes`: complaint_id, user_id, body, kind (`note`|`status_change`), meta json.
- `activity_logs`: user_id, action, subject_type, subject_id, description, properties (json, never complaint/contact message bodies), created_at. Written by `ActivityLogger`; there is no admin page for it.

`*` = translatable JSON column.

## Caching
- Content files are plain PHP arrays: OPcache keeps them compiled and `ContentFiles` reads each once per request, so there is no content cache to invalidate. The sitemap is built per request.

## Public props contract (every Inertia public page)
Shared: `locale`, `alternates` ({sr, en} URLs or null), `nav` (grouped menu with resolved URLs and `active` key), `site` (name, phone, email, socials), `t` (UI strings dictionary for the locale), `flash`, `showDemo`, `auth.user` (admin only, minimal).
Per page: `seo` object built by `App\Support\Seo\SeoData` (title, description, canonical, robots, alternates[], jsonLd[], ogImage) which the Blade root renders server-side with matching `data-inertia` keys; Vue `SeoHead` component mirrors it for client navigation.

## Testing
- PHPUnit feature tests in `tests/Feature/{Area}`, unit in `tests/Unit`. `RefreshDatabase`, SQLite memory, `Mail::fake()`, `Queue::fake()`, `Http::fake()`.
- Vitest for components in `resources/js/**/__tests__` or `tests/js`. Playwright in `tests/e2e`.
