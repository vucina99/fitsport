<?php

/*
|--------------------------------------------------------------------------
| Location copy and facts
|--------------------------------------------------------------------------
| Big Fashion: facts from the existing site (see .claude/docs/SOURCE_AUDIT.md),
| pending owner reconfirmation. Nova Misa and Zagrebačka are DEMO: no real
| address, phone, coordinates or map link. Editors may rewrite copy freely;
| keep the flags (is_demo / is_verified / is_indexable) honest.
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
        // Real location (owner, 2026-11-22): the city centre club, formerly known as Octagon.
        'status' => 'published',
        'is_demo' => false,
        'is_verified' => false,
        'is_indexable' => false,
        'verification_note' => 'Prava lokacija (centar, nekadašnji Octagon). Radno vreme potvrdio vlasnik (svaki dan 06:00-23:00). Uneti adresu, telefon i mejl u CMS-u, pa verifikovati lokaciju.',
        'address_line' => null,
        'city' => 'Pančevo',
        'postal_code' => '26000',
        'phone' => null,
        'email' => null,
        'name' => [
            'sr' => 'Centar',
            'en' => 'Centar',
        ],
        'tagline' => [
            'sr' => 'Fit Sport u centru Pančeva, nekadašnji Octagon.',
            'en' => 'Fit Sport in the centre of Pančevo, formerly Octagon.',
        ],
        'intro' => [
            'sr' => 'Fit Sport u centru Pančeva, na mestu nekadašnjeg Octagona. Adresu, cene i raspored za ovu lokaciju uskoro objavljujemo ovde. Do tada nas pozovi ili pošalji poruku i rado ćemo odgovoriti.',
            'en' => 'Fit Sport in the centre of Pančevo, in the club formerly known as Octagon. The address, prices and schedule for this club will be published here soon. Until then, call us or send a message and we will be glad to help.',
        ],
        'story' => [
            'sr' => '<p>Ovo je jedna od tri Fit Sport lokacije u Pančevu. Članovi koji su trenirali u Octagonu prepoznaće mesto. Detalje o prostoru, opremi i programima dodajemo čim budu spremni.</p>',
            'en' => '<p>This is one of the three Fit Sport clubs in Pančevo. Members who trained at Octagon will recognise the place. Details about the space, the equipment and the programmes will be added as soon as they are ready.</p>',
        ],
        'highlights' => ['sr' => [], 'en' => []],
        'amenities' => ['sr' => [], 'en' => []],
        'seo_title' => [
            'sr' => 'Fit Sport Centar (nekadašnji Octagon), Pančevo',
            'en' => 'Fit Sport Centar (formerly Octagon), Pančevo',
        ],
        'seo_description' => [
            'sr' => 'Fit Sport u centru Pančeva, nekadašnji Octagon. Adresa, cene i raspored za ovu lokaciju uskoro.',
            'en' => 'Fit Sport in the centre of Pančevo, formerly Octagon. Address, prices and schedule for this club coming soon.',
        ],
        // Owner, 2026-11-22: every club is open daily 06:00-23:00.
        'hours' => [
            1 => ['06:00', '23:00'], 2 => ['06:00', '23:00'], 3 => ['06:00', '23:00'], 4 => ['06:00', '23:00'],
            5 => ['06:00', '23:00'], 6 => ['06:00', '23:00'], 7 => ['06:00', '23:00'],
        ],
        'hours_note' => null,
    ],

];
