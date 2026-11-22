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
- Old-site URLs are handled by the `redirects` table + `HandleRedirects` middleware (301, no chains).

## Content visibility rules (critical)
- Every publishable model has `status` (`draft` | `published`, news also `scheduled`) and `is_demo` (bool, sample data that must be replaced).
- `config('fitsport.show_demo_content')` (env `FITSPORT_SHOW_DEMO`, default `true` only when `APP_ENV=local`) controls whether demo records render publicly. Admins always see demo/draft previews. When rendered, demo content carries a visible DEMO label.
- Locations additionally have `is_verified` and `is_indexable`. Demo locations (Nova Misa, Zagrebačka): `status=draft`, `is_demo=true`, `is_verified=false`, `is_indexable=false`, no lat/lng, no map URL. Never in sitemap, JSON-LD, or production navigation.
- Any page that renders demo content gets `noindex, nofollow`.
- JSON-LD `ExerciseGym` only for `is_verified && status=published && !is_demo` locations. Organization JSON-LD only from verified settings.

## Translation workflow
- Translatable models hold `translation_status`: `approved` | `needs_translation` | `machine_draft` | `needs_review`, plus `translation_reviewed_at`, `translation_reviewed_by`.
- `App\Contracts\TranslationProvider` (`isConfigured(): bool`, `translate(array $texts, string $from, string $to): array`). Bindings: `NullTranslationProvider` (default, not configured) and `AnthropicTranslationProvider` (env `TRANSLATION_PROVIDER=anthropic`, `ANTHROPIC_API_KEY`, `ANTHROPIC_TRANSLATION_MODEL`).
- `App\Services\Translation\TranslationWorkflow::afterSave(Model $model, array $changedSourceFields, bool $englishEdited, bool $englishConfirmed)`:
  - SR changed, EN not edited: status `needs_translation`; if provider configured dispatch `TranslateContentJob` (queued) which writes EN drafts and sets `machine_draft`. Never sets `approved`.
  - EN edited and editor ticked confirmation: `approved` (+ reviewer/time).
  - EN edited without confirmation: `needs_review`.
- Publishing (`status=published`) requires `translation_status=approved`; enforced in FormRequests/services.
- Public EN rendering of a record that is not `approved`: EN text is shown, but the EN page is `noindex` and EN hreflang alternates are omitted for that page (SR stays indexable).
- Seeded EN copy was written by the AI lead agent, so it is seeded `needs_review` (honest), SR is source of truth.

## Data model (tables)
- `users`: + `role` (string, default `admin`), `is_active` bool, `last_login_at`. No registration routes at all.
- `locations`: slug(unique), name*, tagline*, intro*, story* (rich HTML), highlights* (json list of {title,text}), amenities* (json list of strings), address_line, city, postal_code, phone, email, latitude/longitude (nullable decimal 10,7), map_url (nullable), status, is_demo, is_verified, is_indexable, verification_note, verified_at, verified_by, seo_title*, seo_description*, hero_media_id, accent (string: `orange`|`teal`|`ink`, for per-location art direction), sort_order, translation fields. Index (status, sort_order).
- `opening_hours`: location_id, day_of_week (1=Mon..7=Sun), opens_at, closes_at (time), is_closed, note*. Unique (location_id, day_of_week).
- `price_categories`: slug(unique), name*, description*, sort_order.
- `price_plans`: location_id, price_category_id, name*, description*, conditions*, price (unsigned int, RSD), unit (`month`|`day`|`session`|`package`|`period`), valid_from (date), valid_until (nullable date), is_featured, is_demo, needs_confirmation, confirmation_note, status, sort_order, translation fields. Index (location_id, status, sort_order).
- `training_types`: slug(unique), name*, summary*, description*, intensity (1-3), duration_minutes, status, is_demo, sort_order, translation fields.
- `trainers`: slug, name (string), role*, bio*, photo_media_id, is_demo, status, sort_order, translation fields.
- `class_sessions` (concrete occurrences): location_id, training_type_id, trainer_id (nullable), series_uuid (nullable, groups weekly repeats), starts_at, ends_at (stored UTC; created from Europe/Belgrade local time so DST is correct), capacity (nullable), is_full, status (`scheduled`|`cancelled`), cancellation_reason*, is_demo, note*. Index (location_id, starts_at), (status, starts_at).
- `pages`: key(unique, one of the page keys above), title*, lead*, body* (rich HTML), seo_title*, seo_description*, status, is_indexable, requires_legal_approval, legal_approved_at, translation fields.
- `news_posts`: slug* (json, unique per locale enforced in app), title*, excerpt*, body*, cover_media_id, status (`draft`|`scheduled`|`published`), published_at, author_id, is_demo, seo_title*, seo_description*, translation fields. Index (status, published_at).
- `faqs`: question*, answer*, category (string), sort_order, status, translation fields.
- `partners`: name, description*, benefit*, url, logo_media_id, sort_order, status, is_demo, translation fields.
- `media`: disk, path, variants (json: {sm, md, lg} webp paths), mime, size, width, height, alt*, caption*, credit, license, source_url, is_demo, collection (`gallery`|`hero`|`news`|`partner`|`trainer`|`general`), location_id (nullable), sort_order, uploaded_by.
- `contact_messages`: name, email, phone, subject, message, location_id, locale, consent_at, ip_hash (sha256 with app key, never raw IP), status (`new`|`read`|`archived`), read_at. Prunable after `fitsport.retention.contact_months` (default 24).
- `complaints`: reference (unique, e.g. `FS-2611-7Q4K`), type (`complaint`|`suggestion`|`praise`), name (nullable), email, phone (nullable), location_id (nullable), subject, message, locale, status (`new`|`in_review`|`resolved`|`closed`), priority (`low`|`normal`|`high`), assigned_to (nullable), resolved_at, consent_at, ip_hash. Prunable after `fitsport.retention.complaint_months` (default 36, closed/resolved only).
- `complaint_notes`: complaint_id, user_id, body, kind (`note`|`status_change`), meta json.
- `redirects`: from_path (unique, string 255), to_path, status_code (301|302), hits, last_hit_at, is_active.
- `settings`: key (unique), value (json). Site name, contact email/phone, socials, `analytics_id`, notification email.
- `activity_logs`: user_id, action, subject_type, subject_id, description, properties (json, never complaint/contact message bodies), created_at.

`*` = translatable JSON column.

## Caching
- `App\Services\ContentCache`: `remember(string $key, Closure $cb)` with a version token; `flush()` bumps the version. A model observer on every content model calls `flush()` on saved/deleted. Public read services use it. SSR re-renders per request, so data invalidation is enough.

## Public props contract (every Inertia public page)
Shared: `locale`, `alternates` ({sr, en} URLs or null), `nav` (grouped menu with resolved URLs and `active` key), `site` (name, phone, email, socials), `t` (UI strings dictionary for the locale), `flash`, `showDemo`, `auth.user` (admin only, minimal).
Per page: `seo` object built by `App\Support\Seo\SeoData` (title, description, canonical, robots, alternates[], jsonLd[], ogImage) which the Blade root renders server-side with matching `data-inertia` keys; Vue `SeoHead` component mirrors it for client navigation.

## Testing
- PHPUnit feature tests in `tests/Feature/{Area}`, unit in `tests/Unit`. `RefreshDatabase`, SQLite memory, `Mail::fake()`, `Queue::fake()`, `Http::fake()`.
- Vitest for components in `resources/js/**/__tests__` or `tests/js`. Playwright in `tests/e2e`.
