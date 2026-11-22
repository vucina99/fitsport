# Source audit: www.fitsport.co.rs

Audit date: 2026-11-21. Method: raw HTTP fetch of every URL found in the header nav, footer, sitemap.xml and robots.txt, plus the site's client JavaScript bundles (where the English strings, the full pricing tabs and the FAQ answers live) and the public schedule endpoint `/api/treninzi`. Photos were not downloaded.

Conventions in this file:
- "Claim" marks marketing statements that are not independently verified and must be confirmed by the owner before reuse as fact.
- Source quotes are short and verbatim except that em dashes in the source are rendered as " - " and en dashes in time ranges as "-".
- Everything here describes the reference site as it was on the audit date. Nothing in this file is verified by the owner yet.

## 1. Technical overview

| Item | Finding |
|---|---|
| Stack | Next.js (App Router, Turbopack build) hosted on Vercel (`Server: Vercel`). |
| HTML lang | `sr` on every page. |
| SSR | Page text is server-rendered in Serbian. Pricing tabs other than "Članarine", FAQ answers (accordion) and the weekly schedule are client-rendered only. The schedule loads from `/api/treninzi?from=YYYY-MM-DD&to=YYYY-MM-DD` (JSON, public). |
| English | No English URLs exist. `/en`, `/en/cenovnik` return 404. English is a client-side SR/EN toggle (React state, not persisted, not crawlable). No hreflang anywhere. |
| robots.txt | `User-Agent: * / Allow: /` plus `Sitemap: https://www.fitsport.co.rs/sitemap.xml`. |
| sitemap.xml | Lists only 7 URLs: `/`, `/cenovnik`, `/oprema`, `/galerija`, `/kontakt`, `/partneri`, `/faq`. Missing: `/treninzi`, `/korporativni-fitnes`, both legal pages. |
| Canonical | Bug: every page has `<link rel="canonical" href="https://www.fitsport.co.rs"/>` (points to home). `og:url` also points to home on every page. |
| og:title | Same on every page: "Fit Sport Pančevo \| Fit Sport Pančevo". |
| og:image | `https://www.fitsport.co.rs/og-image.jpg` returns 404. |
| Host | Both `https://fitsport.co.rs/` and `https://www.fitsport.co.rs/` return 200 (no apex to www redirect). `http://` redirects 308 to `https://www`. Trailing slash URLs redirect 308 to the slashless path. |
| Robots meta | `index, follow` on all real pages; 404 page has `noindex`. |
| JSON-LD | One identical `SportsActivityLocation` block on every page (see section 3.4). No FAQPage, no Offer, no BreadcrumbList. |
| Contact form | Posts from the browser to Web3Forms (third-party); a Web3Forms access key is embedded in the client bundle. Email subject "Nova poruka sa sajta od {name}". No honeypot or captcha seen in the bundle. |
| Admin | Cookie policy and privacy policy mention an admin panel and cookie `fitsport_admin_session`; admin URL not discovered (`/admin`, `/dashboard`, `/panel`, `/login` are 404). |
| Cookie banner | Text "Ovaj sajt koristi kolačiće neophodne za njegov rad." / "This site uses cookies necessary for it to function.", button "Prihvatam" / "Accept"; stored in localStorage. |
| Assets referenced | `/fitsport-logo.png` (200), `/hero/fitsport.mp4` (home hero video, 200), gallery `/fit_1.jpg` to `/fit_26.jpg`, `/fit_15.jpg` (home CTA background), `/fit_18.jpg` (equipment background), favicon/icon/apple-icon. |
| Footer credit | "Dizajn & razvoj: Stefan Kecman". |

## 2. URL inventory and metadata

All internal paths found (nav, footer, sitemap, in-page links). Titles and descriptions verbatim (dashes normalized).

| Path | Status | In sitemap | `<title>` | Meta description | Canonical | hreflang |
|---|---|---|---|---|---|---|
| `/` | 200 | yes | Fit Sport Pančevo \| Teretana u Big Fashion centru | Teretana u Pančevu sa vrhunskom Technogym opremom. Big Fashion, Miloša Obrenovića 12. Otvoreno 06:00-23:00 svakog dana. | `https://www.fitsport.co.rs` | none |
| `/cenovnik` | 200 | yes | Cenovnik \| Fit Sport Pančevo | Cene članarina u Fit Sport teretani u Pančevu. Od 700 RSD dnevno do 5.000 RSD mesečno. Transparentne cene, bez skrivenih troškova. | home (bug) | none |
| `/treninzi` | 200 | no | Grupni Treninzi \| Fit Sport Pančevo \| Fit Sport Pančevo | Raspored grupnih treninga u Fit Sport teretani u Pančevu. | home (bug) | none |
| `/oprema` | 200 | yes | Technogym Oprema \| Fit Sport Pančevo | Fit Sport u Pančevu koristi isključivo vrhunsku Technogym opremu. Snažna zona, kardio, funkcionalni trening. Jedna od retkih teretana u Srbiji sa kompletnom Technogym linijom. Big Fashion centar. | home (bug) | none |
| `/galerija` | 200 | yes | Galerija \| Fit Sport Pančevo | Pogledaj prostor Fit Sport teretane u Pančevu. Moderna teretana sa Technogym opremom u Big Fashion tržnom centru, čist, uređen i inspirišući ambijent. | home (bug) | none |
| `/korporativni-fitnes` | 200 | no | Korporativni Fitnes \| Fit Sport Pančevo \| Fit Sport Pančevo | Korporativni fitnes paketi za firme u Pančevu i okolini. Fit Sport sarađuje sa Rafinerijom, Petrohemijom, Gradskom Stambenom Agencijom, JKP Grejanjem i mnogim drugim firmama. | home (bug) | none |
| `/partneri` | 200 | yes | Partneri \| Fit Sport Pančevo | Fit Sport Pančevo sarađuje sa PanSport i Technogym. Teretana sa Technogym opremom u Big Fashion centru, Pančevo. | home (bug) | none |
| `/faq` | 200 | yes | Česta Pitanja \| Fit Sport Pančevo | Odgovori na najčešća pitanja o Fit Sport teretani u Pančevu. Cene, radno vreme, lokacija (Big Fashion), personalni treninzi. Otvoreno 06:00-23:00. | home (bug) | none |
| `/kontakt` | 200 | yes | Kontakt \| Fit Sport Pančevo | Kontaktiraj Fit Sport teretanu u Pančevu. Adresa: Big Fashion, Miloša Obrenovića 12 lok. 23. Tel: +381 13 332 303. Besplatan parking. Otvoreno 06:00-23:00 svakog dana. | home (bug) | none |
| `/politika-privatnosti` | 200 | no | Politika Privatnosti \| Fit Sport Pančevo | Politika privatnosti Fit Sport Pančevo - koje lične podatke sajt prikuplja i zašto. | home (bug) | none |
| `/politika-kolacica` | 200 | no | Politika Kolačića \| Fit Sport Pančevo | Politika kolačića Fit Sport Pančevo - koje kolačiće sajt koristi i zašto. | home (bug) | none |
| `/api/treninzi` | 200 (JSON) | no | n/a | n/a | n/a | n/a |
| `/sitemap.xml`, `/robots.txt` | 200 | n/a | n/a | n/a | n/a | n/a |

Probed and not found (404): `/en`, `/en/cenovnik`, `/o-nama`, `/raspored`, `/uslovi-koriscenja`, `/novosti`, `/vesti`, `/blog`, `/treneri`, `/zalbe`, `/cene`, `/admin`, `/login`, `/og-image.jpg`. There is no about page (the home "O Nama" section is linked as `/` in the footer), no news, no terms, no complaints page, no coaches page, no location pages.

Other meta on every page: `keywords` = "teretana Pančevo, fitnes Pančevo, Fit Sport Pančevo, gym Pančevo, trening Pančevo, Technogym Pančevo, teretana Big Fashion, personal trening Pančevo, fitnes centar Pančevo, bodybuilding Pančevo, grupni treninzi Pančevo, teretana Tesla Pančevo"; `og:locale` sr_RS; `og:description` "Vrhunska Technogym oprema, stručni treneri i ambijent koji te motiviše. Teretana u srcu Pančeva, Big Fashion. Radno vreme 06:00-23:00."

Navigation labels (SR / EN): Početna / Home; Cenovnik / Pricing; Grupni Treninzi / Group Training; Oprema / Equipment; Galerija / Gallery; Korporativni Fitnes / Corporate Fitness; Partneri / Partners; FAQ / FAQ; Kontakt / Contact. Header CTA "Kontaktiraj Nas" / "Contact Us". Footer nav: O Nama / About Us (links to `/`), Cenovnik, Oprema, Galerija, Partneri, Kontakt; plus Politika kolačića / Cookie Policy, Politika privatnosti / Privacy Policy.

## 3. Business facts

### 3.1 Stated facts (consistent across pages; still need owner reconfirmation)

| Fact | Value as shown (SR / EN) |
|---|---|
| Name | Fit Sport Pančevo (logo alt "Fit Sport") |
| Address | Miloša Obrenovića 12 lok. 23, Big Fashion, Pančevo / "Miloša Obrenovića 12 unit 23" |
| Venue | Big Fashion tržni centar / Big Fashion shopping center |
| Postal code | 26000 (only in JSON-LD) |
| Region | "Južnobanatski okrug" (only in JSON-LD) |
| Phone | +381 13 332 303 (`tel:+38113332303`), sub-label "Svaki dan 06:00-23:00" |
| Email | kontakt@fitsport.co.rs, "Odgovaramo u roku od 24h" / "We reply within 24h" |
| Hours | 06:00-23:00 every day; contact page "Svakog dana, uključujući vikend"; FAQ "uključujući vikende i praznike" / "including weekends and holidays" |
| Morning pass window | 7h-16h (07:00-16:00) every day |
| Parking | "Besplatan parking"; FAQ: "Ispred centra postoji besplatan parking" / "free parking in front of the center" |
| Payment | "Plaćanje je isključivo u gotovini. Kartično plaćanje trenutno nije u opciji." / "Payment is exclusively in cash. Card payment is currently not available." Pricing footnote: "Plaćanje isključivo gotovinom." |
| Contracts | "Bez ugovora" / "No contract"; "Bez obaveza, bez ugovora" |
| Trial | FAQ: trial workout possible by arrangement (see section 9) |
| Membership freeze | FAQ: possible by arrangement |
| Instagram | https://www.instagram.com/fitsport.pancevo/ |
| Facebook | https://www.facebook.com/FitSportHealthFitnessClub |
| Maps link | Google Maps search query "Fit Sport Miloša Obrenovića 12 Pančevo" (search link and embed, no place ID) |

### 3.2 Marketing claims (unverified, owner must confirm before reuse)

| Claim (SR / EN) | Where |
|---|---|
| "14.000+ Korisnika Kroz Godine" / "Users Over the Years" | Home hero stats and About block |
| "13+ Godina Iskustva", "Više od 13 godina", "Trinaest godina neprekidnog rada i rasta" | Home (no founding year given anywhere) |
| "10+ Trenera" / "Trainers" | Home About block |
| "24/7 Podrška Trenera" / "Trainer Support" | Home hero stats (contradicts 06:00-23:00 hours) |
| "Koristimo isključivo Technogym opremu" | Home, equipment, FAQ |
| "Jedna od retkih teretana u Srbiji sa kompletnom Technogym linijom" | Home, equipment, corporate |
| "Ista oprema se koristi u petostepenim hotelima sveta" | Equipment |
| "Technogym® Partner / Zvanični distributer opreme" ("Official equipment distributor") | Equipment badge (ambiguous: Fit Sport is not a distributor) |
| "Technogym je svetski lider u fitness industriji" (EN home says "one of the world leaders") | Home, equipment, partners |
| "zašto smo najbolja teretana u Pančevu" (EN: "why we're the gym in Pančevo") | Pricing CTA |
| "zašto nas biraju stotine članova" / "hundreds of members" | Home CTA |
| "Fit Sport je sinonim za kvalitetan trening u Pančevu" | Home |
| "Stručni treneri dostupni svakog dana 06:00-23:00" | Corporate |
| "Lokalni lider u sportskoj opremi i odeći" (about PanSport) | Partners |
| Group classes with "Licencirani trener" / "Licensed trainer" | Pricing |

### 3.3 Home page copy summary

- Hero badge: "Teretana u Pančevu · Big Fashion" / "Gym in Pančevo · Big Fashion". Hero text: Technogym, Big Fashion, free parking, 06:00-23:00. CTAs "Pogledaj Cene" (`/cenovnik`), "Pogledaj Prostor" (`/galerija`). Background video `/hero/fitsport.mp4`.
- "Naša Priča" / "Our Story": three paragraphs (location and hours; 13+ years and Technogym; individual approach for beginners and athletes).
- Four value cards: Fokus na Cilj / Goal Focus; Zajednica / Community; Intenzivan Trening / Intense Training; Sigurnost Uvek / Safety Always.
- CTA band "POČNI SVOJ TRENING DANAS" / "START YOUR WORKOUT TODAY" with bullets "Puna upotreba opreme", "Bez ugovora".

### 3.4 Structured data on the old site (do not copy blindly)

`SportsActivityLocation`: name, description "Moderna teretana u Pančevu sa vrhunskom Technogym opremom, stručnim trenerima i grupnim treninzima.", telephone +38113332303, email, PostalAddress (Miloša Obrenovića 12 lok. 23, Pančevo, 26000, RS), geo 44.8706 / 20.6413, opening hours Mo-Su 06:00-23:00, `priceRange` "RSD 3500-9000", image og-image.jpg (404), `sameAs` empty. The geo coordinates and priceRange are unverified; priceRange does not match the price list (700 to 15.000 RSD). Do not reuse geo coordinates without owner verification.

## 4. Pricing (`/cenovnik`)

Header (SR): tag "Cenovnik", heading "Transparentne Cene", "Mesečna članarina od 5.000 RSD. Bez skrivenih troškova, bez ugovora. Pronađi plan koji ti odgovara."
Header (EN): "Transparent Pricing", "Monthly membership from 5,000 RSD. No hidden costs, no contracts. Find the plan that works for you."
All prices in RSD. SR uses "5.000", EN uses "5,000".

### 4.1 Tab "Članarine" / "Memberships" (subtitle "Neograničen pristup teretani" / "Unlimited gym access")

| SR name | EN name | Price | Unit SR / EN | Description SR | Description EN | Tags / badge |
|---|---|---|---|---|---|---|
| Mesečna članarina | Monthly membership | 5.000 | / mesec, / month | Neograničeno korišćenje kluba tokom celog meseca bez ikakvog vremenskog ograničenja | Unlimited club use throughout the entire month with no time restrictions | Badge "Najpopularnije" / "Most Popular"; Neograničeno, Ceo mesec / Full month |
| Dnevni termin | Day pass | 700 | / dan, / day | Dnevno korišćenje kluba bez vremenskog ograničenja | Daily club use with no time restriction | Bez ugovora, Instant pristup |
| Komplet 12 termina | 12-visit pack | 5.000 | / godina, / year | 12 termina bez vremenskog ograničenja, moguće iskoristiti tokom cele kalendarske godine | 12 sessions with no time limit, use throughout the entire calendar year | Badge "Fleksibilno" / "Flexible"; 12 poseta, Cela godina |
| Prepodnevni termin | Morning pass | 4.500 | / mesec, / month | Pristup klubu svaki dan od 7h do 16h, idealno za jutarnje treninge | Club access every day from 7am to 4pm, ideal for morning workouts | 7h-16h, Svaki dan |

### 4.2 Tab "Personalni" / "Personal" (subtitle "1-na-1 trening uz stručnog trenera" / "1-on-1 training with an expert trainer")

| SR name | EN name | Price | Unit | Description SR | Description EN | Tags / badge |
|---|---|---|---|---|---|---|
| Jedan trening | Single session | 1.500 | / trening, / session | Jedan personalni trening uz stalno prisustvo i asistenciju ličnog trenera | One personal training session with constant presence and assistance from your trainer | 1 × trening, Bez obaveza |
| Mesečni paket | Monthly package | 15.000 | / mesec, / month | Trening 3 puta nedeljno uz stalno prisustvo i asistenciju trenera tokom celog meseca | Training 3 times a week with constant trainer presence and assistance throughout the month | Badge "Best Value" (English in both locales); 3× nedeljno, ~12 treninga, Praćenje napretka |

### 4.3 Tab "Grupni treninzi" / "Group Classes" (subtitle "12 grupnih treninga mesečno sa licenciranim trenerom" / "12 group sessions per month with a licensed trainer")

| Name | Price | Unit | Description SR | Description EN |
|---|---|---|---|---|
| HIIT | 4.000 | / mesec | High Intensity Interval Training, intenzivan grupni trening koji sagoreva kalorije i gradi kondiciju | High Intensity Interval Training, intense group workout that burns calories and builds fitness |
| Pilates | 4.000 | / mesec | Grupni Pilates treninzi koji jačaju core mišiće, poboljšavaju fleksibilnost i držanje tela | Group Pilates sessions that strengthen core muscles, improve flexibility and posture |
| Yoga | 4.000 | / mesec | Grupna Yoga koja kombinuje fizičke poze, disanje i meditaciju za balans tela i uma | Group Yoga combining physical poses, breathing, and meditation for body and mind balance |
| Tae Bo | 4.000 | / mesec | Dinamičan grupni trening koji kombinuje elemente boksa i aerobika, zabavan i efikasan | Dynamic group workout combining elements of boxing and aerobics, fun and effective |

Tags on each: "12 treninga", "Licencirani trener" (+ "Visok intenzitet" for HIIT, "Core snaga" for Pilates).

### 4.4 Tab "Kombinovano" / "Combo" (subtitle "Grupni trening + neograničen pristup" / "Group class + unlimited access")

| SR name | EN name | Price | Unit | Description SR | Description EN | Tags / badge |
|---|---|---|---|---|---|---|
| Grupni + Flat Rate | Group + Flat Rate | 5.000 | / mesec | Jedan grupni trening po izboru (HIIT, Pilates, Yoga ili Tae Bo) i neograničeno korišćenje kluba tokom meseca | One group class of your choice (HIIT, Pilates, Yoga, or Tae Bo) and unlimited club use during the month | Badge "Sve u jednom" / "All-in-one"; Neograničen pristup, Ceo mesec |

### 4.5 Summary strip "Pregled svih cena" / "All prices overview"

Mesečna članarina 5.000; Dnevni termin 700; Komplet 12 termina 5.000; Prepodnevni (7-16h) 4.500; Personalni, 1 trening 1.500; Personalni, 1 mesec 15.000; HIIT / Pilates / Yoga / Tae Bo 4.000; Grupni + mesečna članarina 5.000.
EN: Monthly membership; Day pass; 12-visit pack; Morning (7am-4pm); Personal, 1 session; Personal, 1 month; HIIT / Pilates / Yoga / Tae Bo; Group + monthly membership.
The bundle contains an unused display path for the value "bez doplate" / "no extra charge", suggesting the combo was at one point shown as "no extra charge" on top of the membership.

### 4.6 Footnotes and CTA

- "Plaćanje isključivo gotovinom." / "Payment exclusively in cash." + "Kontaktiraj nas za više informacija." / "Contact us for more information."
- CTA: "POČNI SVOJ TRENING DANAS"; "Samo dođi, oseti atmosferu i uveri se zašto smo najbolja teretana u Pančevu."; bullets "Stručni trener uz tebe", "Puna upotreba opreme", "Bez ugovora" / "Expert trainer with you", "Full equipment access", "No contract".

## 5. Trainings (`/treninzi`)

Hero (SR): label "Raspored", "Grupni Treninzi", "Treniraj uz grupu i stručne trenere"; subtitle "Pridruži se grupi i treniraj uz stručno vodstvo". EN: "Schedule", "Group Training", "Train with a group and expert trainers", "Join a group and train with expert guidance". Program cards have "Klikni za više →" / "Click for more →".

Programs described on the page (only three):

| Program | SR description (verbatim, dashes normalized) | EN description (verbatim, dashes normalized) |
|---|---|---|
| Tae Bo | Eksplozivan trening koji spaja udarce iz boksa i borilačkih veština sa ritmom aerobika. Radi celo telo, podiže izdržljivost i oslobađa stres uz svaki udarac, uz sagorevanje kalorija i jačanje mišića kroz dinamične kombinacije prilagođene svim nivoima. | An explosive workout that combines boxing and martial arts strikes with the rhythm of aerobics. Works the whole body, builds endurance, and releases stress with every punch, while burning calories and building muscle through dynamic combinations suited to every level. |
| HIIT | Kratki, intenzivni intervali maksimalnog napora naizmenično sa kratkim odmorom. Najefikasniji način da za samo sat vremena podigneš puls, ubrzaš metabolizam i sagoriš masti koje se tope i satima posle treninga. Idealno kad ti vreme fali, a rezultat ne sme. | Short, intense intervals of maximum effort alternated with brief rest. The most efficient way to raise your heart rate, boost your metabolism, and burn fat that keeps melting for hours after the workout - all in just one hour. Perfect when you're short on time but can't skip the results. |
| Zumba | Energičan ples uz ritam muzike koji spaja zabavu i vežbanje u jedan sat. Kombinuje latino i internacionalne plesne korake sa aerobnim pokretima, savršeno za sagorevanje kalorija i podizanje raspoloženja - ne treba iskustvo u plesu, samo volja da se pomeriš uz muziku. | An energetic dance workout set to music that combines fun and exercise in one hour. It blends Latin and international dance steps with aerobic movement, perfect for burning calories and lifting your mood - no dance experience needed, just the will to move to the music. |

Note: HIIT copy contains health-effect claims ("Najefikasniji način", fat burning "satima posle treninga"); soften or source before reuse.
Pilates and Yoga appear only in pricing (no description on `/treninzi`, not in the schedule). "Plivači" appears only in the schedule (no description, not priced).

Coach names (from the schedule API only, no bios or photos anywhere): Anja Obradović (Tae Bo, Plivači), Vladimir Ilić (HIIT), Tatjana Kukrić (Zumba). Publishing names requires owner/coach consent.

## 6. Schedule (HISTORICAL, not current)

Source: `/api/treninzi`, rendered client-side as a week view (Ponedeljak to Nedelja with prev/next arrows). Records created 2026-05-22 and 2026-05-29. Tae Bo, HIIT and Plivači entries run 2026-05-18 to 2026-12-30; Zumba entries are generated recurring from 2025-01-02 to 2027-12-30. All sessions 60 min, capacity 20. Class names are not translated in EN mode. Treat as a historical snapshot to be confirmed, not a current timetable.

| Day | Time | Class | Coach |
|---|---|---|---|
| Ponedeljak / Monday | 09:00 | Tae Bo | Anja Obradović |
| Ponedeljak / Monday | 17:30 | Plivači | Anja Obradović |
| Ponedeljak / Monday | 19:00 | HIIT | Vladimir Ilić |
| Ponedeljak / Monday | 20:00 | Tae Bo | Anja Obradović |
| Utorak / Tuesday | 20:00 | Zumba | Tatjana Kukrić |
| Sreda / Wednesday | 09:00 | Tae Bo | Anja Obradović |
| Sreda / Wednesday | 17:30 | Plivači | Anja Obradović |
| Sreda / Wednesday | 19:00 | HIIT | Vladimir Ilić |
| Sreda / Wednesday | 20:00 | Tae Bo | Anja Obradović |
| Četvrtak / Thursday | 20:00 | Zumba | Tatjana Kukrić |
| Petak / Friday | 09:00 | Tae Bo | Anja Obradović |
| Petak / Friday | 19:00 | HIIT | Vladimir Ilić |
| Subota / Saturday | 09:00 | Tae Bo | Anja Obradović |
| Subota / Saturday | 10:00 | Plivači | Anja Obradović |
| Subota / Saturday | 12:00 | Zumba | Tatjana Kukrić |
| Nedelja / Sunday | none | none | none |

Weekly totals: Tae Bo 6, HIIT 3, Plivači 3, Zumba 3.

## 7. Equipment (`/oprema`)

Hero SR: tag "Naša Oprema", "Technogym Vrhunac"; "Fit Sport u Pančevu koristi isključivo Technogym, jedna od retkih teretana u Srbiji sa kompletnom Technogym linijom. Ista oprema se koristi u petostepenim hotelima sveta. Dostupna ti je u Big Fashion centru, svakog dana od 06:00 do 23:00." EN: "Our Equipment", "Technogym Excellence", same content. Badge "Technogym® Partner / Zvanični distributer opreme" ("Official equipment distributor").

| Zone SR / EN | Brand line as shown | Description SR | Description EN | Feature tags SR / EN |
|---|---|---|---|---|
| Trening Snage / Strength Training | Technogym Artis | Kompletna linija sprava za trening snage, benč presovi, Smith mašine, kablovske sprave i slobodni tegovi. | Complete strength training machine line, bench presses, Smith machines, cable machines, and free weights. | Ergonomski dizajn, Precizno podešavanje, Anti-klizne površine / Ergonomic design, Precise adjustment, Anti-slip surfaces |
| Kardio Zona / Cardio Zone | Technogym Artis | Profesionalne trake, eliptikali, bicikle i stepper mašine sa HD ekranima i praćenjem pulsa. | Professional treadmills, ellipticals, bikes, and steppers with HD screens and heart rate tracking. | HD Touch ekrani, Praćenje srčanog ritma, Bluetooth sinhronizacija / HD Touch screens, Heart rate monitoring, Bluetooth sync |
| Funkcionalni Trening / Functional Training | Technogym Skillrun | Zona za funkcionalni trening sa Skillrun traka, TRX sistemima, kettlebell-ima i medicinskim loptama. | Functional training zone with Skillrun treadmills, TRX systems, kettlebells, and medicine balls. | Multi-funkcionalni rig, TRX sistemi, Slobodne zone / Multi-functional rig, TRX systems, Open training zones |
| Digital Fitness | Technogym App | Prati napredak, analiziraj treninge i postavljaj ciljeve pomoću Technogym Wellness aplikacije. | Track progress, analyze workouts, and set goals using the Technogym Wellness application. | Praćenje napretka, Personalizovani planovi, Cloud sinhronizacija |

Bottom block: "Vrhunska Oprema, Za Tebe" / "Premium Equipment, For You": Technogym as world leader, choice of five-star hotels and pro athletes; same equipment at Fit Sport.
All model lines (Artis, Skillrun), app support, HD screens and Bluetooth are unverified claims. TRX is a separate brand, so "isključivo Technogym" conflicts with "TRX sistemi".

## 8. Corporate fitness (`/korporativni-fitnes`)

SR: tag "Za Firme", "Korporativni Fitnes"; "Uložite u zdravlje svojih zaposlenih. Fit Sport nudi povoljne korporativne pakete za firme - zdraviji zaposleni znače produktivniji i srećniji tim."
EN: "For Companies", "Corporate Fitness"; "Invest in your employees' health. Fit Sport offers affordable corporate packages - healthier employees mean a more productive and happier team."

Benefit cards (SR / EN): Zdraviji Zaposleni / Healthier Employees ("Redovno vežbanje smanjuje bolovanje..."); Veća Produktivnost / Higher Productivity; Timski Duh / Team Spirit; Povoljni Paketi / Affordable Packages ("Posebne korporativne cene prilagođene potrebama i veličini vaše firme").

"Zašto Fit Sport za vaše zaposlene?" / "Why Fit Sport for your employees?":
1. Vrhunska Technogym oprema, jedna od retkih teretana u Srbiji sa kompletnom linijom
2. Stručni treneri dostupni svakog dana 06:00-23:00
3. Lokacija u srcu Pančeva, Big Fashion, besplatan parking
4. Fleksibilni paketi: mesečne, polugodišnje i godišnje pretplate za grupe / "monthly, semi-annual and annual group subscriptions"
5. Praćenje napretka i individualni programi za svakog zaposlenog

"U saradnji smo sa" / "We partner with": Rafinerija Pančevo, Petrohemija, Gradska Stambena Agencija, JKP Grejanje, "i mnogim drugim firmama" / "and many other companies". Shown as letter avatars (R, P, G, J), no logos.
CTA: "Zainteresovani ste za saradnju?" ... "Bez obaveza, bez skrivenih troškova." button "Pošaljite Upit" / "Send an Inquiry" to `/kontakt`.
No corporate prices are published.

## 9. Partners (`/partneri`)

SR: "Naši Partneri", "Radimo Sa Najboljima", "Ponosni smo što sarađujemo sa brendovima koji dele našu posvećenost kvalitetu i rezultatima." EN: "Our Partners", "Working With The Best".

| Partner | Category SR / EN | Description SR | Description EN | Link |
|---|---|---|---|---|
| PanSport | Sportska oprema / Sports equipment | Lokalni lider u sportskoj opremi i odeći, sve što ti treba za trening. | Local leader in sports equipment and apparel, everything you need for training. | https://www.pansport.rs/prodavnica/fit-sport-pancevo |
| Technogym | Fitness oprema / Fitness equipment | Sva oprema u Fit Sport dolazi od Technogym, globalnog lidera u fitnes industriji. | All equipment at Fit Sport comes from Technogym, the global leader in the fitness industry. | https://www.technogym.com |

No member discount or benefit is described for either partner. The PanSport link points to a shop page named "fit-sport-pancevo" (nature of the arrangement unknown).

## 10. FAQ (`/faq`)

Header SR: "FAQ", "Često Postavljena Pitanja", "Ne nalaziš odgovor? Kontaktiraj nas direktno." EN: "Frequently Asked Questions", "Can't find an answer? Contact us directly." Answers are verbatim from the bundle.

### 10.1 Serbian

1. **Da li mogu da dođem na probni trening?** Da! Kontaktiraj nas i dogovorićemo termin koji tebi odgovara.
2. **Kako se plaća članarina?** Plaćanje je isključivo u gotovini. Kartično plaćanje trenutno nije u opciji.
3. **Koje je radno vreme teretane?** Radimo svakog dana od 06:00 do 23:00, uključujući vikende i praznike.
4. **Gde se nalazite?** Nalazimo se u Big Fashion tržnom centru, Miloša Obrenovića 12 lok. 23, Pančevo. Ispred centra postoji besplatan parking.
5. **Da li ima personalnih trenera?** Da, naši stručni treneri su uvek na raspolaganju. Konsultacije su dostupne u svim planovima.
6. **Mogu li da zamrznem članarinu?** Da, dogovorićemo se i pronaći ćemo rešenje koje odgovara tvojoj situaciji.
7. **Kakva je oprema u teretani?** Koristimo isključivo Technogym opremu od svetskog lidera u fitness industriji. Imamo kompletnu snažnu zonu, kardio prostor i funkcionalnu zonu.

### 10.2 English

1. **Can I come for a trial workout?** Yes! Just contact us and we'll arrange a time that works for you.
2. **How is the membership paid?** Payment is exclusively in cash. Card payment is currently not available.
3. **What are the gym's opening hours?** We're open every day from 06:00 to 23:00, including weekends and holidays.
4. **Where are you located?** We're located in the Big Fashion shopping center, Miloša Obrenovića 12 unit 23, Pančevo. There is free parking in front of the center.
5. **Are there personal trainers?** Yes, our expert trainers are always available. Consultations are available with all membership plans.
6. **Can I freeze my membership?** Yes, contact us and we'll work it out, we always find a solution that fits your situation.
7. **What equipment does the gym have?** We use exclusively Technogym equipment, the world leader in the fitness industry. We have a complete strength zone, cardio area, and functional training zone.

Whether the trial workout is free is not stated.

## 11. Gallery (`/galerija`)

SR: "Foto Galerija", "Naš Prostor", "Pogledaj prostor Fit Sport teretane u Pančevu. Moderna teretana sa Technogym opremom u Big Fashion tržnom centru, čist, uređen i inspirišući ambijent za svaki trening." EN: "Photo Gallery", "Our Space", equivalent text.
26 photos (`/fit_1.jpg` to `/fit_26.jpg`) in a grid with a lightbox. Alt text is generic: "Fit Sport Pančevo - slika N" (same in EN mode). Note: "Sve slike prikazuju stvarni prostor Fit Sport teretane u Pančevu." / "All images show the actual Fit Sport gym space in Pančevo." Photos not downloaded; ownership/usage rights to be confirmed. New site needs descriptive alt text per image.

## 12. Contact (`/kontakt`)

SR: "Kontakt", "Javi Nam Se", "Poseti nas u Big Fashion tržnom centru, Miloša Obrenovića 12, lok. 23, Pančevo. Besplatan parking. Otvoreno svakog dana 06:00-23:00." EN: "Get in Touch".
Info cards: Adresa / Address; Telefon / Phone ("Svaki dan 06:00-23:00"); Email ("Odgovaramo u roku od 24h"); Radno Vreme / Opening Hours ("06:00 - 23:00, Svakog dana, uključujući vikend").
Form "Pošalji Poruku" / "Send a Message": fields Ime i Prezime, Telefon, Email Adresa, Poruka (placeholders "Marko Marković", "+381 6x xxx xxxx", "marko@email.com", "Zanima me plan treninga, cene, raspored..."). Success "Poruka Poslata!" / "Message Sent!"; error "Nešto je pošlo po zlu. Pokušaj ponovo ili nas pozovi." No consent checkbox. Embedded Google Maps iframe (query embed, `hl=sr`).

## 13. Legal pages

### 13.1 `/politika-privatnosti` (Privacy Policy)

- Fit Sport Pančevo named as data controller; privacy contact kontakt@fitsport.co.rs. No legal entity name, PIB/MB, registered address or legal basis stated.
- Contact form: collects name, email, phone, message; used only to answer the inquiry; sent via Web3Forms (third party) to email; not stored in the site database.
- Admin panel security logging: IP, time and entered username for every login attempt, retained "neograničeno" (indefinitely).
- Rights: access, correction, deletion via email.
- Links to the cookie policy.
- Missing for a final policy: legal basis, retention periods (indefinite retention is questionable), processors list, transfers outside Serbia, right to complain to the Poverenik, reference to ZZPL (Zakon o zaštiti podataka o ličnosti), Google Maps embed. Must be rewritten for the new system and reviewed by a lawyer; do not publish as final.

### 13.2 `/politika-kolacica` (Cookie Policy)

- Only technical cookies. Table: `fitsport_admin_session`, "Pamti da je administrator prijavljen na sistem", 2 sata / 2 hours.
- "Trenutno ne koristimo kolačiće za analitiku ili marketing (npr. Google Analytics, Meta Pixel)."
- Not mentioned: the Google Maps iframe on `/kontakt` (third-party), the localStorage consent flag. Needs rewriting for Laravel session/XSRF cookies.

### 13.3 Terms

No terms of use page exists (`/uslovi-koriscenja` 404). A new terms page must be drafted and approved, not launched as final.

## 14. Contradictions, ambiguities and owner questions

Facts and claims:
1. **"24/7 Podrška Trenera"** vs opening hours 06:00-23:00. What does 24/7 mean, if anything? Recommend removing.
2. **Years in business**: "13+ godina" with no founding year. What is the founding year (so the figure does not go stale)?
3. **"14.000+ korisnika"**, **"10+ trenera"**, **"stotine članova"**: confirm figures and basis. Only 3 coaches are named anywhere.
4. **"Zvanični distributer opreme" / "Technogym® Partner"**: is there a formal Technogym partnership allowing the trademark/badge? Fit Sport is not a distributor; wording must change.
5. **"Isključivo Technogym" and "kompletna Technogym linija"** vs TRX systems listed; confirm actual equipment list and model lines (Artis, Skillrun, app, Bluetooth/HD screens).
6. **"Najbolja teretana u Pančevu"** and "svetski lider" superlatives: keep, soften or source?
7. **Holidays**: FAQ says open on holidays ("i praznike"); contact says only "uključujući vikend". Confirm holiday hours (e.g. Nova godina, Božić, Uskrs).
8. **Address format**: "lok. 23" confirm; postal code 26000 and GPS 44.8706, 20.6413 (JSON-LD only) need verification. Is there a Google Business Profile URL / place ID?
9. **Keyword "teretana Tesla Pančevo"** in meta keywords: was there ever a location in Tesla naselje? Relevant to the ambiguous "Zagrebačka" demo location.

Pricing:
10. **"Grupni + Flat Rate" 5.000 RSD** equals the plain monthly membership (5.000 RSD). Is one group class program included free with membership ("bez doplate")? What does "jedan grupni trening po izboru" mean: one program for the month, or one session?
11. **"Komplet 12 termina" unit "/ godina"**: it is a one-off 12-visit pack valid within the calendar year. Valid until 31 Dec regardless of purchase date, or 12 months from purchase?
12. **Group classes "12 treninga mesečno"** at 4.000 RSD: the historical schedule shows Tae Bo 6x and HIIT 3x per week. Confirm session counts per package.
13. **Pilates and Yoga** are priced but not described or scheduled. Are they still offered? Who teaches them?
14. **Zumba and "Plivači"** are scheduled but not priced. What is "Plivači" (dryland training for swimmers? kids?), who is the audience, and what does it cost? English name?
15. **Personal training**: "Konsultacije su dostupne u svim planovima" (FAQ) vs paid personal training 1.500 / 15.000. Clarify what free consultation includes.
16. **"Best Value"** badge is English in the SR version; old JSON-LD priceRange "RSD 3500-9000" matches nothing. Are prices current as of today? Any student, senior, family or couple discounts? Registration fee?
17. **Cash only**: still true? Any plan to accept cards?
18. **Trial workout**: free or paid? Freeze rules (max duration, notice)?

Corporate and partners:
19. Written permission to name **Rafinerija Pančevo (NIS), Petrohemija, Gradska stambena agencija, JKP Grejanje** as corporate clients? Are these cooperations current?
20. Corporate pricing structure (monthly, semi-annual, annual group subscriptions mentioned; no prices).
21. **PanSport**: what is the arrangement (member discount, shop page)? Logo usage rights for PanSport and Technogym?

People and media:
22. Consent to publish coach names (Anja Obradović, Vladimir Ilić, Tatjana Kukrić), plus bios/photos/certifications ("licencirani trener").
23. Rights to the 26 gallery photos, hero video and logo; are all photos of the Big Fashion location?

Legal and technical:
24. Legal entity name, PIB, MB, registered seat for imprint, privacy policy and terms.
25. Who owns the domain and Vercel deployment; who can switch DNS at launch?
26. Should the old public `/api/treninzi` endpoint and the Web3Forms key be retired at launch (yes recommended)?

## 15. Suggested 301 redirect map

Old site has Serbian URLs only; there are no English URLs to redirect. Paths kept identical need no redirect. Canonicals on the new site must be self-referencing (the old site's home-pointing canonicals are a bug and must not be replicated).

| Old path | New path | Action | Notes |
|---|---|---|---|
| `/` | `/` | keep | SR home. EN home is new at `/en`. |
| `/cenovnik` | `/cenovnik` | keep | EN counterpart new: `/en/pricing`. |
| `/treninzi` | `/treninzi` | keep | Old page mixed program descriptions and schedule; schedule moves to `/raspored` (link from `/treninzi`). EN: `/en/trainings`. |
| `/oprema` | `/oprema` | keep | EN: `/en/equipment`. |
| `/galerija` | `/galerija` | keep | EN: `/en/gallery`. |
| `/korporativni-fitnes` | `/korporativni-fitnes` | keep | EN: `/en/corporate-fitness`. |
| `/partneri` | `/partneri` | keep | EN: `/en/partners`. |
| `/faq` | `/faq` | keep | EN: `/en/faq`. |
| `/kontakt` | `/kontakt` | keep | EN: `/en/contact`. |
| `/politika-privatnosti` | `/politika-privatnosti` | keep | EN: `/en/privacy-policy`. |
| `/politika-kolacica` | `/kolacici` | 301 | EN: `/en/cookies`. Alternatively keep the old slug and skip the redirect. |
| `/{path}/` (trailing slash) | `/{path}` | 301 | Old site used 308 to slashless; keep the same normalization. |
| `https://fitsport.co.rs/*` | `https://www.fitsport.co.rs/*` | 301 | Old site served apex with 200 (duplicate host). Pick www as primary (matches old canonicals and sitemap). |
| `http://*` | `https://www.fitsport.co.rs/*` | 301 | Old site used 308. |
| `/api/treninzi` | none | 410 or 404 | Old public JSON endpoint; do not redirect. Remove or return 410. |
| `/og-image.jpg` | new OG image path | optional 301 | Referenced by old shares but already 404 on the old site. |

New pages with no old equivalent (no redirect needed): `/o-nama`, `/lokacije`, `/lokacije/big-fashion-pancevo`, `/raspored`, `/novosti`, `/zalbe-i-sugestije`, `/uslovi-koriscenja`, and all `/en/...` routes. If the owner confirms the old home "O Nama" anchor was ever linked externally, no action is needed since it lived on `/`.

Recommended additional sitemap fix at launch: include `/treninzi`, `/korporativni-fitnes` and the new pages, with SR/EN hreflang pairs; exclude demo locations and complaints.
