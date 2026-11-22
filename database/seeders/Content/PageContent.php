<?php

/*
|--------------------------------------------------------------------------
| Page copy (one row per page key, see ARCHITECTURE.md)
|--------------------------------------------------------------------------
| Serbian is the source text. English was written by the AI lead agent and is
| seeded as translation_status = needs_review. Facts come from the existing
| site; unverified marketing claims (user counts, years in business, number
| of trainers, "24/7", "official Technogym partner") are deliberately left
| out. Legal pages are drafts that require legal approval.
*/

$legalDraftSr = '<p><strong>Nacrt, čeka pravnu proveru.</strong> Ovaj tekst nije konačan i ne predstavlja važeću politiku. Konačnu verziju treba da odobri pravnik.</p>';
$legalDraftEn = '<p><strong>Draft, pending legal review.</strong> This text is not final and is not a binding policy. The final version must be approved by a lawyer.</p>';

return [

    'home' => [
        'status' => 'published',
        // Display headline: "|" marks the designed line breaks, the last line is set in orange (Home.vue).
        'title' => [
            'sr' => 'Teretana u Pančevu|tri kluba|jedan Fit Sport',
            'en' => 'Gyms in Pančevo|three clubs|one Fit Sport',
        ],
        'lead' => [
            'sr' => 'Fit Sport ima tri kluba u Pančevu: Big Fashion, Nova Misa i Centar, nekadašnji Octagon. Izaberi klub koji ti je najbliži i javi se za probni trening.',
            'en' => 'Fit Sport has three clubs in Pančevo: Big Fashion, Nova Misa and Centar, formerly Octagon. Pick the club closest to you and get in touch to book a trial session.',
        ],
        'body' => [
            'sr' => '<p>Kod nas treniraju i oni koji tek počinju i oni koji vežbaju godinama. Možeš da dođeš na slobodan trening u sali, da se priključiš grupnom programu ili da radiš sa trenerom jedan na jedan.</p><p>Ako nisi siguran odakle da kreneš, javi se i dogovorićemo probni trening.</p>',
            'en' => '<p>Our members range from complete beginners to people who have trained for years. Come in for open gym training, join a group class or work one-to-one with a coach.</p><p>If you are not sure where to start, get in touch and we will arrange a trial session.</p>',
        ],
        'seo_title' => ['sr' => 'Teretana Pančevo | Fit Sport, tri kluba', 'en' => 'Gym in Pančevo | Fit Sport, three clubs'],
        'seo_description' => [
            'sr' => 'Fit Sport ima tri teretane u Pančevu: Big Fashion, Nova Misa i Centar (nekadašnji Octagon). Grupni i personalni treninzi, cene i raspored na jednom mestu.',
            'en' => 'Fit Sport runs three gyms in Pančevo: Big Fashion, Nova Misa and Centar (formerly Octagon). Group and personal training, prices and class times in one place.',
        ],
    ],

    'about' => [
        'status' => 'published',
        'title' => ['sr' => 'O nama', 'en' => 'About us'],
        'lead' => [
            'sr' => 'Fit Sport ima tri kluba u Pančevu: Big Fashion, Nova Misa i Centar, nekadašnji Octagon.',
            'en' => 'Fit Sport has three clubs in Pančevo: Big Fashion, Nova Misa and Centar, formerly Octagon.',
        ],
        'body' => [
            'sr' => '<h2>Kako radimo</h2><p>Trening treba da se uklopi u tvoj dan, zato je klub u Big Fashionu otvoren od šest ujutru do jedanaest uveče, i radnim danima i vikendom.</p><p>Neko dolazi da podigne kondiciju, neko da ojača leđa posle sedenja na poslu, neko se sprema za sezonu u svom sportu. Plan prilagođavamo cilju i iskustvu, a ne obrnuto.</p><h2>Prostor i oprema</h2><p>Sala ima zonu za trening snage, kardio deo i funkcionalnu zonu, sa Technogym spravama i slobodnim tegovima. Detalji su na stranici Oprema.</p><h2>Kako da počneš</h2><p>Članarina je bez ugovora, a pre prvog dolaska možeš da dogovoriš probni trening. Cene su u cenovniku, a termini grupnih treninga u rasporedu.</p>',
            'en' => '<h2>How we work</h2><p>Training should fit into your day, so the Big Fashion club is open from 6am to 11pm, on weekdays and at weekends.</p><p>Some people come to get fitter, some to strengthen their back after long days at a desk, and some are getting ready for the season in their sport. We fit the plan to your goal and experience, not the other way round.</p><h2>Space and equipment</h2><p>The gym has a strength area, a cardio section and a functional zone, with Technogym machines and free weights. See the Equipment page for details.</p><h2>How to start</h2><p>Memberships come with no contract, and you can arrange a trial session before your first visit. Prices are on the pricing page and group class times are on the timetable.</p>',
        ],
        'seo_title' => ['sr' => 'O nama | Fit Sport Pančevo', 'en' => 'About us | Fit Sport Pančevo'],
        'seo_description' => [
            'sr' => 'Upoznaj Fit Sport, teretanu u TC Big Fashion u Pančevu. Kako radimo, kakav je prostor i za koga su naši treninzi.',
            'en' => 'Meet Fit Sport, the gym at the Big Fashion centre in Pančevo. How we work, what the space is like and who our training is for.',
        ],
    ],

    'locations' => [
        'status' => 'published',
        'title' => ['sr' => 'Lokacije', 'en' => 'Locations'],
        'lead' => [
            'sr' => 'Gde možeš da treniraš sa Fit Sportom, sa adresom, radnim vremenom i cenama za svaku lokaciju.',
            'en' => 'Where you can train with Fit Sport, with the address, opening hours and prices for each location.',
        ],
        'body' => null,
        'seo_title' => ['sr' => 'Lokacije teretane u Pančevu | Fit Sport', 'en' => 'Gym locations in Pančevo | Fit Sport'],
        'seo_description' => [
            'sr' => 'Lokacije Fit Sport teretane u Pančevu: adresa, radno vreme, cene i grupni treninzi za svaku lokaciju.',
            'en' => 'Fit Sport gym locations in Pančevo: address, opening hours, prices and group classes for each location.',
        ],
    ],

    'pricing' => [
        'status' => 'published',
        'title' => ['sr' => 'Cenovnik', 'en' => 'Pricing'],
        'lead' => [
            'sr' => 'Članarine, personalni i grupni treninzi, sa cenama u dinarima. Bez ugovora i bez skrivenih troškova.',
            'en' => 'Memberships, personal training and group classes, with prices in Serbian dinars. No contract and no hidden costs.',
        ],
        'body' => [
            'sr' => '<p>Plaćanje je trenutno samo gotovinom. Za pitanja o paketima pozovi nas ili pošalji poruku preko kontakt forme.</p>',
            'en' => '<p>Payment is currently cash only. For questions about packages, give us a call or send a message through the contact form.</p>',
        ],
        'seo_title' => ['sr' => 'Cenovnik teretane | Fit Sport Pančevo', 'en' => 'Gym prices | Fit Sport Pančevo'],
        'seo_description' => [
            'sr' => 'Cene u Fit Sport teretani u Pančevu: dnevni termin 700 RSD, mesečna članarina 5.000 RSD, personalni treninzi i grupni programi.',
            'en' => 'Prices at Fit Sport gym in Pančevo: day pass 700 RSD, monthly membership 5,000 RSD, personal training and group classes.',
        ],
    ],

    'trainings' => [
        'status' => 'published',
        'title' => ['sr' => 'Treninzi', 'en' => 'Training'],
        'lead' => [
            'sr' => 'Slobodan trening u sali, grupni programi i personalni treninzi. Izaberi ono što ti odgovara ili kombinuj.',
            'en' => 'Open gym training, group classes and personal training. Pick what suits you, or combine them.',
        ],
        'body' => [
            'sr' => '<p>Grupni treninzi imaju stalne termine tokom nedelje. Aktuelan raspored po lokaciji nalazi se na stranici Raspored.</p>',
            'en' => '<p>Group classes run at fixed times during the week. The current timetable for each location is on the Schedule page.</p>',
        ],
        'seo_title' => ['sr' => 'Grupni i personalni treninzi | Fit Sport Pančevo', 'en' => 'Group and personal training | Fit Sport Pančevo'],
        'seo_description' => [
            'sr' => 'HIIT, Tae Bo, Zumba, funkcionalni i personalni treninzi u Fit Sport teretani u Pančevu. Opis programa i za koga su.',
            'en' => 'HIIT, Tae Bo, Zumba, functional and personal training at Fit Sport gym in Pančevo. What each programme involves and who it suits.',
        ],
    ],

    'schedule' => [
        'status' => 'published',
        'title' => ['sr' => 'Raspored grupnih treninga', 'en' => 'Group class timetable'],
        'lead' => [
            'sr' => 'Nedeljni raspored po lokaciji. Sva vremena su po lokalnom vremenu u Pančevu.',
            'en' => 'The weekly timetable for each location. All times are local Pančevo time.',
        ],
        'body' => [
            'sr' => '<p>Ako je termin otkazan ili popunjen, to piše u rasporedu. Za pitanja o terminima i slobodnim mestima javi se telefonom.</p>',
            'en' => '<p>If a class is cancelled or full, the timetable shows it. For questions about a class or available places, give us a call.</p>',
        ],
        'seo_title' => ['sr' => 'Raspored treninga | Fit Sport Pančevo', 'en' => 'Class timetable | Fit Sport Pančevo'],
        'seo_description' => [
            'sr' => 'Nedeljni raspored grupnih treninga u Fit Sport teretani u Pančevu, sa filterom po lokaciji, programu i treneru.',
            'en' => 'Weekly group class timetable at Fit Sport gym in Pančevo, filterable by location, programme and coach.',
        ],
    ],

    'equipment' => [
        'status' => 'published',
        'title' => ['sr' => 'Oprema', 'en' => 'Equipment'],
        'lead' => [
            'sr' => 'Technogym sprave za snagu i kardio, slobodni tegovi i prostor za funkcionalni trening u TC Big Fashion.',
            'en' => 'Technogym strength and cardio machines, free weights and a functional training zone at the Big Fashion centre.',
        ],
        'body' => [
            'sr' => '<h2>Trening snage</h2><p>Technogym sprave za snagu, benč klupe, Smith mašine, kablovske sprave i slobodni tegovi. Dovoljno za ceo trening gornjeg i donjeg dela tela, od prvih nedelja do ozbiljnijih opterećenja.</p><h2>Kardio zona</h2><p>Trake za trčanje, eliptični trenažeri, bicikli i stepperi, za zagrevanje, samostalan kardio ili kraj treninga.</p><h2>Funkcionalni trening</h2><p>Prostor sa TRX trakama, kettlebell-ima, medicinkama i slobodnim delom poda za vežbe sa sopstvenom težinom.</p><p>Ako ti treba pomoć oko izbora sprava ili tehnike, pitaj trenera u sali ili zakaži personalni trening.</p>',
            'en' => '<h2>Strength training</h2><p>Technogym strength machines, benches, Smith machines, cable stations and free weights. Enough for a full upper and lower body session, from your first weeks to heavier lifting.</p><h2>Cardio area</h2><p>Treadmills, cross-trainers, bikes and steppers, for a warm-up, a cardio session of its own or a finisher.</p><h2>Functional training</h2><p>A zone with TRX straps, kettlebells, medicine balls and open floor space for bodyweight work.</p><p>If you need help choosing equipment or with technique, ask a coach on the gym floor or book a personal training session.</p>',
        ],
        'seo_title' => ['sr' => 'Technogym oprema | Fit Sport Pančevo', 'en' => 'Technogym equipment | Fit Sport Pančevo'],
        'seo_description' => [
            'sr' => 'Oprema u Fit Sport teretani u Pančevu: Technogym sprave za snagu, kardio zona i prostor za funkcionalni trening u TC Big Fashion.',
            'en' => 'Equipment at Fit Sport gym in Pančevo: Technogym strength machines, a cardio area and a functional training zone at the Big Fashion centre.',
        ],
    ],

    'gallery' => [
        'status' => 'published',
        'title' => ['sr' => 'Galerija', 'en' => 'Gallery'],
        'lead' => [
            'sr' => 'Pogledaj prostor teretane pre prvog dolaska: zonu snage, kardio deo i funkcionalnu zonu.',
            'en' => 'Take a look around the gym before your first visit: the strength area, cardio section and functional zone.',
        ],
        'body' => null,
        'seo_title' => ['sr' => 'Galerija teretane | Fit Sport Pančevo', 'en' => 'Gym photo gallery | Fit Sport Pančevo'],
        'seo_description' => [
            'sr' => 'Fotografije prostora Fit Sport teretane u Pančevu: zona za snagu, kardio deo i funkcionalna zona.',
            'en' => 'Photos of the Fit Sport gym in Pančevo: the strength area, cardio section and functional zone.',
        ],
    ],

    'corporate' => [
        'status' => 'published',
        'title' => ['sr' => 'Korporativni fitnes', 'en' => 'Corporate fitness'],
        'lead' => [
            'sr' => 'Paketi za firme koje žele da zaposlenima omoguće redovan trening.',
            'en' => 'Packages for companies that want to give their staff regular access to training.',
        ],
        'body' => [
            'sr' => '<h2>Šta nudimo</h2><ul><li>mesečne, polugodišnje i godišnje pretplate za grupe zaposlenih</li><li>pristup teretani u celom radnom vremenu, od 06:00 do 23:00</li><li>besplatan parking ispred TC Big Fashion</li></ul><p>Cenu dogovaramo prema broju zaposlenih i trajanju saradnje. Pošalji upit i javićemo se sa predlogom.</p>',
            'en' => '<h2>What we offer</h2><ul><li>monthly, six-month and annual subscriptions for groups of employees</li><li>gym access during all opening hours, from 06:00 to 23:00</li><li>free parking in front of the Big Fashion centre</li></ul><p>Pricing depends on the number of employees and the length of the agreement. Send us an enquiry and we will come back with a proposal.</p>',
        ],
        'seo_title' => ['sr' => 'Korporativni fitnes za firme | Fit Sport Pančevo', 'en' => 'Corporate fitness for companies | Fit Sport Pančevo'],
        'seo_description' => [
            'sr' => 'Korporativni paketi Fit Sport teretane u Pančevu: mesečne, polugodišnje i godišnje pretplate za zaposlene. Pošaljite upit.',
            'en' => 'Corporate packages at Fit Sport gym in Pančevo: monthly, six-month and annual subscriptions for employees. Send an enquiry.',
        ],
    ],

    'partners' => [
        'status' => 'published',
        'title' => ['sr' => 'Partneri', 'en' => 'Partners'],
        'lead' => [
            'sr' => 'Firme i brendovi sa kojima sarađujemo.',
            'en' => 'The companies and brands we work with.',
        ],
        'body' => null,
        'seo_title' => ['sr' => 'Partneri | Fit Sport Pančevo', 'en' => 'Partners | Fit Sport Pančevo'],
        'seo_description' => [
            'sr' => 'Firme i brendovi sa kojima sarađuje Fit Sport teretana u Pančevu, sa kratkim opisom svake saradnje.',
            'en' => 'Companies and brands that work with Fit Sport gym in Pančevo, with a short description of each partnership.',
        ],
    ],

    'faq' => [
        'status' => 'published',
        'title' => ['sr' => 'Česta pitanja', 'en' => 'Frequently asked questions'],
        'lead' => [
            'sr' => 'Ne nalaziš odgovor? Pozovi nas ili pošalji poruku.',
            'en' => 'Can\'t find what you need? Call us or send a message.',
        ],
        'body' => null,
        'seo_title' => ['sr' => 'Česta pitanja | Fit Sport Pančevo', 'en' => 'FAQ | Fit Sport Pančevo'],
        'seo_description' => [
            'sr' => 'Odgovori o radnom vremenu, parkingu, plaćanju, probnom treningu i personalnim treninzima u Fit Sport teretani u Pančevu.',
            'en' => 'Answers about opening hours, parking, payment, trial sessions and personal training at Fit Sport gym in Pančevo.',
        ],
    ],

    'news' => [
        'status' => 'published',
        'title' => ['sr' => 'Novosti', 'en' => 'News'],
        'lead' => [
            'sr' => 'Obaveštenja o rasporedu, radnom vremenu i novim programima.',
            'en' => 'Updates on the timetable, opening hours and new programmes.',
        ],
        'body' => null,
        'seo_title' => ['sr' => 'Novosti | Fit Sport Pančevo', 'en' => 'News | Fit Sport Pančevo'],
        'seo_description' => [
            'sr' => 'Novosti iz Fit Sport teretane u Pančevu: izmene rasporeda, radno vreme i novi programi.',
            'en' => 'News from Fit Sport gym in Pančevo: timetable changes, opening hours and new programmes.',
        ],
    ],

    'contact' => [
        'status' => 'published',
        'title' => ['sr' => 'Kontakt', 'en' => 'Contact'],
        'lead' => [
            'sr' => 'Fit Sport ima tri kluba u Pančevu: Big Fashion, Nova Misa i Centar, nekadašnji Octagon. Svaki klub ima svoj telefon.',
            'en' => 'Fit Sport has three clubs in Pančevo: Big Fashion, Nova Misa and Centar, formerly Octagon. Each club has its own phone line.',
        ],
        'body' => [
            'sr' => '<p>Najbrže je da pozoveš klub u koji dolaziš. Ako pišeš preko forme, izaberi klub i odgovorićemo na e-mail koji ostaviš.</p>',
            'en' => '<p>The quickest way is to call the club you train at. If you write through the form, pick the club and we will reply to the email address you leave.</p>',
        ],
        'seo_title' => ['sr' => 'Kontakt i adresa | Fit Sport Pančevo', 'en' => 'Contact and address | Fit Sport Pančevo'],
        'seo_description' => [
            'sr' => 'Kontakt Fit Sport klubova u Pančevu: Big Fashion, Nova Misa i Centar (nekadašnji Octagon). Telefoni, adrese i forma za poruku.',
            'en' => 'Contact the Fit Sport clubs in Pančevo: Big Fashion, Nova Misa and Centar (formerly Octagon). Phone numbers, addresses and a message form.',
        ],
    ],

    'feedback' => [
        'status' => 'published',
        'title' => ['sr' => 'Žalbe i sugestije', 'en' => 'Complaints and suggestions'],
        'lead' => [
            'sr' => 'Pohvale, primedbe i predlozi idu direktno upravi kluba. Odgovaramo na e-mail koji ostaviš.',
            'en' => 'Praise, complaints and suggestions go straight to the club management. We reply to the email address you leave.',
        ],
        'body' => [
            'sr' => '<p>Poruke vidi samo uprava kluba. Podatke iz forme koristimo samo da bismo odgovorili i rešili prijavu, i čuvamo ih ograničeno vreme, kako je opisano u politici privatnosti.</p><p>Posle slanja dobijaš broj prijave, koji možeš da navedeš ako nas kontaktiraš ponovo.</p>',
            'en' => '<p>Only the club management can see these messages. We use the details from the form only to reply and resolve your report, and we keep them for a limited time as described in the privacy policy.</p><p>After sending you will get a reference number you can quote if you contact us again.</p>',
        ],
        'seo_title' => ['sr' => 'Žalbe i sugestije | Fit Sport Pančevo', 'en' => 'Complaints and suggestions | Fit Sport Pančevo'],
        'seo_description' => [
            'sr' => 'Pošalji pohvalu, primedbu ili predlog upravi Fit Sport teretane u Pančevu. Svaka prijava dobija broj i odgovor na e-mail.',
            'en' => 'Send praise, a complaint or a suggestion to the management of Fit Sport gym in Pančevo. Every report gets a reference number and an email reply.',
        ],
    ],

    'privacy' => [
        'status' => 'published',
        'requires_legal_approval' => true,
        'title' => ['sr' => 'Politika privatnosti', 'en' => 'Privacy policy'],
        'lead' => [
            'sr' => 'Koje podatke sajt prikuplja, zašto i koliko dugo ih čuvamo.',
            'en' => 'What data the website collects, why, and how long we keep it.',
        ],
        'body' => [
            'sr' => $legalDraftSr
                .'<h2>Rukovalac podacima</h2><p>Fit Sport Pančevo, kontakt: kontakt@fitsport.co.rs. Naziv pravnog lica, matični broj, PIB i adresa sedišta čekaju potvrdu.</p>'
                .'<h2>Kontakt forma</h2><p>Prikupljamo ime, e-mail, telefon (nije obavezan) i poruku, samo da bismo odgovorili na upit. Poruke se brišu posle 24 meseca.</p>'
                .'<h2>Žalbe i sugestije</h2><p>Prikupljamo ime (nije obavezno), e-mail, telefon (nije obavezan) i sadržaj prijave. Rešene i zatvorene prijave brišu se posle 36 meseci.</p>'
                .'<h2>Tehnički podaci</h2><p>IP adresu ne čuvamo u izvornom obliku, već samo kao jednosmerni otisak koji služi za zaštitu od zloupotrebe forme.</p>'
                .'<h2>Prava</h2><p>Možeš da zatražiš pristup, ispravku ili brisanje podataka slanjem e-maila na kontakt@fitsport.co.rs.</p>',
            'en' => $legalDraftEn
                .'<h2>Data controller</h2><p>Fit Sport Pančevo, contact: kontakt@fitsport.co.rs. The legal entity name, registration number, tax ID and registered address are awaiting confirmation.</p>'
                .'<h2>Contact form</h2><p>We collect your name, email, phone number (optional) and message, only to answer your enquiry. Messages are deleted after 24 months.</p>'
                .'<h2>Complaints and suggestions</h2><p>We collect your name (optional), email, phone number (optional) and the content of your report. Resolved and closed reports are deleted after 36 months.</p>'
                .'<h2>Technical data</h2><p>We do not store your IP address in its original form, only as a one-way fingerprint used to protect the forms from abuse.</p>'
                .'<h2>Your rights</h2><p>You can ask for access to, correction of or deletion of your data by emailing kontakt@fitsport.co.rs.</p>',
        ],
        'seo_title' => ['sr' => 'Politika privatnosti | Fit Sport Pančevo', 'en' => 'Privacy policy | Fit Sport Pančevo'],
        'seo_description' => [
            'sr' => 'Politika privatnosti sajta Fit Sport Pančevo: koje podatke prikupljamo preko formi, zašto i koliko dugo ih čuvamo.',
            'en' => 'Privacy policy for the Fit Sport Pančevo website: what data the forms collect, why, and how long we keep it.',
        ],
    ],

    'cookies' => [
        'status' => 'published',
        'requires_legal_approval' => true,
        'title' => ['sr' => 'Kolačići', 'en' => 'Cookies'],
        'lead' => [
            'sr' => 'Koje kolačiće sajt koristi i zašto.',
            'en' => 'Which cookies the website uses and why.',
        ],
        'body' => [
            'sr' => $legalDraftSr
                .'<h2>Neophodni kolačići</h2><p>Sajt koristi kolačić sesije i sigurnosni kolačić (XSRF) koji štiti forme od zloupotrebe. Bez njih forme ne rade.</p>'
                .'<h2>Analitika i marketing</h2><p>Trenutno ne koristimo kolačiće za analitiku ni marketing. Ako se to promeni, tražićemo saglasnost pre postavljanja.</p>',
            'en' => $legalDraftEn
                .'<h2>Essential cookies</h2><p>The website uses a session cookie and a security cookie (XSRF) that protects the forms from abuse. The forms do not work without them.</p>'
                .'<h2>Analytics and marketing</h2><p>We do not currently use analytics or marketing cookies. If that changes, we will ask for your consent before setting them.</p>',
        ],
        'seo_title' => ['sr' => 'Politika kolačića | Fit Sport Pančevo', 'en' => 'Cookie policy | Fit Sport Pančevo'],
        'seo_description' => [
            'sr' => 'Koje kolačiće koristi sajt Fit Sport Pančevo i zašto su potrebni.',
            'en' => 'Which cookies the Fit Sport Pančevo website uses and why they are needed.',
        ],
    ],

    'terms' => [
        'status' => 'published',
        'requires_legal_approval' => true,
        'title' => ['sr' => 'Uslovi korišćenja', 'en' => 'Terms of use'],
        'lead' => [
            'sr' => 'Uslovi korišćenja sajta Fit Sport Pančevo.',
            'en' => 'Terms of use for the Fit Sport Pančevo website.',
        ],
        'body' => [
            'sr' => $legalDraftSr
                .'<h2>Sadržaj sajta</h2><p>Cene, raspored i radno vreme mogu da se promene. Ako nešto nije jasno, proveri telefonom pre dolaska.</p>'
                .'<h2>Forme</h2><p>Forme služe za upite, žalbe i sugestije. Zloupotreba formi nije dozvoljena.</p>',
            'en' => $legalDraftEn
                .'<h2>Website content</h2><p>Prices, the timetable and opening hours may change. If anything is unclear, please call before you visit.</p>'
                .'<h2>Forms</h2><p>The forms are for enquiries, complaints and suggestions. Misuse of the forms is not allowed.</p>',
        ],
        'seo_title' => ['sr' => 'Uslovi korišćenja | Fit Sport Pančevo', 'en' => 'Terms of use | Fit Sport Pančevo'],
        'seo_description' => [
            'sr' => 'Uslovi korišćenja sajta Fit Sport Pančevo: sadržaj sajta, cene i korišćenje formi.',
            'en' => 'Terms of use for the Fit Sport Pančevo website: site content, prices and use of the forms.',
        ],
    ],

];
