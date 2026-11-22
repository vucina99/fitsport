<?php

/*
|--------------------------------------------------------------------------
| Location copy and facts
|--------------------------------------------------------------------------
| Big Fashion: facts from the existing site (see .claude/docs/SOURCE_AUDIT.md),
| pending owner reconfirmation. Centar: facts from octagonpancevo.rs (Fit Sport
| took over Octagon; owner, 22.11.2026), including the map link and the
| coordinates inside it. Nova Misa is real but unverified: no address, phone,
| coordinates or map link until the owner enters them. Editors may rewrite
| copy freely; keep the flags (is_demo / is_verified / is_indexable) honest.
|
| latitude / longitude / map_url: optional, only with a sourced value.
|
| name: short location name WITHOUT the brand. The location page H1 renders
| "Fit Sport" + name and the ExerciseGym JSON-LD name is "Fit Sport " + name,
| so including the brand here would print it twice.
|
| story: rich HTML limited to h2, h3, p and ul/li (the page already owns the h1).
| Demo copy describes a concept only: no address, opening date or claim that
| the location exists.
|
| hours: ISO day of week => [opens, closes] or null for closed.
*/

return [

    [
        'slug' => 'big-fashion-pancevo',
        'sort_order' => 1,
        'accent' => 'orange',
        'status' => 'published',
        'is_demo' => false,
        'is_verified' => true,
        'is_indexable' => true,
        'verification_note' => 'Izvor: fitsport.co.rs (kontakt, cenovnik, treninzi), preuzeto 21.11.2026. Vlasnik treba da potvrdi pre lansiranja.',
        'address_line' => 'Miloša Obrenovića 12, lokal 23 (TC Big Fashion)',
        'city' => 'Pančevo',
        'postal_code' => '26000',
        'phone' => '+381 13 332 303',
        'email' => 'kontakt@fitsport.co.rs',
        'name' => [
            'sr' => 'Big Fashion',
            'en' => 'Big Fashion',
        ],
        'tagline' => [
            'sr' => 'Teretana u TC Big Fashion, sa besplatnim parkingom ispred centra.',
            'en' => 'A gym inside the Big Fashion centre, with free parking out front.',
        ],
        'intro' => [
            'sr' => 'Sala sa Technogym spravama za snagu i kardio, slobodnim tegovima i prostorom za funkcionalni trening. Dolaziš kad tebi odgovara, od šest ujutru do jedanaest uveče, i radnim danima i vikendom, a parking ispred centra je besplatan.',
            'en' => 'A gym floor with Technogym strength and cardio machines, free weights and space for functional training. Come in whenever it suits you, from 6am to 11pm on weekdays and at weekends, and park for free in front of the centre.',
        ],
        'story' => [
            'sr' => '<h2>Teretana u tržnom centru</h2>'
                .'<p>Nalazimo se u tržnom centru Big Fashion, Miloša Obrenovića 12, lokal 23. Parking ispred centra je besplatan, pa trening lako uklopiš pre posla, posle posla ili uz odlazak u kupovinu.</p>'
                .'<h2>Kako je sala podeljena</h2>'
                .'<p>Prostor ima tri celine, tako da kardio, rad sa tegovima i funkcionalne vežbe ne smetaju jedni drugima.</p>'
                .'<ul>'
                .'<li>Zona snage: sprave za snagu, benč klupe, Smith mašina, kablovske sprave i slobodni tegovi.</li>'
                .'<li>Kardio zona: trake za trčanje, eliptični trenažeri, bicikli i stepperi.</li>'
                .'<li>Funkcionalna zona: kettlebell-i, medicinke, TRX trake i slobodan prostor za vežbe sa sopstvenom težinom.</li>'
                .'</ul>'
                .'<h2>Grupni i personalni treninzi</h2>'
                .'<p>U Big Fashionu se održavaju grupni programi kao što su HIIT, Tae Bo i Zumba. Termine za tekuću nedelju proveri u rasporedu ili nas pozovi.</p>'
                .'<p>Ako želiš plan napravljen za tvoj cilj, personalni trening možeš da uzmeš kao pojedinačan termin ili kao mesečni paket sa tri treninga nedeljno.</p>'
                .'<h2>Prvi dolazak</h2>'
                .'<p>Javi se pre prvog dolaska i dogovorićemo probni trening. Članarina je bez ugovora: biraš mesečnu članarinu, dnevni termin ili paket od 12 termina. Plaćanje je trenutno samo gotovinom.</p>',
            'en' => '<h2>A gym inside a shopping centre</h2>'
                .'<p>You will find us in the Big Fashion shopping centre at Miloša Obrenovića 12, unit 23. Parking in front of the centre is free, so a session fits easily before work, after work or around your shopping.</p>'
                .'<h2>How the gym is laid out</h2>'
                .'<p>The floor is split into three areas, so cardio, lifting and functional work do not get in each other\'s way.</p>'
                .'<ul>'
                .'<li>Strength area: strength machines, benches, a Smith machine, cable stations and free weights.</li>'
                .'<li>Cardio area: treadmills, cross-trainers, bikes and steppers.</li>'
                .'<li>Functional zone: kettlebells, medicine balls, TRX straps and open floor space for bodyweight work.</li>'
                .'</ul>'
                .'<h2>Group classes and personal training</h2>'
                .'<p>Big Fashion runs group classes such as HIIT, Tae Bo and Zumba. Check the timetable for this week\'s sessions, or give us a call.</p>'
                .'<p>If you want a plan built around your goal, personal training is available as a single session or as a monthly package with three sessions a week.</p>'
                .'<h2>Your first visit</h2>'
                .'<p>Get in touch before your first visit and we will arrange a trial session. Memberships come with no contract: choose a monthly membership, a day pass or a 12-visit pack. Payment is currently cash only.</p>',
        ],
        'highlights' => [
            'sr' => [
                ['title' => 'Technogym oprema', 'text' => 'Sprave za snagu i kardio, uz slobodne tegove i funkcionalnu zonu.'],
                ['title' => 'Svaki dan 06:00-23:00', 'text' => 'Isto radno vreme radnim danima i vikendom, pa trening ne zavisi od smene.'],
                ['title' => 'Besplatan parking', 'text' => 'Parking je odmah ispred tržnog centra Big Fashion i ne plaća se.'],
                ['title' => 'Bez ugovora', 'text' => 'Mesečna članarina, dnevni termin ili paket od 12 termina.'],
            ],
            'en' => [
                ['title' => 'Technogym equipment', 'text' => 'Strength and cardio machines, plus free weights and a functional zone.'],
                ['title' => 'Every day 06:00-23:00', 'text' => 'The same hours on weekdays and at weekends, so shift work is no obstacle.'],
                ['title' => 'Free parking', 'text' => 'Parking is right in front of the Big Fashion centre and costs nothing.'],
                ['title' => 'No contract', 'text' => 'A monthly membership, a day pass or a 12-visit pack.'],
            ],
        ],
        'amenities' => [
            'sr' => ['Technogym oprema', 'Zona snage', 'Slobodni tegovi', 'Kardio zona', 'Funkcionalna zona', 'Grupni treninzi', 'Personalni treninzi', 'Probni trening po dogovoru', 'Besplatan parking'],
            'en' => ['Technogym equipment', 'Strength area', 'Free weights', 'Cardio area', 'Functional zone', 'Group classes', 'Personal training', 'Trial session by arrangement', 'Free parking'],
        ],
        'seo_title' => [
            'sr' => 'Fit Sport Big Fashion | Teretana, Miloša Obrenovića 12',
            'en' => 'Fit Sport Big Fashion | Gym at Miloša Obrenovića 12',
        ],
        'seo_description' => [
            'sr' => 'Teretana u TC Big Fashion u Pančevu: Technogym oprema, HIIT, Tae Bo, Zumba i personalni treninzi. Besplatan parking, radimo svaki dan 06:00-23:00.',
            'en' => 'Gym at the Big Fashion centre in Pančevo: Technogym equipment, HIIT, Tae Bo, Zumba and personal training. Free parking, open daily 06:00-23:00.',
        ],
        'hours' => [
            1 => ['06:00', '23:00'], 2 => ['06:00', '23:00'], 3 => ['06:00', '23:00'], 4 => ['06:00', '23:00'],
            5 => ['06:00', '23:00'], 6 => ['06:00', '23:00'], 7 => ['06:00', '23:00'],
        ],
        'hours_note' => null,
    ],

    [
        'slug' => 'nova-misa-pancevo',
        'sort_order' => 2,
        'accent' => 'teal',
        // Real location (owner, 2026-11-22). Address, phone and hours are entered in the CMS,
        // so it stays unverified and out of the index until they are confirmed there.
        'status' => 'published',
        'is_demo' => false,
        'is_verified' => false,
        'is_indexable' => false,
        'verification_note' => 'Prava lokacija. Radno vreme potvrdio vlasnik (svaki dan 06:00-23:00). Uneti adresu, telefon i mejl u CMS-u, pa verifikovati lokaciju.',
        'address_line' => null,
        'city' => 'Pančevo',
        'postal_code' => '26000',
        'phone' => null,
        'email' => null,
        'name' => [
            'sr' => 'Nova Misa',
            'en' => 'Nova Misa',
        ],
        'tagline' => [
            'sr' => 'Fit Sport u naselju Nova Misa.',
            'en' => 'Fit Sport in the Nova Misa neighbourhood.',
        ],
        'intro' => [
            'sr' => 'Fit Sport teretana u naselju Nova Misa u Pančevu. Adresu, cene i raspored za ovu lokaciju uskoro objavljujemo ovde. Do tada nas pozovi ili pošalji poruku i rado ćemo odgovoriti.',
            'en' => 'The Fit Sport gym in the Nova Misa neighbourhood of Pančevo. The address, prices and schedule for this club will be published here soon. Until then, call us or send a message and we will be glad to help.',
        ],
        'story' => [
            'sr' => '<p>Ovo je jedna od tri Fit Sport lokacije u Pančevu. Detalje o prostoru, opremi i programima za Novu Misu dodajemo čim budu spremni.</p>',
            'en' => '<p>This is one of the three Fit Sport clubs in Pančevo. Details about the space, the equipment and the programmes at Nova Misa will be added as soon as they are ready.</p>',
        ],
        'highlights' => ['sr' => [], 'en' => []],
        'amenities' => ['sr' => [], 'en' => []],
        'seo_title' => [
            'sr' => 'Fit Sport Nova Misa, teretana u Pančevu',
            'en' => 'Fit Sport Nova Misa, gym in Pančevo',
        ],
        'seo_description' => [
            'sr' => 'Fit Sport u naselju Nova Misa u Pančevu. Adresa, cene i raspored za ovu lokaciju uskoro.',
            'en' => 'Fit Sport in the Nova Misa neighbourhood of Pančevo. Address, prices and schedule for this club coming soon.',
        ],
        // Owner, 2026-11-22: every club is open daily 06:00-23:00.
        'hours' => [
            1 => ['06:00', '23:00'], 2 => ['06:00', '23:00'], 3 => ['06:00', '23:00'], 4 => ['06:00', '23:00'],
            5 => ['06:00', '23:00'], 6 => ['06:00', '23:00'], 7 => ['06:00', '23:00'],
        ],
        'hours_note' => null,
    ],

    [
        'slug' => 'centar-pancevo',
        'sort_order' => 3,
        'accent' => 'ink',
        // Real location (owner, 2026-11-22): Fit Sport took over Fitness Centar OCTAGON Pančevo.
        // Every fact below comes from octagonpancevo.rs (fetched 22.11.2026); the hours come from the owner.
        'status' => 'published',
        'is_demo' => false,
        'is_verified' => true,
        'is_indexable' => true,
        'verification_note' => 'Izvor: octagonpancevo.rs (adresa, telefon, mejl, link ka mapi, opis prostora, programi, termini, cenovnik, treneri i pravilnik), preuzeto 22.11.2026. Vlasnik je 22.11.2026 potvrdio da je Fit Sport preuzeo Octagon i tražio da se ovi podaci objave za Centar. Radno vreme 06:00-23:00 potvrdio je vlasnik; stari sajt navodi 06:00-23:30, proveriti i uskladiti.',
        'address_line' => 'Zmaj Jove Jovanovića 2',
        'city' => 'Pančevo',
        'postal_code' => '26000',
        'phone' => '+381 64 58 08 173',
        'email' => 'info@octagonpancevo.rs',
        // Place link from the header of octagonpancevo.rs; the coordinates are the ones inside that link.
        'map_url' => 'https://www.google.com/maps/place/%D0%97%D0%BC%D0%B0%D1%98+%D0%88%D0%BE%D0%B2%D0%B5+%D0%88%D0%BE%D0%B2%D0%B0%D0%BD%D0%BE%D0%B2%D0%B8%D1%9B%D0%B0+2,+%D0%9F%D0%B0%D0%BD%D1%87%D0%B5%D0%B2%D0%BE/@44.8715701,20.6401187,17z/data=!3m1!4b1!4m5!3m4!1s0x475a7eeb70cb25d1:0x7af7379e19db286b!8m2!3d44.8715701!4d20.6423074?hl=sr',
        'latitude' => '44.8715701',
        'longitude' => '20.6423074',
        'name' => [
            'sr' => 'Centar',
            'en' => 'Centar',
        ],
        'tagline' => [
            'sr' => 'Nekadašnji Octagon u centru Pančeva: teretana, sala za borilačke sportove i grupni treninzi na oko 2000 m².',
            'en' => 'The former Octagon in central Pančevo: a gym floor, a combat sports hall and group classes across about 2000 m².',
        ],
        'intro' => [
            'sr' => 'Centar je klub u Zmaj Jove Jovanovića 2 koji su mnogi u Pančevu znali kao Octagon. Na oko 2000 m² su teretana sa mnogo sprava, kardio zona, posebne sale za grupne, kružne i funkcionalne treninge i sala za borilačke sportove sa ringom. Otvoreno je svaki dan od 06:00 do 23:00.',
            'en' => 'Centar is the club at Zmaj Jove Jovanovića 2 that many people in Pančevo knew as Octagon. Its roughly 2000 m² hold a gym floor full of machines, a cardio area, separate halls for group, circuit and functional training, and a combat sports hall with a ring. It is open every day from 06:00 to 23:00.',
        ],
        'story' => [
            'sr' => '<h2>Nekadašnji Octagon, sada Fit Sport</h2>'
                .'<p>Fit Sport je preuzeo Fitness Centar Octagon u Zmaj Jove Jovanovića 2. Klub sada zovemo Centar, a ko je ovde već trenirao, naći će poznat prostor.</p>'
                .'<h2>Šta sve ima na 2000 m²</h2>'
                .'<ul>'
                .'<li>Teretana sa velikim brojem sprava: leg pres, veslanje na kablu, kombinovane sprave tipa Smit, višenamenske klupe, benč, potisak za ramena i pec deck.</li>'
                .'<li>Slobodni tegovi: šipke, bučice i kettlebell-i, uz stazu za guranje sanki.</li>'
                .'<li>Kardio zona sa trakama za trčanje i biciklima.</li>'
                .'<li>Posebna sala za grupne i kružne treninge i posebna sala za funkcionalni trening.</li>'
                .'<li>Synergy 360, višenamenski kavez za kružni trening.</li>'
                .'<li>Sala za borilačke sportove sa ringom, džakovima i lutkom za sparing.</li>'
                .'</ul>'
                .'<p>Prostor ima profesionalnu ventilaciju sa grejanjem i hlađenjem, svlačionice i protein bar, gde posle treninga možeš da popiješ protein šejk.</p>'
                .'<h2>Borilački sportovi i grupni treninzi</h2>'
                .'<p>Na rasporedu su Kick Box, Cardio Kick Box, Box, MMA, Total Body Workout i Boot Camp. Kick Box treniraju i žene i muškarci, rekreativci i takmičari. Box je za one koji tek počinju, ali i za iskusne. Cardio Kick Box za žene vodi trenerka Biljana Regoje.</p>'
                .'<h2>Individualni trening i FitPass</h2>'
                .'<p>Sa personalnim trenerom možeš da radiš sam ili u paru sa drugim članom. U klubu se trenira i sa FitPass karticom, uz doplatu za grupne treninge.</p>'
                .'<h2>Pravila kluba</h2>'
                .'<ul>'
                .'<li>Članska kartica je lična. Ponesi je i prijavi se na pultu čim uđeš.</li>'
                .'<li>Novac za članarinu se ne vraća, ali članarina može da se prenese.</li>'
                .'<li>Treniraj u čistoj odeći i obući. Hrana i staklene flaše se ne unose.</li>'
                .'<li>Mlađi od 18 godina treniraju samo uz nadzor instruktora.</li>'
                .'<li>Tegove, bučice i šipke posle vežbe vrati na mesto.</li>'
                .'<li>Klub ne odgovara za lične stvari. Pre početka vežbanja preporučujemo konsultaciju sa lekarom, a svako trenira na sopstvenu odgovornost.</li>'
                .'</ul>',
            'en' => '<h2>Formerly Octagon, now Fit Sport</h2>'
                .'<p>Fit Sport has taken over the Octagon fitness centre at Zmaj Jove Jovanovića 2. We now call the club Centar, and anyone who trained here before will find a familiar space.</p>'
                .'<h2>What fits into 2000 m²</h2>'
                .'<ul>'
                .'<li>A gym floor with a large number of machines: leg press, cable row, Smith-type combination machines, multi-purpose benches, bench press, shoulder press and pec deck.</li>'
                .'<li>Free weights: barbells, dumbbells and kettlebells, plus a track for sled pushes.</li>'
                .'<li>A cardio area with treadmills and bikes.</li>'
                .'<li>A separate hall for group and circuit classes and another for functional training.</li>'
                .'<li>Synergy 360, a multi-purpose rig for circuit training.</li>'
                .'<li>A combat sports hall with a ring, heavy bags and a sparring dummy.</li>'
                .'</ul>'
                .'<p>The building has professional ventilation with heating and cooling, changing rooms and a protein bar where you can have a protein shake after your session.</p>'
                .'<h2>Combat sports and group classes</h2>'
                .'<p>The timetable includes Kickboxing, Cardio Kickboxing, Boxing, MMA, Total Body Workout and Boot Camp. Kickboxing is for women and men alike, for recreational athletes and competitors. Boxing suits complete beginners as well as experienced boxers. Coach Biljana Regoje leads Cardio Kickboxing for women.</p>'
                .'<h2>Individual training and FitPass</h2>'
                .'<p>You can work with a personal trainer on your own or as a pair with another member. FitPass cards are accepted, with a supplement for group classes.</p>'
                .'<h2>Club rules</h2>'
                .'<ul>'
                .'<li>Your membership card is personal. Bring it and check in at the desk as soon as you arrive.</li>'
                .'<li>Membership fees are not refunded, but a membership can be transferred.</li>'
                .'<li>Train in clean clothes and shoes. Food and glass bottles stay outside.</li>'
                .'<li>Under 18s train only under the supervision of an instructor.</li>'
                .'<li>Put plates, dumbbells and barbells back after use.</li>'
                .'<li>The club is not responsible for personal belongings. We recommend seeing a doctor before you start training, and everyone trains at their own risk.</li>'
                .'</ul>',
        ],
        'highlights' => [
            'sr' => [
                ['title' => 'Oko 2000 m²', 'text' => 'Teretana, kardio zona i posebne sale za grupne, funkcionalne i borilačke treninge.'],
                ['title' => 'Sala sa ringom', 'text' => 'Ring, džakovi i lutka za sparing za Kick Box, Box i MMA.'],
                ['title' => 'Synergy 360 kavez', 'text' => 'Višenamenski kavez za kružni trening.'],
                ['title' => 'FitPass', 'text' => 'Treniraj sa FitPass karticom, uz doplatu za grupne treninge.'],
            ],
            'en' => [
                ['title' => 'About 2000 m²', 'text' => 'A gym floor, a cardio area and separate halls for group, functional and combat training.'],
                ['title' => 'A hall with a ring', 'text' => 'A ring, heavy bags and a sparring dummy for kickboxing, boxing and MMA.'],
                ['title' => 'Synergy 360 rig', 'text' => 'A multi-purpose rig for circuit training.'],
                ['title' => 'FitPass', 'text' => 'Train with a FitPass card, with a supplement for group classes.'],
            ],
        ],
        'amenities' => [
            'sr' => ['Teretana sa velikim brojem sprava', 'Slobodni tegovi', 'Kardio zona', 'Sala za grupne i kružne treninge', 'Sala za funkcionalni trening', 'Synergy 360 kavez', 'Sala za borilačke sportove sa ringom', 'Personalni treninzi', 'Protein bar', 'Ventilacija sa grejanjem i hlađenjem', 'Svlačionice', 'FitPass'],
            'en' => ['Gym floor with many machines', 'Free weights', 'Cardio area', 'Group and circuit training hall', 'Functional training hall', 'Synergy 360 rig', 'Combat sports hall with a ring', 'Personal training', 'Protein bar', 'Ventilation with heating and cooling', 'Changing rooms', 'FitPass'],
        ],
        'seo_title' => [
            'sr' => 'Fit Sport Centar, nekadašnji Octagon u Pančevu',
            'en' => 'Fit Sport Centar, the former Octagon gym in Pančevo',
        ],
        'seo_description' => [
            'sr' => 'Teretana u Zmaj Jove Jovanovića 2 u Pančevu: oko 2000 m², kardio zona, sala sa ringom, Kick Box, Box i MMA. Primamo FitPass. Svaki dan 06:00-23:00.',
            'en' => 'Gym at Zmaj Jove Jovanovića 2, Pančevo: about 2000 m², a cardio area, a ring, kickboxing, boxing and MMA. FitPass accepted. Open daily 06:00-23:00.',
        ],
        // Owner, 2026-11-22: every club is open daily 06:00-23:00 (octagonpancevo.rs says 06:00-23:30).
        'hours' => [
            1 => ['06:00', '23:00'], 2 => ['06:00', '23:00'], 3 => ['06:00', '23:00'], 4 => ['06:00', '23:00'],
            5 => ['06:00', '23:00'], 6 => ['06:00', '23:00'], 7 => ['06:00', '23:00'],
        ],
        'hours_note' => null,
    ],

];
