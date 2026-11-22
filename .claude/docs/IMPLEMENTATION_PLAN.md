# Execution plan (work in phases; don't just produce mocks)
0. Inspect filesystem, runtime/dependencies, user assets and old site. Record status of real vs demo content and confirm URL mapping. Make initial technical plan and tests list.
1. Bootstrap Laravel 13 + official compatible Vue/Inertia starter, Options API migration, TypeScript, Bootstrap 5.3 + custom CSS (no Tailwind), i18n, SSR, auth hardening, MySQL + optional Redis. Set up code format/lint + tests + Playwright, env sample and docs. VERIFY bootstrap.
2. Schema/seeders for locations, localization, prices, training types, class occurrences, news, media, messages, complaints, SEO fields, admin only. Ensure demo facts are drafts and replaceable. Tests alongside each migration/service/endpoint. Use seed idempotency.
3. Shared visual design system, side nav + mobile drawer, layout/footer, image pipeline, skeleton/empty states. Design review screens and UI tests.
4. Public site pages with distinctive copy/photo placeholders, original homepage, 3 location landing templates with bespoke content, pricing, contact, complaints, class calendar, equipment, FAQ, corporate, partners, gallery, news. Implement both SR/EN.
5. Admin CMS: login, CRUD, draft/publish, translation status, pricing and class updates, location hours, news/media, messages/complaints. Secure and test.
6. SEO technical: SSR actual HTML output, metadata, locale routes/hreflang, canonical, robots/sitemap, JSON-LD for confirmed facts, redirects old routes. Audit and tests.
7. Quality: responsive screenshots at 320/360/375/390/414/768/1024/1440/1920, Playwright flows, accessibility, type check, Laravel tests, build, SSR smoke, performance sampling, error/empty states.
8. Launch checklist and deployment documentation: queue worker, scheduled jobs, cache, HTTPS, backups, env, app key, DNS, sitemap/Search Console and Business Profile, no fake local data. Report unfinished items and results.

For each change: implement + write/update tests + run tests + report. At the end of each significant phase, run full suite.
