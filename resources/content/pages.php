<?php

/*
|--------------------------------------------------------------------------
| Page copy (one entry per page key, see LocalizedRoutes::PAGES)
|--------------------------------------------------------------------------
| title, lead, body (HTML), seo_title, seo_description, both in Serbian and
| English. Serbian is the source text. English pages stay noindex until
| FITSPORT_ENGLISH_APPROVED=true (config/seo.php), so English is reviewed
| before it is indexed. Facts come from the existing site or from the owner
| (14+ years (owner, 04.12.2026), 14.000+ members and the equipment brands were given by the owner
| on 01.12.2026). Unverified marketing claims (number of trainers, "24/7",
| "official Technogym partner") are deliberately left out. The privacy and
| cookie policies were approved by the owner on 22.11.2026; a page with
| 'legal_draft' => true shows a draft notice and stays noindex.
|
| 'indexable' => false: a finished page kept out of Google on purpose (robots
| "noindex", links still followed, not in the sitemap). Owner, 11.12.2026: only
| the home page, One Pass, contact, the Big Fashion and Centar pages and the news
| posts are indexed, plus the price list (12.12.2026); every other page is noindex.
*/

return [

    'home' => [
        // Display headline: "|" marks the designed line breaks, the last line is set in orange (Home.vue).
        'title' => [
            'sr' => 'Teretana u Pančevu|tri lokacije|one pass',
            'en' => 'Gyms in Pančevo|three locations|one pass',
        ],
        'lead' => [
            'sr' => 'Fit Sport ćeš pronaći na tri lokacije u Pančevu: Big Fashion, Centar (bivši Octagon) i Misa. Uz sistem Fit Sport One Pass možeš da treniraš na sve tri lokacije.',
            'en' => 'You will find Fit Sport at three locations in Pančevo: Big Fashion, Centar (formerly Octagon) and Misa. With Fit Sport One Pass you can train at all three.',
        ],
        // Shown in the "O nama" section of the home page. Text from the owner, 01.12.2026.
        'body' => [
            'sr' => '<p>Fit Sport je deo Pančeva već <strong>14 godina</strong>. Za to vreme kroz našu teretanu prošlo je <strong>više od 14.000 vežbača</strong>. Mnogi su baš kod nas <em>prvi put trenirali</em>, a danas i sami dočekuju poznata lica i imaju svoj omiljeni termin za trening. Tu atmosferu želimo da sačuvamo u svakoj našoj teretani.</p><p>Danas možeš da treniraš na <strong>tri lokacije u Pančevu</strong>. Naći ćeš nas u <strong>Big Fashion</strong> centru, u <strong>centru grada</strong> u prostoru nekadašnjeg Octagona, a spremili smo i treću teretanu na <strong>Misi</strong>, gde te čeka <strong>1.200&nbsp;m²</strong> prostora za trening. Uz <strong>Fit Sport One Pass</strong> jedna članarina važi u sve tri teretane, pa možeš da treniraš <em>tamo gde ti tog dana najviše odgovara</em>.</p><p>Naše teretane opremili smo vrhunskim i najsavremenijim spravama svetskih brendova <strong>Technogym, Nautilus, Matrix, Precor i Concept2</strong>. Na raspolaganju su ti oprema za trening snage i kardio, grupni programi i rad sa personalnim trenerom. Ako <em>tek počinješ</em>, naši treneri su tu da ti pokažu kako da podesiš sprave i pravilno izvodiš vežbe, kao i da ti daju savet i sugestiju.</p><p><strong>Izaberi svoju teretanu i zakaži probni trening.</strong></p>',
            'en' => '<p>Fit Sport has been part of Pančevo for <strong>14 years</strong>. In that time <strong>more than 14,000 people</strong> have trained with us. For many of them it was <em>their first time training</em>, and today they greet familiar faces and have their own favourite time slot. That is the atmosphere we want to keep in every one of our gyms.</p><p>Today you can train at <strong>three locations in Pančevo</strong>. You will find us in the <strong>Big Fashion</strong> centre, in the <strong>city centre</strong> in the premises of the former Octagon, and we have also opened a third gym in <strong>Misa</strong>, with <strong>1,200&nbsp;m²</strong> of training space waiting for you. With <strong>Fit Sport One Pass</strong> one membership is valid at all three gyms, so you can train <em>wherever suits you best that day</em>.</p><p>We have equipped our gyms with top-quality, state-of-the-art machines from world brands: <strong>Technogym, Nautilus, Matrix, Precor and Concept2</strong>. Strength and cardio equipment, group classes and sessions with a personal trainer are all at your disposal. If you are <em>just starting out</em>, our coaches are there to show you how to set up the machines and do the exercises correctly, and to give you advice and tips.</p><p><strong>Choose your gym and book a trial session.</strong></p>',
        ],
        'seo_title' => ['sr' => 'Teretana Pančevo | Fit Sport, tri teretane i jedna članarina', 'en' => 'Gym in Pančevo | Fit Sport, three gyms and one membership'],
        'seo_description' => [
            'sr' => 'Tri Fit Sport teretane u Pančevu: u TC Big Fashion, u centru grada (bivši Octagon) i na Misi. Jedna članarina važi u sve tri. Svaki dan 06:00-23:00.',
            'en' => 'Three Fit Sport gyms in Pančevo: Big Fashion, the town centre (formerly Octagon) and Misa. One membership covers all three. Open daily 06:00-23:00.',
        ],
    ],

    'about' => [
        'indexable' => false,
        'title' => ['sr' => 'O nama', 'en' => 'About us'],
        'lead' => [
            'sr' => 'Već 14 godina u Pančevu, više od 14.000 vežbača i danas tri teretane sa jednom članarinom.',
            'en' => '14 years in Pančevo, more than 14,000 members and today three gyms with one membership.',
        ],
        // Text from the owner, 01.12.2026.
        'body' => [
            'sr' => '<h2>Ko smo</h2><p>Fit Sport je deo Pančeva već <strong>14 godina</strong>. Za to vreme kroz našu teretanu prošlo je <strong>više od 14.000 vežbača</strong>. Mnogi su baš kod nas <em>prvi put trenirali</em>, a danas i sami dočekuju poznata lica i imaju svoj omiljeni termin za trening.</p><blockquote><p>Tu atmosferu želimo da sačuvamo u svakoj našoj teretani.</p></blockquote><h2>Tri teretane, jedna članarina</h2><p>Danas možeš da treniraš na <strong>tri lokacije u Pančevu</strong>. Naći ćeš nas u <strong>Big Fashion</strong> centru, u <strong>centru grada</strong> u prostoru nekadašnjeg Octagona, a spremili smo i treću teretanu na <strong>Misi</strong>, gde te čeka <strong>1.200&nbsp;m²</strong> prostora za trening.</p><p>Uz <a href="/one-pass">Fit Sport One Pass</a> jedna članarina važi u sve tri teretane, pa možeš da treniraš <em>tamo gde ti tog dana najviše odgovara</em>.</p><h2>Oprema i treneri</h2><p>Naše teretane opremili smo vrhunskim i najsavremenijim spravama svetskih brendova <strong>Technogym, Nautilus, Matrix, Precor i Concept2</strong>. Na raspolaganju su ti oprema za trening snage i kardio, grupni programi i rad sa personalnim trenerom.</p><p>Ako <em>tek počinješ</em>, naši treneri su tu da ti pokažu kako da podesiš sprave i pravilno izvodiš vežbe, kao i da ti daju savet i sugestiju.</p><p><strong><a href="/lokacije">Izaberi svoju teretanu</a> i zakaži probni trening.</strong></p>',
            'en' => '<h2>Who we are</h2><p>Fit Sport has been part of Pančevo for <strong>14 years</strong>. In that time <strong>more than 14,000 people</strong> have trained with us. For many of them it was <em>their first time training</em>, and today they greet familiar faces and have their own favourite time slot.</p><blockquote><p>That is the atmosphere we want to keep in every one of our gyms.</p></blockquote><h2>Three gyms, one membership</h2><p>Today you can train at <strong>three locations in Pančevo</strong>. You will find us in the <strong>Big Fashion</strong> centre, in the <strong>city centre</strong> in the premises of the former Octagon, and we have also opened a third gym in <strong>Misa</strong>, with <strong>1,200&nbsp;m²</strong> of training space waiting for you.</p><p>With <a href="/en/one-pass">Fit Sport One Pass</a> one membership is valid at all three gyms, so you can train <em>wherever suits you best that day</em>.</p><h2>Equipment and coaches</h2><p>We have equipped our gyms with top-quality, state-of-the-art machines from world brands: <strong>Technogym, Nautilus, Matrix, Precor and Concept2</strong>. Strength and cardio equipment, group classes and sessions with a personal trainer are all at your disposal.</p><p>If you are <em>just starting out</em>, our coaches are there to show you how to set up the machines and do the exercises correctly, and to give you advice and tips.</p><p><strong><a href="/en/locations">Choose your gym</a> and book a trial session.</strong></p>',
        ],
        'seo_title' => ['sr' => 'O nama | Fit Sport Pančevo', 'en' => 'About us | Fit Sport Pančevo'],
        'seo_description' => [
            'sr' => 'Fit Sport je deo Pančeva već 14 godina. Tri teretane, jedna članarina i oprema Technogym, Nautilus, Matrix, Precor i Concept2.',
            'en' => 'Fit Sport has been part of Pančevo for 14 years. Three gyms, one membership and Technogym, Nautilus, Matrix, Precor and Concept2 equipment.',
        ],
    ],

    'locations' => [
        'indexable' => false,
        'title' => ['sr' => 'Lokacije', 'en' => 'Locations'],
        'lead' => [
            'sr' => 'Upoznaj sve tri Fit Sport teretane u Pančevu i izaberi gde želiš da treniraš. Za svaku lokaciju pogledaj adresu, radno vreme i raspored grupnih treninga.',
            'en' => 'Meet all three Fit Sport gyms in Pančevo and choose where you want to train. Check the address, opening hours and group class schedule for each location.',
        ],
        'body' => null,
        'seo_title' => ['sr' => 'Lokacije teretane u Pančevu | Fit Sport', 'en' => 'Gym locations in Pančevo | Fit Sport'],
        'seo_description' => [
            'sr' => 'Lokacije Fit Sport teretane u Pančevu: adresa, radno vreme, cene i grupni treninzi za svaku lokaciju.',
            'en' => 'Fit Sport gym locations in Pančevo: address, opening hours, prices and group classes for each location.',
        ],
    ],

    'pricing' => [
        'title' => ['sr' => 'Cenovnik', 'en' => 'Pricing'],
        'lead' => [
            'sr' => 'Pregled cena za Fit Sport One Pass, studentsku članarinu, dnevne ulaze i grupne treninge. Jedna članarina važi u sve tri naše teretane u Pančevu, a možeš je uzeti na 1, 6 ili 12 meseci.',
            'en' => 'Prices for Fit Sport One Pass, the student membership, day passes and group classes. One membership is valid at all three of our gyms in Pančevo, and you can sign up for 1, 6 or 12 months.',
        ],
        'body' => [
            'sr' => '<p>Kod paketa na 6 i 12 meseci mesečna članarina se automatski naplaćuje putem <strong>GoFitness</strong> aplikacije. Ako imaš bilo kakvo pitanje u vezi sa članarinom, pozovi nas ili nam piši putem kontakt forme.</p>',
            'en' => '<p>With the 6- and 12-month packages, the monthly membership fee is charged automatically through the <strong>GoFitness</strong> app. If you have any questions about your membership, call us or write to us using the contact form.</p>',
        ],
        'seo_title' => ['sr' => 'Cene teretane u Pančevu | Fit Sport cenovnik', 'en' => 'Gym prices in Pančevo | Fit Sport price list'],
        'seo_description' => [
            'sr' => 'Cene u Fit Sport teretanama u Pančevu: Fit Sport One Pass od 3.000 dinara mesečno, studenti 2.600, dnevni trening 700 dinara. Važi u sve tri teretane.',
            'en' => 'Prices at the Fit Sport gyms in Pančevo: Fit Sport One Pass from 3,000 dinars a month, students 2,600, a day pass 700 dinars. Valid at all three gyms.',
        ],
    ],

    // One Pass: the hero, price cards, steps and questions are built in OnePass.vue from the
    // price list; the record holds the title, the lead and an optional closing note (body).
    'one-pass' => [
        'title' => ['sr' => 'One Pass', 'en' => 'One Pass'],
        'lead' => [
            'sr' => 'Uz Fit Sport One Pass treniraš na sve tri lokacije, bilo da biraš teretanu, Tae Bo ili HIIT. Duži period donosi veću uštedu: sa paketom na 12 meseci mesečna članarina ti je niža za 40%.',
            'en' => 'With Fit Sport One Pass you train at all three locations, whether you choose the gym, Tae Bo or HIIT. A longer term saves you more: with the 12-month package your monthly membership fee is 40% lower.',
        ],
        'body' => null,
        'seo_title' => ['sr' => 'Fit Sport One Pass od 3.000 RSD | Tri teretane u Pančevu', 'en' => 'Fit Sport One Pass from 3,000 RSD | Three gyms in Pančevo'],
        'seo_description' => [
            'sr' => 'Fit Sport One Pass: jedna članarina za sve tri teretane u Pančevu. Mesec za 5.000 dinara, a na 6 meseci 3.600 i na 12 meseci 3.000 dinara mesečno.',
            'en' => 'Fit Sport One Pass: one membership for all three gyms in Pančevo. One month for 5,000 dinars, or 3,600 a month over 6 months and 3,000 a month over 12 months.',
        ],
    ],

    'trainings' => [
        'indexable' => false,
        'title' => ['sr' => 'Treninzi', 'en' => 'Training'],
        'lead' => [
            'sr' => 'Grupni treninzi u teretani Big Fashion: Tae Bo, HIIT, Hatha Yoga i Workout Yoga, u istim terminima svake nedelje.',
            'en' => 'Group classes at the Big Fashion gym: Tae Bo, HIIT, Hatha Yoga and Workout Yoga, at the same times every week.',
        ],
        'body' => [
            'sr' => '<p>Grupni treninzi imaju stalne termine tokom nedelje. Aktuelan raspored po lokaciji nalazi se na stranici Raspored.</p>',
            'en' => '<p>Group classes run at fixed times during the week. The current timetable for each location is on the Schedule page.</p>',
        ],
        'seo_title' => ['sr' => 'Grupni treninzi: Tae Bo, HIIT i joga | Fit Sport Pančevo', 'en' => 'Group classes: Tae Bo, HIIT and yoga | Fit Sport Pančevo'],
        'seo_description' => [
            'sr' => 'Tae Bo, HIIT, Hatha Yoga i Workout Yoga u Fit Sport teretani u Pančevu. Opis programa, termini i za koga su.',
            'en' => 'Tae Bo, HIIT, Hatha Yoga and Workout Yoga at Fit Sport gym in Pančevo. What each programme involves, class times and who it suits.',
        ],
    ],

    'schedule' => [
        'indexable' => false,
        'title' => ['sr' => 'Raspored grupnih treninga', 'en' => 'Group class timetable'],
        'lead' => [
            'sr' => 'Pregled svih nedeljnih termina po lokacijama i programima.',
            'en' => 'An overview of all weekly class times by location and programme.',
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
        'indexable' => false,
        'title' => ['sr' => 'Oprema', 'en' => 'Equipment'],
        'lead' => [
            'sr' => 'Sprave svetskih brendova Technogym, Nautilus, Matrix, Precor i Concept2, za trening snage, kardio i funkcionalni trening.',
            'en' => 'Machines from world brands Technogym, Nautilus, Matrix, Precor and Concept2, for strength, cardio and functional training.',
        ],
        'body' => [
            'sr' => '<h2>Svetski brendovi</h2><p>Naše teretane opremili smo vrhunskim i najsavremenijim spravama brendova <strong>Technogym, Nautilus, Matrix, Precor i Concept2</strong>. Sprave za snagu i kardio prate te <em>od prvog treninga do zahtevnijih opterećenja</em>.</p><h2>Trening snage</h2><ul><li><strong>Sprave sa pločama</strong> za noge, leđa, grudi i ramena, uz leg pres, potisak za ramena i pec deck.</li><li><strong>Kablovske sprave i Smit mašine</strong> za vežbe koje lako prilagodiš sebi.</li><li><strong>Rekovi za čučanj i benč klupe</strong>, sa olimpijskim šipkama i pločama.</li><li><strong>Bučice svih težina</strong> i višenamenske klupe.</li></ul><h2>Kardio zona</h2><p>Trake za trčanje, bicikli, eliptični trenažeri, <strong>veslački ergometri</strong> i <strong>air bike</strong>. Kardio radiš kao zagrevanje, kao poseban trening ili <em>za kraj treninga</em>.</p><h2>Funkcionalni trening</h2><p>U teretanama Big Fashion i Fit Sport Centar čeka te <strong>staza sa veštačkom travom</strong> za guranje sanki, uz prepone, medicinke i <strong>džakove za boks</strong>. Fit Sport Centar ima i <strong>Synergy 360</strong> kavez i posebnu salu za borilačke sportove.</p><h2>Šta te čeka u Fit Sportu</h2><h3>Big Fashion</h3><p>Za trening snage na raspolaganju su ti <strong>sprave sa pločama i rekovi za čučanj</strong>. Teretana ima i funkcionalnu stazu, a možeš da se pridružiš i grupnim treninzima. Parking ispred centra je besplatan.</p><h3>Misa</h3><p>Na <strong>1.200&nbsp;m²</strong> možeš da treniraš na najsavremenijim spravama vodećih svetskih brendova. Na raspolaganju su ti i kardio zona i relaks zona, u kojoj možeš da predahneš posle treninga.</p><h3>Centar</h3><p>Prostor od <strong>2.000&nbsp;m²</strong> obuhvata teretanu sa slobodnim tegovima i spravama za snagu, salu za borilačke sportove i zonu za funkcionalni trening. Pored individualnog vežbanja, u okviru centra organizujemo i grupne treninge.</p><blockquote><p>Ako tek počinješ, naši treneri su tu da ti pokažu kako da podesiš sprave i pravilno izvodiš vežbe.</p></blockquote>',
            'en' => '<h2>World brands</h2><p>Our gyms are equipped with top-quality, state-of-the-art machines from <strong>Technogym, Nautilus, Matrix, Precor and Concept2</strong>. The strength and cardio machines take you <em>from your first session all the way to heavier loads</em>.</p><h2>Strength training</h2><ul><li><strong>Plate-loaded machines</strong> for legs, back, chest and shoulders, plus a leg press, shoulder press and pec deck.</li><li><strong>Cable stations and Smith machines</strong> for exercises you can easily adapt to suit you.</li><li><strong>Squat racks and bench press stations</strong>, with Olympic barbells and plates.</li><li><strong>Dumbbells of every weight</strong> and multi-purpose benches.</li></ul><h2>Cardio area</h2><p>Treadmills, bikes, cross-trainers, <strong>rowing machines</strong> and an <strong>air bike</strong>. Use cardio as a warm-up, as a session of its own or <em>to finish your workout</em>.</p><h2>Functional training</h2><p>At both Big Fashion and Fit Sport Centar you will find an <strong>artificial turf track</strong> for sled pushes, with hurdles, medicine balls and <strong>heavy bags</strong>. Fit Sport Centar also has a <strong>Synergy 360</strong> rig and a separate combat sports hall.</p><h2>What awaits you at Fit Sport</h2><h3>Big Fashion</h3><p>For strength training you have <strong>plate-loaded machines and squat racks</strong>. The gym also has a functional track, and you can join the group classes too. Parking in front of the centre is free.</p><h3>Misa</h3><p>Across <strong>1,200&nbsp;m²</strong> you can train on state-of-the-art machines from the world\'s leading brands. You also have a cardio zone and a relaxation zone where you can catch your breath after a session.</p><h3>Centar</h3><p>The <strong>2,000&nbsp;m²</strong> space includes a gym with free weights and strength machines, a combat sports hall and a functional training zone. Alongside individual training, we also run group classes at the centre.</p><blockquote><p>If you are just starting out, our coaches are there to show you how to set up the machines and do the exercises correctly.</p></blockquote>',
        ],
        'seo_title' => ['sr' => 'Oprema i sprave | Fit Sport Pančevo', 'en' => 'Equipment and machines | Fit Sport Pančevo'],
        'seo_description' => [
            'sr' => 'Oprema u Fit Sport teretanama u Pančevu: Technogym, Nautilus, Matrix, Precor i Concept2, zona snage, kardio i funkcionalni trening.',
            'en' => 'Equipment at the Fit Sport gyms in Pančevo: Technogym, Nautilus, Matrix, Precor and Concept2, a strength area, cardio and functional training.',
        ],
    ],

    'gallery' => [
        'indexable' => false,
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
        'indexable' => false,
        'title' => ['sr' => 'Korporativni fitnes', 'en' => 'Corporate fitness'],
        'lead' => [
            'sr' => 'Paketi za firme koje žele da zaposlenima omoguće redovan trening.',
            'en' => 'Packages for companies that want to give their staff regular access to training.',
        ],
        'body' => [
            'sr' => '<h2>Šta nudimo</h2><ul><li>mesečne, polugodišnje i godišnje pretplate za grupe zaposlenih</li><li>pristup teretani svakog dana od 06:00 do 23:00</li><li>besplatan parking ispred naših teretana</li><li>mogućnost treniranja na tri lokacije: u TC Big Fashion, u centru grada ili na Misi</li></ul><p>Cenu dogovaramo prema broju zaposlenih i trajanju saradnje. Pošalji upit i javićemo se sa predlogom.</p>',
            'en' => '<h2>What we offer</h2><ul><li>monthly, six-month and annual subscriptions for groups of employees</li><li>gym access every day from 06:00 to 23:00</li><li>free parking in front of our gyms</li><li>training at three locations: the Big Fashion centre, the city centre or Misa</li></ul><p>Pricing depends on the number of employees and the length of the agreement. Send us an enquiry and we will get back to you with a proposal.</p>',
        ],
        'seo_title' => ['sr' => 'Korporativni fitnes za firme | Fit Sport Pančevo', 'en' => 'Corporate fitness for companies | Fit Sport Pančevo'],
        'seo_description' => [
            'sr' => 'Korporativni paketi Fit Sport teretane u Pančevu: mesečne, polugodišnje i godišnje pretplate za zaposlene. Pošalji upit.',
            'en' => 'Corporate packages at Fit Sport gym in Pančevo: monthly, six-month and annual subscriptions for employees. Send an enquiry.',
        ],
    ],

    'partners' => [
        'indexable' => false,
        'title' => ['sr' => 'Partneri', 'en' => 'Partners'],
        'lead' => [
            'sr' => 'Firme i brendovi sa kojima radimo: od suplemenata i aplikacije za članarinu do sprava na kojima treniraš.',
            'en' => 'The companies and brands we work with, from supplements and the membership app to the machines you train on.',
        ],
        'body' => null,
        'seo_title' => ['sr' => 'Partneri | Fit Sport Pančevo', 'en' => 'Partners | Fit Sport Pančevo'],
        'seo_description' => [
            'sr' => 'Partneri Fit Sport teretane u Pančevu: Pansport, GoFitness i Technogym, kao i Nautilus, Star Trac, Core Health & Fitness i Exigo oprema.',
            'en' => 'Fit Sport gym partners in Pančevo: Pansport, GoFitness and Technogym, plus Nautilus, Star Trac, Core Health & Fitness and Exigo equipment.',
        ],
    ],

    'faq' => [
        'indexable' => false,
        'title' => ['sr' => 'Česta pitanja', 'en' => 'Frequently asked questions'],
        'lead' => [
            'sr' => 'Ako nisi pronašao odgovor na svoje pitanje, slobodno nas pozovi ili nam pošalji poruku.',
            'en' => 'If you cannot find the answer to your question, feel free to call us or send us a message.',
        ],
        'body' => null,
        'seo_title' => ['sr' => 'Česta pitanja | Fit Sport Pančevo', 'en' => 'FAQ | Fit Sport Pančevo'],
        'seo_description' => [
            'sr' => 'Odgovori o radnom vremenu, parkingu, plaćanju, probnom treningu i Fit Sport One Pass članarini u Fit Sport teretani u Pančevu.',
            'en' => 'Answers about opening hours, parking, payment, trial sessions and the Fit Sport One Pass membership at Fit Sport gym in Pančevo.',
        ],
    ],

    'news' => [
        'indexable' => false,
        'title' => ['sr' => 'Novosti', 'en' => 'News'],
        'lead' => [
            'sr' => 'Sve aktuelnosti, važne informacije i novosti iz Fit Sporta na jednom mestu.',
            'en' => 'All the latest news and important information from Fit Sport in one place.',
        ],
        'body' => null,
        'seo_title' => ['sr' => 'Novosti | Fit Sport Pančevo', 'en' => 'News | Fit Sport Pančevo'],
        'seo_description' => [
            'sr' => 'Novosti iz Fit Sport teretane u Pančevu: izmene rasporeda, radno vreme i novi programi.',
            'en' => 'News from Fit Sport gym in Pančevo: timetable changes, opening hours and new programmes.',
        ],
    ],

    'contact' => [
        'title' => ['sr' => 'Kontakt', 'en' => 'Contact'],
        'lead' => [
            'sr' => 'Tu smo za sve informacije o treninzima, članarinama i našim lokacijama u Pančevu. Javi nam se putem mejla, telefona ili kontakt forme.',
            'en' => 'We are here to answer any questions about training, memberships and our locations in Pančevo. Get in touch by email, by phone or through the contact form.',
        ],
        'body' => [
            'sr' => '<p>Radno vreme je isto na svim lokacijama.</p>',
            'en' => '<p>The opening hours are the same at every location.</p>',
        ],
        'seo_title' => ['sr' => 'Kontakt | Fit Sport Pančevo, adrese i telefoni teretana', 'en' => 'Contact | Fit Sport Pančevo, gym addresses and phone numbers'],
        'seo_description' => [
            'sr' => 'Telefoni, adrese i radno vreme Fit Sport teretana u Pančevu: Big Fashion, Centar (bivši Octagon) i Misa. Pozovi nas ili pošalji poruku preko forme.',
            'en' => 'Phone numbers, addresses and opening hours of the Fit Sport gyms in Pančevo: Big Fashion, Centar (formerly Octagon) and Misa. Call us or send a message.',
        ],
    ],

    'feedback' => [
        'indexable' => false,
        'title' => ['sr' => 'Žalbe i sugestije', 'en' => 'Complaints and suggestions'],
        'lead' => [
            'sr' => 'Sve žalbe, primedbe i sugestije idu direktno upravi Fit Sporta. Možeš da nam pišeš putem forme ispod ili na mejl, ili da nas pozoveš.',
            'en' => 'All complaints, remarks and suggestions go straight to the Fit Sport management. You can write to us using the form below or by email, or give us a call.',
        ],
        'body' => [
            'sr' => '<p>Poruke vidi samo uprava Fit Sporta. Podatke iz forme koristimo samo da bismo ti odgovorili i rešili prijavu. Čuvamo ih ograničeno vreme, kako je opisano u politici privatnosti.</p>',
            'en' => '<p>Only Fit Sport management can see these messages. We use the details from the form only to reply to you and resolve your report. We keep them for a limited time, as described in the privacy policy.</p>',
        ],
        'seo_title' => ['sr' => 'Žalbe i sugestije | Fit Sport Pančevo', 'en' => 'Complaints and suggestions | Fit Sport Pančevo'],
        'seo_description' => [
            'sr' => 'Pošalji pohvalu, primedbu ili predlog upravi Fit Sport teretane u Pančevu. Odgovaramo na e-mail koji ostaviš.',
            'en' => 'Send praise, a complaint or a suggestion to the management of Fit Sport gym in Pančevo. We reply to the email address you give us.',
        ],
    ],

    'privacy' => [
        'indexable' => false,
        // Owner approved publication without the draft notice on 2026-11-22.
        'title' => ['sr' => 'Politika privatnosti', 'en' => 'Privacy policy'],
        'lead' => [
            'sr' => 'Kako Fit Sport prikuplja, koristi i čuva podatke o ličnosti posetilaca sajta, i koja prava imaš u vezi sa tim.',
            'en' => 'How Fit Sport collects, uses and stores the personal data of website visitors, and what rights you have.',
        ],
        'body' => [
            'sr' => '<p>Ova politika privatnosti objašnjava kako obrađujemo podatke o ličnosti kada koristiš sajt fitsport.co.rs. Doneta je u skladu sa Zakonom o zaštiti podataka o ličnosti ("Službeni glasnik RS", br. 87/2018, u daljem tekstu: ZZPL) i Zakonom o elektronskim komunikacijama. Poslednja izmena: 14. decembar 2026.</p>'
                .'<h2>1. Rukovalac podacima</h2>'
                .'<p>Rukovalac je Fit Sport, Miloša Obrenovića 12, lokal 23 (TC Big Fashion), 26000 Pančevo. Za sva pitanja o obradi podataka i za ostvarivanje prava piši na <a href="mailto:kontakt@fitsport.co.rs">kontakt@fitsport.co.rs</a> ili pozovi +381 13 332 303.</p>'
                .'<h2>2. Koje podatke obrađujemo i zašto</h2>'
                .'<h3>Upiti preko kontakt forme</h3>'
                .'<ul><li><strong>Podaci:</strong> ime i prezime, e-mail adresa, sadržaj poruke, a ako ih uneseš i broj telefona, lokacija i tema poruke. Beležimo i vreme davanja saglasnosti.</li>'
                .'<li><strong>Svrha:</strong> da odgovorimo na upit, zakažemo probni trening ili pošaljemo informacije o članarini.</li>'
                .'<li><strong>Pravni osnov:</strong> preduzimanje radnji na tvoj zahtev pre zaključenja ugovora (član 12. stav 1. tačka 2) ZZPL) i tvoj pristanak koji daješ označavanjem saglasnosti u formi (član 12. stav 1. tačka 1) ZZPL).</li>'
                .'<li><strong>Rok čuvanja:</strong> 24 meseca od prijema poruke, nakon čega se poruka automatski briše.</li></ul>'
                .'<h3>Žalbe, sugestije i pohvale</h3>'
                .'<ul><li><strong>Podaci:</strong> e-mail adresa, vrsta prijave, tema i sadržaj, broj prijave koji ti dodeljujemo, a ako ih uneseš i ime, broj telefona i lokacija na koju se prijava odnosi.</li>'
                .'<li><strong>Svrha:</strong> da razmotrimo prijavu, odgovorimo ti i unapredimo uslugu.</li>'
                .'<li><strong>Pravni osnov:</strong> legitimni interes da rešavamo primedbe članova i posetilaca (član 12. stav 1. tačka 6) ZZPL), a kada prijava predstavlja reklamaciju potrošača, i ispunjenje zakonske obaveze iz Zakona o zaštiti potrošača (član 12. stav 1. tačka 3) ZZPL).</li>'
                .'<li><strong>Rok čuvanja:</strong> 36 meseci od rešavanja prijave, ili duže ako to nalaže zakon.</li></ul>'
                .'<h3>Newsletter (obaveštenja o novostima)</h3>'
                .'<ul><li><strong>Podaci:</strong> e-mail adresa, jezik sajta na kome si se prijavio, vreme prijave, potvrde i odjave.</li>'
                .'<li><strong>Svrha:</strong> da ti pošaljemo kratko obaveštenje kada na sajtu objavimo novu vest. Prijava postaje aktivna tek kada potvrdiš adresu klikom na link iz mejla.</li>'
                .'<li><strong>Pravni osnov:</strong> tvoj pristanak (član 12. stav 1. tačka 1) ZZPL), koji u svakom trenutku povlačiš linkom za odjavu na dnu svakog mejla.</li>'
                .'<li><strong>Rok čuvanja:</strong> dok se ne odjaviš. Nepotvrđene prijave brišemo posle 7 dana, a adrese posle odjave u roku od 30 dana.</li></ul>'
                .'<h3>Zaštita sajta i formi</h3>'
                .'<ul><li><strong>Podaci:</strong> IP adresa, koju ne čuvamo u izvornom obliku, već samo kao jednosmerni kriptografski otisak, i podaci o vremenu slanja forme.</li>'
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
                .'<p>Google i Meta mogu da obrađuju podatke i van Srbije, uključujući Sjedinjene Američke Države. Takav prenos zasniva se na odgovarajućim merama zaštite iz ZZPL, pre svega na standardnim ugovornim klauzulama. Obe kompanije su, pored toga, sertifikovane po okviru za zaštitu podataka između EU i SAD (EU-U.S. Data Privacy Framework).</p>'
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
                .'<p>Sajt koristi šifrovanu vezu (HTTPS). Poruke i prijave vide samo ovlašćeni zaposleni, sa nalozima koji imaju tačno određene uloge, a važne radnje u administraciji (prijava, pregled, izmena i brisanje) se beleže. Podatke čuvamo samo onoliko dugo koliko je navedeno u ovoj politici, nakon čega se automatski brišu.</p>'
                .'<h2>7. Maloletna lica</h2>'
                .'<p>Sajt nije namenjen deci mlađoj od 15 godina. Ako je mlađe lice poslalo podatke bez saglasnosti roditelja ili staratelja, roditelj ili staratelj može da nam se obrati i obrisaćemo te podatke.</p>'
                .'<h2>8. Automatizovano odlučivanje</h2>'
                .'<p>Ne donosimo odluke isključivo na osnovu automatizovane obrade, uključujući profilisanje, koje bi proizvele pravne posledice po tebe.</p>'
                .'<h2>9. Izmene politike</h2>'
                .'<p>Ovu politiku možemo izmeniti kada se promeni način rada sajta ili propisi. Važeća verzija uvek je objavljena na ovoj stranici, sa datumom poslednje izmene na vrhu.</p>',
            'en' => '<p>This privacy policy explains how we process personal data when you use the fitsport.co.rs website. It has been adopted in accordance with the Serbian Personal Data Protection Act (Official Gazette of RS, No. 87/2018, the "PDPA") and the Electronic Communications Act. Last updated: 14 December 2026.</p>'
                .'<h2>1. Data controller</h2>'
                .'<p>The controller is Fit Sport, Miloša Obrenovića 12, unit 23 (Big Fashion centre), 26000 Pančevo, Serbia. For any question about data processing or to exercise your rights, email <a href="mailto:kontakt@fitsport.co.rs">kontakt@fitsport.co.rs</a> or call +381 13 332 303.</p>'
                .'<h2>2. What data we process and why</h2>'
                .'<h3>Contact form enquiries</h3>'
                .'<ul><li><strong>Data:</strong> full name, email address and the content of the message and, if you provide them, your phone number, location and topic. We also record when you gave your consent.</li>'
                .'<li><strong>Purpose:</strong> to answer your enquiry, book a trial session or send you membership information.</li>'
                .'<li><strong>Legal basis:</strong> steps taken at your request before entering into a contract (Article 12(1)(2) PDPA) and your consent, given by ticking the box in the form (Article 12(1)(1) PDPA).</li>'
                .'<li><strong>Retention:</strong> 24 months from receipt, after which the message is deleted automatically.</li></ul>'
                .'<h3>Complaints, suggestions and praise</h3>'
                .'<ul><li><strong>Data:</strong> email address, type of report, topic and content, the reference number we assign to you and, if you provide them, your name, phone number and the location the report concerns.</li>'
                .'<li><strong>Purpose:</strong> to review your report, reply to you and improve our service.</li>'
                .'<li><strong>Legal basis:</strong> our legitimate interest in resolving complaints and remarks from members and visitors (Article 12(1)(6) PDPA) and, where the report is a consumer complaint, compliance with a legal obligation under the Consumer Protection Act (Article 12(1)(3) PDPA).</li>'
                .'<li><strong>Retention:</strong> 36 months after the report is resolved, or longer where the law requires it.</li></ul>'
                .'<h3>Newsletter (news updates)</h3>'
                .'<ul><li><strong>Data:</strong> your email address, the language of the site you signed up on, and when you subscribed, confirmed and unsubscribed.</li>'
                .'<li><strong>Purpose:</strong> to send you a short note when we publish a new story on the website. The subscription only starts once you confirm your address through the link in our email.</li>'
                .'<li><strong>Legal basis:</strong> your consent (Article 12(1)(1) PDPA), which you can withdraw at any time through the unsubscribe link at the bottom of every email.</li>'
                .'<li><strong>Retention:</strong> until you unsubscribe. Unconfirmed sign-ups are deleted after 7 days and addresses are deleted within 30 days of unsubscribing.</li></ul>'
                .'<h3>Website and form security</h3>'
                .'<ul><li><strong>Data:</strong> your IP address, which we do not store in its original form but only as a one-way cryptographic fingerprint, and data on when the form was sent.</li>'
                .'<li><strong>Purpose:</strong> preventing form abuse, automated messages and attacks on the website.</li>'
                .'<li><strong>Legal basis:</strong> our legitimate interest in keeping the website secure (Article 12(1)(6) PDPA).</li>'
                .'<li><strong>Retention:</strong> the same as for the message or report with which the fingerprint was recorded.</li></ul>'
                .'<h3>Visitor analytics (Google Analytics)</h3>'
                .'<ul><li><strong>Data:</strong> a pseudonymous browser identifier, pages visited, how you reached the site, device and browser type, and an approximate location (country and city) that Google derives from your IP address. Google Analytics 4 does not log or store IP addresses.</li>'
                .'<li><strong>Purpose:</strong> to understand how the website is used and improve it.</li>'
                .'<li><strong>Legal basis:</strong> your consent only (Article 12(1)(1) PDPA). Without consent, Google Analytics is not loaded.</li>'
                .'<li><strong>Retention:</strong> cookies for up to 2 years, and data in the Google Analytics account for no longer than 14 months.</li></ul>'
                .'<h3>Advertising measurement (Meta Pixel)</h3>'
                .'<ul><li><strong>Data:</strong> a browser identifier, pages visited and actions on the site, and technical data about your device and browser. If you are logged in to Facebook or Instagram, Meta may link this data to your account.</li>'
                .'<li><strong>Purpose:</strong> measuring how our Facebook and Instagram ads perform and showing ads to people who have visited the website.</li>'
                .'<li><strong>Legal basis:</strong> your consent only (Article 12(1)(1) PDPA). Without consent, Meta Pixel is not loaded. As regards the collection and transmission of the data, Fit Sport and Meta Platforms Ireland Limited are joint controllers; Meta is responsible for any further processing under its own privacy policy.</li>'
                .'<li><strong>Retention:</strong> the cookie lasts up to 90 days.</li></ul>'
                .'<h3>Social networks</h3>'
                .'<p>The website only links to our Instagram, Facebook and TikTok profiles. It does not load their plugins or send them any data until you click a link. Once you open a profile, that network&#39;s privacy rules apply.</p>'
                .'<h2>3. Who else has access to the data</h2>'
                .'<p>We do not sell personal data or pass it on for third-party marketing. Access is limited to authorised Fit Sport staff and to service providers that process data on our behalf under a contractual duty of confidentiality: our website hosting provider, our email delivery provider, Google Ireland Limited (Google Analytics) and Meta Platforms Ireland Limited (Meta Pixel). We disclose data to public authorities only where the law requires it.</p>'
                .'<h2>4. International transfers</h2>'
                .'<p>Google and Meta may process data outside Serbia, including in the United States. Such transfers rely on appropriate safeguards under the PDPA, primarily standard contractual clauses. Both companies are also certified under the EU-U.S. Data Privacy Framework.</p>'
                .'<h2>5. Your rights</h2>'
                .'<ul><li>the right to access your data and receive a copy,</li>'
                .'<li>the right to have inaccurate or incomplete data corrected or completed,</li>'
                .'<li>the right to erasure,</li>'
                .'<li>the right to restrict processing,</li>'
                .'<li>the right to data portability,</li>'
                .'<li>the right to object to processing based on legitimate interest,</li>'
                .'<li>the right to withdraw consent at any time, without affecting the lawfulness of processing before withdrawal. You can change your cookie choices through the "Cookie settings" link at the bottom of every page.</li></ul>'
                .'<p>Send your request to <a href="mailto:kontakt@fitsport.co.rs">kontakt@fitsport.co.rs</a>. We reply without undue delay and in any case within 30 days of receiving it. Where necessary because of the complexity or number of requests, we may extend this period by a further 60 days, in which case we will let you know.</p>'
                .'<p>If you believe the processing is unlawful, you may lodge a complaint with the Commissioner for Information of Public Importance and Personal Data Protection, Bulevar kralja Aleksandra 15, 11120 Belgrade, <a href="https://www.poverenik.rs">www.poverenik.rs</a>.</p>'
                .'<h2>6. Data security</h2>'
                .'<p>The website uses an encrypted connection (HTTPS). Messages and reports are visible only to authorised staff whose accounts have clearly defined roles, and key actions in the administration area (sign-in, viewing, editing and deleting) are logged. We keep data only for the periods set out in this policy, after which it is deleted automatically.</p>'
                .'<h2>7. Children</h2>'
                .'<p>The website is not intended for children under 15. If a younger person has sent us data without the consent of a parent or guardian, the parent or guardian can contact us and we will delete the data.</p>'
                .'<h2>8. Automated decision-making</h2>'
                .'<p>We do not make decisions based solely on automated processing, including profiling, that produce legal effects concerning you.</p>'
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
        'indexable' => false,
        // Owner approved publication without the draft notice on 2026-11-22.
        'title' => ['sr' => 'Politika kolačića', 'en' => 'Cookie policy'],
        'lead' => [
            'sr' => 'Koje kolačiće sajt koristi, čemu služe, koliko traju i kako menjaš svoj izbor.',
            'en' => 'Which cookies the website uses, what they do, how long they last and how to change your choice.',
        ],
        'body' => [
            'sr' => '<p>Ova politika objašnjava kako sajt fitsport.co.rs koristi kolačiće i slične tehnologije, u skladu sa Zakonom o elektronskim komunikacijama i Zakonom o zaštiti podataka o ličnosti. Poslednja izmena: 12. decembar 2026.</p>'
                .'<h2>1. Šta su kolačići</h2>'
                .'<p>Kolačići su male tekstualne datoteke koje sajt postavlja u tvoj pregledač. Neki su neophodni da bi sajt radio, a drugi nam pomažu da merimo posećenost i uspeh oglasa. Kolačiće koji nisu neophodni postavljamo samo uz tvoj prethodni pristanak.</p>'
                .'<h2>2. Kako daješ i menjaš pristanak</h2>'
                .'<p>Pri prvoj poseti sajt prikazuje obaveštenje u kom možeš da prihvatiš sve kolačiće, da ih odbiješ ili da izabereš pojedinačne kategorije. Odbijanje je jednako jednostavno kao prihvatanje i ne utiče na korišćenje sajta. Svoj izbor možeš da promeniš ili povučeš u svakom trenutku preko linka "Podešavanja kolačića" u dnu svake stranice. Kada povučeš pristanak, sajt prestaje da učitava analitičke i marketinške alate i briše njihove kolačiće sa domena sajta.</p>'
                .'<h2>3. Kolačići koje koristimo</h2>'
                .'<h3>Neophodni kolačići</h3>'
                .'<p>Bez njih sajt ne može bezbedno da radi, pa za njih nije potreban pristanak.</p>'
                .'<ul><li><strong>fit-sport-session</strong>: čuva sesiju dok koristiš sajt i forme. Postavlja ga Fit Sport, ističe posle 2 sata neaktivnosti.</li>'
                .'<li><strong>XSRF-TOKEN</strong>: štiti forme od lažnih zahteva sa drugih sajtova. Postavlja ga Fit Sport, ističe zajedno sa sesijom.</li>'
                .'<li><strong>fs_consent</strong>: pamti tvoj izbor u vezi sa kolačićima, da te ne bismo pitali pri svakoj poseti. Ne sadrži podatke o tebi, samo izbor i datum. Postavlja ga Fit Sport, traje 180 dana.</li></ul>'
                .'<h3>Analitički kolačići (Google Analytics)</h3>'
                .'<p>Postavljaju se samo ako prihvatiš analitiku. Služe za statistiku posećenosti, a podatke obrađuje Google Ireland Limited.</p>'
                .'<ul><li><strong>_ga</strong>: razlikuje posetioce pomoću nasumičnog identifikatora. Traje 2 godine.</li>'
                .'<li><strong>_ga_&lt;ID&gt;</strong>: čuva stanje sesije u Google Analytics 4. Traje 2 godine.</li></ul>'
                .'<h3>Marketinški kolačići (Meta Pixel)</h3>'
                .'<p>Postavljaju se samo ako prihvatiš marketing. Služe za merenje oglasa na Facebooku i Instagramu i za prikazivanje oglasa posetiocima sajta, a podatke obrađuje Meta Platforms Ireland Limited.</p>'
                .'<ul><li><strong>_fbp</strong>: prepoznaje pregledač radi merenja i prikazivanja oglasa. Postavlja ga Fit Sport u ime kompanije Meta, traje 90 dana.</li><li><strong>_fbc</strong>: pamti da je poseta stigla preko našeg oglasa na Facebooku ili Instagramu. Postavlja se samo u tom slučaju, traje 90 dana.</li>'
                .'<li><strong>fr</strong>: kolačić kompanije Meta na domenu facebook.com, koristi se za prikazivanje i merenje oglasa ako si prijavljen na Facebook ili Instagram. Traje 90 dana.</li></ul>'
                .'<h2>4. Upravljanje kolačićima u pregledaču</h2>'
                .'<p>Kolačiće možeš da obrišeš ili blokiraš i u podešavanjima pregledača. Ako blokiraš neophodne kolačiće, forme na sajtu neće moći da se pošalju.</p>'
                .'<h2>5. Više informacija</h2>'
                .'<p>Detalje o tome kako obrađujemo podatke i koja prava imaš pronaći ćeš u našoj <a href="/politika-privatnosti">politici privatnosti</a>. Za pitanja piši na <a href="mailto:kontakt@fitsport.co.rs">kontakt@fitsport.co.rs</a>.</p>',
            'en' => '<p>This policy explains how the fitsport.co.rs website uses cookies and similar technologies, in line with the Serbian Electronic Communications Act and Personal Data Protection Act. Last updated: 12 December 2026.</p>'
                .'<h2>1. What cookies are</h2>'
                .'<p>Cookies are small text files that a website stores in your browser. Some are essential for the site to work, while others help us measure visits and how our ads perform. We set non-essential cookies only with your prior consent.</p>'
                .'<h2>2. How you give and change consent</h2>'
                .'<p>On your first visit the website shows a notice where you can accept all cookies, reject them or choose individual categories. Rejecting is as easy as accepting and does not affect your use of the site. You can change or withdraw your choice at any time through the "Cookie settings" link at the bottom of every page. When you withdraw consent, the site stops loading analytics and marketing tools and deletes their cookies from the site&#39;s domain.</p>'
                .'<h2>3. Cookies we use</h2>'
                .'<h3>Essential cookies</h3>'
                .'<p>The website cannot work securely without them, so they do not require consent.</p>'
                .'<ul><li><strong>fit-sport-session</strong>: keeps your session while you use the site and its forms. Set by Fit Sport, expires after 2 hours of inactivity.</li>'
                .'<li><strong>XSRF-TOKEN</strong>: protects the forms against forged requests from other websites. Set by Fit Sport, expires with the session.</li>'
                .'<li><strong>fs_consent</strong>: remembers your cookie choice so we do not ask on every visit. It holds no data about you, only the choice and its date. Set by Fit Sport, lasts 180 days.</li></ul>'
                .'<h3>Analytics cookies (Google Analytics)</h3>'
                .'<p>Set only if you accept analytics. They are used for visitor statistics, and the data is processed by Google Ireland Limited.</p>'
                .'<ul><li><strong>_ga</strong>: distinguishes visitors with a random identifier. Lasts 2 years.</li>'
                .'<li><strong>_ga_&lt;ID&gt;</strong>: keeps the session state in Google Analytics 4. Lasts 2 years.</li></ul>'
                .'<h3>Marketing cookies (Meta Pixel)</h3>'
                .'<p>Set only if you accept marketing. They are used to measure ads on Facebook and Instagram and to show ads to website visitors, and the data is processed by Meta Platforms Ireland Limited.</p>'
                .'<ul><li><strong>_fbp</strong>: recognises the browser for ad measurement and delivery. Set by Fit Sport on behalf of Meta, lasts 90 days.</li><li><strong>_fbc</strong>: records that you reached the site through one of our Facebook or Instagram ads. Set only in that case, lasts 90 days.</li>'
                .'<li><strong>fr</strong>: a Meta cookie on the facebook.com domain, used to deliver and measure ads if you are logged in to Facebook or Instagram. Lasts 90 days.</li></ul>'
                .'<h2>4. Managing cookies in your browser</h2>'
                .'<p>You can also delete or block cookies in your browser settings. If you block essential cookies, you will not be able to submit the forms on the site.</p>'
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
