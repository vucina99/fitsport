# Product requirements and behavior
Goal: Fit Sport Pančevo, editorial premium fitness visual identity, bilingual SR and EN, accessible, fast and easy to operate. This is a public marketing website with admin CMS, NOT memberships checkout or member login.

## Brand and navigation
Palette: orange `#F47920` (CTA/accents), dark blue-gray `#183642` (backgrounds/navigation/headings), white `#FFFFFF`; gradients orange `#F7941D → #F15A29` and dark `#123F4E → #001522` used sparingly for highlighted sections. Contrasting off-white shades are permissible as secondary. Logos: `public/img/logoes/` (PNG transparent, SVG vector). Side drawer main navigation is mandatory on ALL sizes, with menu grouped by About, Locations (3), Training, Pricing, Schedule, News, FAQ, Contact/Complaints, language toggle. Include visible quick CTA for pricing/trial inquiry. On narrow screens offer simple top bar and full-height drawer. No huge horizontal nav.

## Public information architecture
- `/` brand home, programs/locations/trainer intro, pricing teaser, upcoming sessions, news teaser, lead CTA.
- `/o-nama`, `/lokacije`, `/lokacije/big-fashion-pancevo`, `/lokacije/nova-misa-pancevo`, `/lokacije/zagrebacka-pancevo` (last path/title provisional; confirm actual intended location), each with individualized marketing story, location-specific gallery, equipment, opening hours, services, current plans, classes and inquiry CTA.
- `/cenovnik`: editable categories and prices by location, membership, one-day, personal, group, combos; currency RSD. For Big Fashion use source reference and mark for client confirmation. For demo sites sample prices must be clearly `DEMO` and unindexed.
- `/treninzi`, `/raspored`: classes, week view and responsive list/mobile calendar. Filter location, training type, coach; Serbia timezone, DST. Show full class state, cancellation and empty state. Admin CRUD and publish.
- `/oprema`, `/galerija`, `/korporativni-fitnes`, `/partneri`, `/faq`, `/novosti`, `/novosti/{slug}`, `/kontakt`, `/zalbe-i-sugestije`, legal pages as drafts requiring approval.
- SR/EN URLs: plan stable architecture, preferably root SR and `/en/...` English, with localized slugs if thoughtfully maintained; preserve existing routes. Both versions same feature coverage; explicit language switch preserving equivalent page where possible.

## Admin
Only admin login; no public registration or forgotten-password user enumeration. Robust dashboard (unread messages/complaints, upcoming classes, drafts, recent news). CRUD: locations and hours; localized content and media; pricing plans and ordering; trainings/weekly schedule; news rich text + publish state; gallery; FAQ; messages; complaints (new/in-review/resolved), internal notes and email notifications; SEO title/desc, redirects, robots/index approval and sitemap. Admin logs significant actions; uploads validate MIME/size and strip EXIF if appropriate; role policy (currently admin only). Public submissions secure and private. Admin content editing triggers translation job/provider, sets EN `needs_review` until a human checks; publishing requires accepted translations. Avoid embedding secrets and use queued mail.

## Content/image generation
User authorizes provisional copy and images for the two new locations. Create replaceable placeholder assets (sourced license-safe or generated if image tool available), store credit/license/source metadata. Never imply stock photo depicts real premises; mark DEMO and avoid false testimonials, maps or reviews. If actual images not available, use polished gradient/typographic photo placeholders explicitly tagged DEMO, not unauthorized copied photography. Real logo from local asset folder if available, otherwise temporary wordmark for development only. All approved assets in DB media records with alt text SR/EN. Existing Big Fashion source images may be used only with site-owner permission / supplied assets.

## Nonfunctional
Responsive 320px+, WCAG AA target, 44px touch controls target, keyboard usable, Lighthouse budgets (define realistic baseline), efficient SSR, lazy images, short JS bundles, safe admin, privacy compliance. Don't claim specific Lighthouse score without measuring. Never fabricate compliance or claims.
