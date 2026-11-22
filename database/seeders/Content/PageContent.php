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
        // Shown in the "O nama" section of the home page; editable in the CMS.
        'body' => [
            'sr' => '<p>Kod nas treniraju i oni koji tek počinju i oni koji se takmiče. U teretani radiš svojim tempom, na grupnim treninzima kao što su HIIT, Tae Bo, Zumba, kick box i boks dobijaš energiju grupe, a sa personalnim trenerom plan napravljen baš za tebe.</p>'
                .'<p>Svaki klub ima svoj karakter. Big Fashion je teretana u tržnom centru sa besplatnim parkingom, Nova Misa je klub u naselju, a Centar, nekadašnji Octagon, ima 2000 m², salu za borilačke sportove i Synergy 360 kavez. Jedno je isto svuda: otvoreni smo svakog dana od 6 ujutru do 11 uveče.</p>',
            'en' => '<p>Our members range from complete beginners to competitors. On the gym floor you train at your own pace, group classes such as HIIT, Tae Bo, Zumba, kickboxing and boxing give you the energy of the group, and a personal trainer builds a plan made just for you.</p>'
                .'<p>Every club has its own character. Big Fashion is a gym inside a shopping centre with free parking, Nova Misa is a neighbourhood club, and Centar, the former Octagon, has 2000 m², a combat sports hall and a Synergy 360 rig. One thing is the same everywhere: we are open every day from 6am to 11pm.</p>',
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
        // Owner approved publication without the draft notice on 2026-11-22.
        'legal_approved' => true,
        'title' => ['sr' => 'Politika privatnosti', 'en' => 'Privacy policy'],
        'lead' => [
            'sr' => 'Kako Fit Sport prikuplja, koristi i čuva podatke o ličnosti posetilaca sajta, i koja prava imaš u vezi sa tim.',
            'en' => 'How Fit Sport collects, uses and stores the personal data of website visitors, and what rights you have.',
        ],
        'body' => [
            'sr' => '<p>Ova politika privatnosti objašnjava kako obrađujemo podatke o ličnosti kada koristiš sajt fitsport.co.rs. Doneta je u skladu sa Zakonom o zaštiti podataka o ličnosti ("Službeni glasnik RS", br. 87/2018, u daljem tekstu: ZZPL) i Zakonom o elektronskim komunikacijama. Poslednja izmena: 22. novembar 2026.</p>'
                .'<h2>1. Rukovalac podacima</h2>'
                .'<p>Rukovalac je Fit Sport, Miloša Obrenovića 12, lokal 23 (TC Big Fashion), 26000 Pančevo. Za sva pitanja o obradi podataka i za ostvarivanje prava piši na <a href="mailto:kontakt@fitsport.co.rs">kontakt@fitsport.co.rs</a> ili pozovi +381 13 332 303.</p>'
                .'<h2>2. Koje podatke obrađujemo i zašto</h2>'
                .'<h3>Upiti preko kontakt forme</h3>'
                .'<ul><li><strong>Podaci:</strong> ime i prezime, e-mail adresa, broj telefona (nije obavezan), izabrani klub, tema i sadržaj poruke.</li>'
                .'<li><strong>Svrha:</strong> da odgovorimo na upit, zakažemo probni trening ili pošaljemo informacije o članarini.</li>'
                .'<li><strong>Pravni osnov:</strong> preduzimanje radnji na tvoj zahtev pre zaključenja ugovora (član 12. stav 1. tačka 2) ZZPL) i tvoj pristanak koji daješ označavanjem saglasnosti u formi (član 12. stav 1. tačka 1) ZZPL).</li>'
                .'<li><strong>Rok čuvanja:</strong> 24 meseca od prijema poruke, nakon čega se poruka automatski briše.</li></ul>'
                .'<h3>Žalbe, sugestije i pohvale</h3>'
                .'<ul><li><strong>Podaci:</strong> ime (nije obavezno), e-mail adresa, broj telefona (nije obavezan), vrsta prijave, tema i sadržaj, broj prijave koji ti dodeljujemo.</li>'
                .'<li><strong>Svrha:</strong> da razmotrimo prijavu, odgovorimo ti i unapredimo uslugu.</li>'
                .'<li><strong>Pravni osnov:</strong> legitimni interes da rešavamo primedbe članova i posetilaca (član 12. stav 1. tačka 6) ZZPL), a kada prijava predstavlja reklamaciju potrošača, i ispunjenje zakonske obaveze iz Zakona o zaštiti potrošača (član 12. stav 1. tačka 3) ZZPL).</li>'
                .'<li><strong>Rok čuvanja:</strong> 36 meseci od rešavanja prijave, ili duže ako to nalaže zakon.</li></ul>'
                .'<h3>Zaštita sajta i formi</h3>'
                .'<ul><li><strong>Podaci:</strong> IP adresa, koju ne čuvamo u izvornom obliku već samo kao jednosmerni kriptografski otisak, i podaci o vremenu slanja forme.</li>'
                .'<li><strong>Svrha:</strong> sprečavanje zloupotrebe formi, automatskih poruka i napada na sajt.</li>'
                .'<li><strong>Pravni osnov:</strong> legitimni interes za bezbednost sajta (član 12. stav 1. tačka 6) ZZPL).</li>'
                .'<li><strong>Rok čuvanja:</strong> isti kao rok čuvanja poruke ili prijave uz koju je otisak zabeležen.</li></ul>'
                .'<h3>Analitika posećenosti (Google Analytics)</h3>'
                .'<ul><li><strong>Podaci:</strong> pseudonimni identifikator pregledača, stranice koje si posetio, izvor posete, vrsta uređaja i pregledača, i približna lokacija (država i grad) koju Google izvodi iz IP adrese. Google Analytics 4 ne beleži niti čuva IP adrese.</li>'
                .'<li><strong>Svrha:</strong> da razumemo kako se sajt koristi i da ga poboljšamo.</li>'
                .'<li><strong>Pravni osnov:</strong> isključivo tvoj pristanak (član 12. stav 1. tačka 1) ZZPL). Bez pristanka se Google Analytics ne učitava.</li>'
                .'<li><strong>Rok čuvanja:</strong> kolačići do 2 godine, a podaci u Google Analytics nalogu najduže 14 meseci.</li></ul>'
                .'<h3>Merenje oglasa (Meta Pixel)</h3>'
                .'<ul><li><strong>Podaci:</strong> identifikator pregledača, posećene stranice i radnje na sajtu, tehnički podaci o uređaju i pregledaču. Ako si prijavljen na Facebook ili Instagram, Meta te podatke može da poveže sa tvojim nalogom.</li>'
                .'<li><strong>Svrha:</strong> merenje uspeha naših oglasa na Facebooku i Instagramu i prikazivanje oglasa osobama koje su posetile sajt.</li>'
                .'<li><strong>Pravni osnov:</strong> isključivo tvoj pristanak (član 12. stav 1. tačka 1) ZZPL). Bez pristanka se Meta Pixel ne učitava. U delu prikupljanja i prenosa podataka Fit Sport i Meta Platforms Ireland Limited su zajednički rukovaoci; za dalju obradu odgovorna je Meta, u skladu sa svojom politikom privatnosti.</li>'
                .'<li><strong>Rok čuvanja:</strong> kolačić do 90 dana.</li></ul>'
                .'<h3>Društvene mreže</h3>'
                .'<p>Na sajtu se nalaze samo linkovi ka našim profilima na Instagramu, Facebooku i TikToku. Sajt ne učitava njihove dodatke niti šalje podatke tim mrežama dok ne klikneš na link. Kada otvoriš profil, primenjuju se pravila privatnosti te mreže.</p>'
                .'<h2>3. Ko još ima pristup podacima</h2>'
                .'<p>Podatke ne prodajemo i ne ustupamo radi tuđeg marketinga. Pristup imaju samo ovlašćeni zaposleni Fit Sporta i pružaoci usluga koji podatke obrađuju po našem nalogu i uz ugovornu obavezu poverljivosti: pružalac usluge smeštaja sajta (hosting), pružalac usluge slanja e-pošte, Google Ireland Limited (Google Analytics) i Meta Platforms Ireland Limited (Meta Pixel). Podatke možemo dostaviti državnim organima samo kada to zakon nalaže.</p>'
                .'<h2>4. Prenos podataka u druge države</h2>'
                .'<p>Google i Meta mogu da obrađuju podatke i van Srbije, uključujući Sjedinjene Američke Države. Takav prenos vrši se samo uz mere zaštite koje predviđa ZZPL, kao što su standardne ugovorne klauzule i okvir za zaštitu podataka između EU i SAD (EU-U.S. Data Privacy Framework), kojem su ove kompanije pristupile.</p>'
                .'<h2>5. Tvoja prava</h2>'
                .'<ul><li>pravo na pristup podacima i kopiju podataka koje obrađujemo,</li>'
                .'<li>pravo na ispravku i dopunu netačnih ili nepotpunih podataka,</li>'
                .'<li>pravo na brisanje podataka,</li>'
                .'<li>pravo na ograničenje obrade,</li>'
                .'<li>pravo na prenosivost podataka,</li>'
                .'<li>pravo na prigovor na obradu zasnovanu na legitimnom interesu,</li>'
                .'<li>pravo da u svakom trenutku opozoveš pristanak, bez uticaja na zakonitost obrade pre opoziva. Pristanak za kolačiće menjaš preko linka "Podešavanja kolačića" u dnu svake stranice.</li></ul>'
                .'<p>Zahtev pošalji na <a href="mailto:kontakt@fitsport.co.rs">kontakt@fitsport.co.rs</a>. Odgovaramo bez odlaganja, a najkasnije u roku od 30 dana od prijema zahteva. Taj rok možemo produžiti za još 60 dana kada je to neophodno zbog složenosti ili broja zahteva, o čemu ćemo te obavestiti.</p>'
                .'<p>Ako smatraš da obrada nije zakonita, imaš pravo da podneseš pritužbu Povereniku za informacije od javnog značaja i zaštitu podataka o ličnosti, Bulevar kralja Aleksandra 15, 11120 Beograd, <a href="https://www.poverenik.rs">www.poverenik.rs</a>.</p>'
                .'<h2>6. Bezbednost podataka</h2>'
                .'<p>Sajt koristi šifrovanu vezu (HTTPS). Poruke i prijave vide samo ovlašćeni zaposleni, sa nalozima koji imaju tačno određene uloge, a svaka radnja u administraciji se beleži. Podatke čuvamo samo onoliko dugo koliko je navedeno u ovoj politici, nakon čega se automatski brišu.</p>'
                .'<h2>7. Maloletna lica</h2>'
                .'<p>Sajt nije namenjen deci mlađoj od 15 godina. Ako je mlađe lice poslalo podatke bez saglasnosti roditelja ili staratelja, roditelj nam se može obratiti i podatke ćemo obrisati.</p>'
                .'<h2>8. Automatizovano odlučivanje</h2>'
                .'<p>Ne donosimo odluke isključivo na osnovu automatizovane obrade, uključujući profilisanje, koje bi proizvele pravne posledice po tebe.</p>'
                .'<h2>9. Izmene politike</h2>'
                .'<p>Ovu politiku možemo izmeniti kada se promeni način rada sajta ili propisi. Važeća verzija uvek je objavljena na ovoj stranici, sa datumom poslednje izmene na vrhu.</p>',
            'en' => '<p>This privacy policy explains how we process personal data when you use the fitsport.co.rs website. It follows the Serbian Personal Data Protection Act (Official Gazette of RS no. 87/2018, the "PDPA") and the Electronic Communications Act. Last updated: 22 November 2026.</p>'
                .'<h2>1. Data controller</h2>'
                .'<p>The controller is Fit Sport, Miloša Obrenovića 12, unit 23 (Big Fashion centre), 26000 Pančevo, Serbia. For any question about data processing or to exercise your rights, email <a href="mailto:kontakt@fitsport.co.rs">kontakt@fitsport.co.rs</a> or call +381 13 332 303.</p>'
                .'<h2>2. What data we process and why</h2>'
                .'<h3>Contact form enquiries</h3>'
                .'<ul><li><strong>Data:</strong> name, email address, phone number (optional), selected club, topic and message.</li>'
                .'<li><strong>Purpose:</strong> to answer your enquiry, book a trial session or send membership information.</li>'
                .'<li><strong>Legal basis:</strong> steps taken at your request before entering into a contract (Article 12(1)(2) PDPA) and your consent, given by ticking the box in the form (Article 12(1)(1) PDPA).</li>'
                .'<li><strong>Retention:</strong> 24 months from receipt, after which the message is deleted automatically.</li></ul>'
                .'<h3>Complaints, suggestions and praise</h3>'
                .'<ul><li><strong>Data:</strong> name (optional), email address, phone number (optional), type of report, topic and content, and the reference number we assign.</li>'
                .'<li><strong>Purpose:</strong> to review your report, reply to you and improve our service.</li>'
                .'<li><strong>Legal basis:</strong> our legitimate interest in handling feedback from members and visitors (Article 12(1)(6) PDPA) and, where the report is a consumer complaint, compliance with the Consumer Protection Act (Article 12(1)(3) PDPA).</li>'
                .'<li><strong>Retention:</strong> 36 months after the report is resolved, or longer where the law requires it.</li></ul>'
                .'<h3>Website and form security</h3>'
                .'<ul><li><strong>Data:</strong> your IP address, which we never store in its original form but only as a one-way cryptographic fingerprint, and the time the form was sent.</li>'
                .'<li><strong>Purpose:</strong> preventing form abuse, automated messages and attacks on the website.</li>'
                .'<li><strong>Legal basis:</strong> our legitimate interest in keeping the website secure (Article 12(1)(6) PDPA).</li>'
                .'<li><strong>Retention:</strong> the same as the message or report the fingerprint belongs to.</li></ul>'
                .'<h3>Visitor analytics (Google Analytics)</h3>'
                .'<ul><li><strong>Data:</strong> a pseudonymous browser identifier, pages visited, how you reached the site, device and browser type, and an approximate location (country and city) that Google derives from your IP address. Google Analytics 4 does not log or store IP addresses.</li>'
                .'<li><strong>Purpose:</strong> to understand how the website is used and improve it.</li>'
                .'<li><strong>Legal basis:</strong> your consent only (Article 12(1)(1) PDPA). Without consent, Google Analytics is not loaded.</li>'
                .'<li><strong>Retention:</strong> cookies for up to 2 years, data in the Google Analytics account for no longer than 14 months.</li></ul>'
                .'<h3>Advertising measurement (Meta Pixel)</h3>'
                .'<ul><li><strong>Data:</strong> a browser identifier, pages visited and actions on the site, and technical data about your device and browser. If you are logged in to Facebook or Instagram, Meta may link this data to your account.</li>'
                .'<li><strong>Purpose:</strong> measuring how our Facebook and Instagram ads perform and showing ads to people who have visited the website.</li>'
                .'<li><strong>Legal basis:</strong> your consent only (Article 12(1)(1) PDPA). Without consent, Meta Pixel is not loaded. For collecting and transmitting the data, Fit Sport and Meta Platforms Ireland Limited are joint controllers; Meta is responsible for any further processing under its own privacy policy.</li>'
                .'<li><strong>Retention:</strong> the cookie lasts up to 90 days.</li></ul>'
                .'<h3>Social networks</h3>'
                .'<p>The website only links to our Instagram, Facebook and TikTok profiles. It does not load their plugins or send them any data until you click a link. Once you open a profile, that network&#39;s privacy rules apply.</p>'
                .'<h2>3. Who else has access to the data</h2>'
                .'<p>We do not sell personal data or share it for anyone else&#39;s marketing. Access is limited to authorised Fit Sport staff and to service providers that process data on our behalf under a contractual duty of confidentiality: our website hosting provider, our email delivery provider, Google Ireland Limited (Google Analytics) and Meta Platforms Ireland Limited (Meta Pixel). We disclose data to public authorities only where the law requires it.</p>'
                .'<h2>4. International transfers</h2>'
                .'<p>Google and Meta may process data outside Serbia, including in the United States. Such transfers take place only with the safeguards provided for in the PDPA, such as standard contractual clauses and the EU-U.S. Data Privacy Framework, in which these companies participate.</p>'
                .'<h2>5. Your rights</h2>'
                .'<ul><li>the right to access your data and receive a copy,</li>'
                .'<li>the right to have inaccurate or incomplete data corrected,</li>'
                .'<li>the right to erasure,</li>'
                .'<li>the right to restrict processing,</li>'
                .'<li>the right to data portability,</li>'
                .'<li>the right to object to processing based on legitimate interest,</li>'
                .'<li>the right to withdraw consent at any time, without affecting the lawfulness of processing before withdrawal. You can change your cookie choices through the "Cookie settings" link at the bottom of every page.</li></ul>'
                .'<p>Send your request to <a href="mailto:kontakt@fitsport.co.rs">kontakt@fitsport.co.rs</a>. We reply without undue delay and no later than 30 days after receiving it. Where necessary because of the complexity or number of requests, we may extend this by a further 60 days and will let you know.</p>'
                .'<p>If you believe the processing is unlawful, you may lodge a complaint with the Commissioner for Information of Public Importance and Personal Data Protection, Bulevar kralja Aleksandra 15, 11120 Belgrade, <a href="https://www.poverenik.rs">www.poverenik.rs</a>.</p>'
                .'<h2>6. Data security</h2>'
                .'<p>The website uses an encrypted connection (HTTPS). Messages and reports are visible only to authorised staff whose accounts have clearly defined roles, and every action in the administration area is logged. We keep data only for the periods set out in this policy, after which it is deleted automatically.</p>'
                .'<h2>7. Children</h2>'
                .'<p>The website is not intended for children under 15. If a younger person has sent us data without the consent of a parent or guardian, the parent can contact us and we will delete it.</p>'
                .'<h2>8. Automated decision-making</h2>'
                .'<p>We do not make decisions based solely on automated processing, including profiling, that produce legal effects for you.</p>'
                .'<h2>9. Changes to this policy</h2>'
                .'<p>We may update this policy when the way the website works or the law changes. The current version is always published on this page, with the date of the last update at the top.</p>',
        ],
        'seo_title' => ['sr' => 'Politika privatnosti | Fit Sport Pančevo', 'en' => 'Privacy policy | Fit Sport Pančevo'],
        'seo_description' => [
            'sr' => 'Kako Fit Sport obrađuje podatke sa sajta: kontakt forma, žalbe, Google Analytics i Meta Pixel, rokovi čuvanja i tvoja prava po ZZPL.',
            'en' => 'How Fit Sport processes website data: contact form, complaints, Google Analytics and Meta Pixel, retention periods and your rights.',
        ],
    ],

    'cookies' => [
        'status' => 'published',
        'requires_legal_approval' => true,
        // Owner approved publication without the draft notice on 2026-11-22.
        'legal_approved' => true,
        'title' => ['sr' => 'Politika kolačića', 'en' => 'Cookie policy'],
        'lead' => [
            'sr' => 'Koje kolačiće sajt koristi, čemu služe, koliko traju i kako menjaš svoj izbor.',
            'en' => 'Which cookies the website uses, what they do, how long they last and how to change your choice.',
        ],
        'body' => [
            'sr' => '<p>Ova politika objašnjava kako sajt fitsport.co.rs koristi kolačiće i slične tehnologije, u skladu sa Zakonom o elektronskim komunikacijama i Zakonom o zaštiti podataka o ličnosti. Poslednja izmena: 22. novembar 2026.</p>'
                .'<h2>1. Šta su kolačići</h2>'
                .'<p>Kolačići su male tekstualne datoteke koje sajt postavlja u tvoj pregledač. Neki su neophodni da bi sajt radio, a drugi nam pomažu da merimo posećenost i uspeh oglasa. Kolačiće koji nisu neophodni postavljamo samo uz tvoj prethodni pristanak.</p>'
                .'<h2>2. Kako daješ i menjaš pristanak</h2>'
                .'<p>Pri prvoj poseti sajt prikazuje obaveštenje u kom možeš da prihvatiš sve kolačiće, da ih odbiješ ili da izabereš pojedinačne kategorije. Odbijanje je jednako jednostavno kao prihvatanje i ne utiče na korišćenje sajta. Svoj izbor možeš da promeniš ili povučeš u svakom trenutku preko linka "Podešavanja kolačića" u dnu svake stranice. Kada povučeš pristanak, sajt prestaje da učitava analitičke i marketinške alate i briše njihove kolačiće sa domena sajta.</p>'
                .'<h2>3. Kolačići koje koristimo</h2>'
                .'<h3>Neophodni kolačići</h3>'
                .'<p>Bez njih sajt ne može bezbedno da radi, pa za njih nije potreban pristanak.</p>'
                .'<ul><li><strong>fit-sport-session</strong>: čuva sesiju dok koristiš sajt i forme. Postavlja ga Fit Sport, ističe posle 2 sata neaktivnosti.</li>'
                .'<li><strong>XSRF-TOKEN</strong>: štiti forme od lažnih zahteva sa drugih sajtova. Postavlja ga Fit Sport, ističe zajedno sa sesijom.</li>'
                .'<li><strong>fs_consent</strong>: pamti tvoj izbor u vezi sa kolačićima, da te ne bismo pitali pri svakoj poseti. Postavlja ga Fit Sport, traje 180 dana.</li></ul>'
                .'<h3>Analitički kolačići (Google Analytics)</h3>'
                .'<p>Postavljaju se samo ako prihvatiš analitiku. Služe za statistiku posećenosti, a podatke obrađuje Google Ireland Limited.</p>'
                .'<ul><li><strong>_ga</strong>: razlikuje posetioce pomoću nasumičnog identifikatora. Traje 2 godine.</li>'
                .'<li><strong>_ga_&lt;ID&gt;</strong>: čuva stanje sesije u Google Analytics 4. Traje 2 godine.</li></ul>'
                .'<h3>Marketinški kolačići (Meta Pixel)</h3>'
                .'<p>Postavljaju se samo ako prihvatiš marketing. Služe za merenje oglasa na Facebooku i Instagramu i za prikazivanje oglasa posetiocima sajta, a podatke obrađuje Meta Platforms Ireland Limited.</p>'
                .'<ul><li><strong>_fbp</strong>: prepoznaje pregledač radi merenja i prikazivanja oglasa. Postavlja ga Fit Sport u ime kompanije Meta, traje 90 dana.</li>'
                .'<li><strong>fr</strong>: kolačić kompanije Meta na domenu facebook.com, koristi se za prikazivanje i merenje oglasa ako si prijavljen na Facebook ili Instagram. Traje 90 dana.</li></ul>'
                .'<h2>4. Upravljanje kolačićima u pregledaču</h2>'
                .'<p>Kolačiće možeš da obrišeš ili blokiraš i u podešavanjima pregledača. Ako blokiraš neophodne kolačiće, forme na sajtu neće moći da se pošalju.</p>'
                .'<h2>5. Više informacija</h2>'
                .'<p>Detalje o tome kako obrađujemo podatke i koja prava imaš pronaći ćeš u našoj <a href="/politika-privatnosti">politici privatnosti</a>. Za pitanja piši na <a href="mailto:kontakt@fitsport.co.rs">kontakt@fitsport.co.rs</a>.</p>',
            'en' => '<p>This policy explains how the fitsport.co.rs website uses cookies and similar technologies, in line with the Serbian Electronic Communications Act and Personal Data Protection Act. Last updated: 22 November 2026.</p>'
                .'<h2>1. What cookies are</h2>'
                .'<p>Cookies are small text files that a website stores in your browser. Some are essential for the site to work, others help us measure visits and how our ads perform. We set non-essential cookies only with your prior consent.</p>'
                .'<h2>2. How you give and change consent</h2>'
                .'<p>On your first visit the website shows a notice where you can accept all cookies, reject them or choose individual categories. Rejecting is as easy as accepting and does not affect your use of the site. You can change or withdraw your choice at any time through the "Cookie settings" link at the bottom of every page. When you withdraw consent, the site stops loading analytics and marketing tools and deletes their cookies from the site&#39;s domain.</p>'
                .'<h2>3. Cookies we use</h2>'
                .'<h3>Essential cookies</h3>'
                .'<p>The website cannot work securely without them, so they do not require consent.</p>'
                .'<ul><li><strong>fit-sport-session</strong>: keeps your session while you use the site and its forms. Set by Fit Sport, expires after 2 hours of inactivity.</li>'
                .'<li><strong>XSRF-TOKEN</strong>: protects the forms against forged requests from other websites. Set by Fit Sport, expires with the session.</li>'
                .'<li><strong>fs_consent</strong>: remembers your cookie choice so we do not ask on every visit. Set by Fit Sport, lasts 180 days.</li></ul>'
                .'<h3>Analytics cookies (Google Analytics)</h3>'
                .'<p>Set only if you accept analytics. They are used for visitor statistics, and the data is processed by Google Ireland Limited.</p>'
                .'<ul><li><strong>_ga</strong>: distinguishes visitors with a random identifier. Lasts 2 years.</li>'
                .'<li><strong>_ga_&lt;ID&gt;</strong>: keeps the session state in Google Analytics 4. Lasts 2 years.</li></ul>'
                .'<h3>Marketing cookies (Meta Pixel)</h3>'
                .'<p>Set only if you accept marketing. They are used to measure ads on Facebook and Instagram and to show ads to website visitors, and the data is processed by Meta Platforms Ireland Limited.</p>'
                .'<ul><li><strong>_fbp</strong>: recognises the browser for ad measurement and delivery. Set by Fit Sport on behalf of Meta, lasts 90 days.</li>'
                .'<li><strong>fr</strong>: a Meta cookie on the facebook.com domain, used to deliver and measure ads if you are logged in to Facebook or Instagram. Lasts 90 days.</li></ul>'
                .'<h2>4. Managing cookies in your browser</h2>'
                .'<p>You can also delete or block cookies in your browser settings. If you block essential cookies, the forms on the site cannot be sent.</p>'
                .'<h2>5. More information</h2>'
                .'<p>For details of how we process data and what rights you have, see our <a href="/en/privacy-policy">privacy policy</a>. For questions, email <a href="mailto:kontakt@fitsport.co.rs">kontakt@fitsport.co.rs</a>.</p>',
        ],
        'seo_title' => ['sr' => 'Politika kolačića | Fit Sport Pančevo', 'en' => 'Cookie policy | Fit Sport Pančevo'],
        'seo_description' => [
            'sr' => 'Koje kolačiće koristi sajt Fit Sport Pančevo: neophodni, Google Analytics i Meta Pixel, koliko traju i kako menjaš pristanak.',
            'en' => 'Which cookies the Fit Sport Pančevo website uses: essential, Google Analytics and Meta Pixel, how long they last and how to change consent.',
        ],
    ],
];
