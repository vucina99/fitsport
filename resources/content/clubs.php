<?php

/*
|--------------------------------------------------------------------------
| The three clubs
|--------------------------------------------------------------------------
| Every fact on the club pages comes from this file; change it here and deploy.
| Order = order on the site: Big Fashion, Centar, Misa (owner, 11.12.2026). `id` is stable: contact messages and feedback store
| it, so never renumber a club.
|
| Big Fashion: facts from the old site and the owner. Centar (formerly Octagon):
| facts from octagonpancevo.rs and the owner, including the map link and the
| coordinates inside it. Misa is real but not verified yet (no phone or email),
| so `verified` stays false: the page is public, but noindex, without the map
| link and without structured data until the owner confirms it.
|
| latitude / longitude / map_url: optional, only with a sourced value.
|
| name: short club name WITHOUT the brand. The club page H1 renders
| "Fit Sport" + name and the ExerciseGym JSON-LD name is "Fit Sport " + name.
|
| story: HTML limited to h2, h3, p, ul/li, strong, em and links (the page owns
| the h1). hours: ISO day of week => [opens, closes] or null for closed.
| Photos (hero and gallery) are in gallery.php.
*/

return [

    [
        'slug' => 'big-fashion-pancevo',
        'id' => 1,
        'accent' => 'orange',
        'verified' => true,
        'indexable' => true,
        'note' => 'Izvor: fitsport.co.rs (kontakt, cenovnik, treninzi), preuzeto 21.11.2026. Vlasnik treba da potvrdi pre lansiranja.',
        'address_line' => 'Miloša Obrenovića 12, lokal 23 (TC Big Fashion)',
        'city' => 'Pančevo',
        'postal_code' => '26000',
        'phone' => '+381 13 332 303',
        'email' => 'kontakt@fitsport.co.rs',
        // Google Maps search behind the address links: the gym's own listing at this address.
        'map_query' => 'Fit Sport, Miloša Obrenovića 12, 26000 Pančevo',
        'name' => [
            'sr' => 'Big Fashion',
            'en' => 'Big Fashion',
        ],
        'tagline' => [
            'sr' => 'Teretana u TC Big Fashion, sa besplatnim parkingom i prodavnicom suplemenata.',
            'en' => 'A gym inside the Big Fashion shopping centre, with free parking and a supplement shop.',
        ],
        'intro' => [
            'sr' => 'Teretana od 1.000 m² sa Technogym spravama za snagu i kardio, slobodnim tegovima i prostorom za funkcionalni trening. Radno vreme je od 06:00 do 23:00, i radnim danima i vikendom, a parking ispred teretane je besplatan.',
            'en' => 'A 1,000 m² gym with Technogym strength and cardio machines, free weights and space for functional training. We are open from 06:00 to 23:00 on weekdays and at weekends, and parking in front of the gym is free.',
        ],
        'story' => [
            'sr' => '<h2>Teretana u tržnom centru</h2>'
                .'<p>Nalazimo se u tržnom centru Big Fashion, Miloša Obrenovića 12, lokal 23. Parking ispred centra je besplatan, pa trening lako uklopiš pre posla, posle posla ili uz odlazak u kupovinu.</p>'
                .'<h2>Kako je sala podeljena</h2>'
                .'<p>Na 1.000 m² kardio, trening sa tegovima i funkcionalne vežbe imaju svoje zone, pa svako može da trenira svojim tempom bez ometanja.</p>'
                .'<ul>'
                .'<li>Zona snage: sprave za snagu, benč klupe, Smit mašina, kablovske sprave i slobodni tegovi.</li>'
                .'<li>Kardio zona: trake za trčanje, eliptični trenažeri, bicikli i stepperi.</li>'
                .'<li>Funkcionalna zona: kettlebell-i, medicinke, TRX trake i slobodan prostor za vežbe sa sopstvenom težinom.</li>'
                .'</ul>'
                .'<h2>Grupni treninzi</h2>'
                .'<p>U Big Fashionu se održavaju grupni treninzi: Tae Bo, HIIT, Hatha Yoga i Workout Yoga, u istim terminima svake nedelje. Termine proveri u rasporedu ili nas pozovi.</p>'
                .'<h2>Prvi dolazak</h2>'
                .'<p>Javi se pre prvog dolaska i dogovorićemo probni trening. Biraš Fit Sport One Pass na mesec, 6 ili 12 meseci, ili dnevni trening. Članarina važi u sve tri naše teretane, a na 6 i 12 meseci mesečna cena je niža.</p>',
            'en' => '<h2>A gym inside a shopping centre</h2>'
                .'<p>You will find us in the Big Fashion shopping centre at Miloša Obrenovića 12, unit 23. Parking in front of the centre is free, so a session fits easily before work, after work or around your shopping.</p>'
                .'<h2>How the gym is laid out</h2>'
                .'<p>Across 1,000 m², cardio, weight training and functional work each have their own zone, so everyone can train undisturbed at their own pace.</p>'
                .'<ul>'
                .'<li>Strength area: strength machines, benches, a Smith machine, cable stations and free weights.</li>'
                .'<li>Cardio area: treadmills, cross-trainers, bikes and steppers.</li>'
                .'<li>Functional area: kettlebells, medicine balls, TRX straps and open floor space for bodyweight work.</li>'
                .'</ul>'
                .'<h2>Group classes</h2>'
                .'<p>Big Fashion runs group classes: Tae Bo, HIIT, Hatha Yoga and Workout Yoga, at the same times every week. Check the timetable for class times, or give us a call.</p>'
                .'<h2>Your first visit</h2>'
                .'<p>Get in touch before your first visit and we will arrange a trial session. Choose Fit Sport One Pass for one, 6 or 12 months, or a day pass. The membership is valid at all three of our gyms, and with 6 or 12 months the monthly price is lower.</p>',
        ],
        'highlights' => [
            'sr' => [
                ['title' => 'Technogym oprema', 'text' => 'Sprave za snagu i kardio na 1.000 m², uz slobodne tegove i funkcionalnu zonu.'],
                ['title' => 'Svaki dan 06:00-23:00', 'text' => 'Radno vreme je isto svakog radnog dana i vikendom, pa trening lako uklapaš u svoj raspored.'],
                ['title' => 'Besplatan parking', 'text' => 'Parking je odmah ispred tržnog centra Big Fashion i ne plaća se.'],
                ['title' => 'Fit Sport One Pass', 'text' => 'Trening od 3.000 dinara mesečno, a članarina važi u sve tri teretane.'],
            ],
            'en' => [
                ['title' => 'Technogym equipment', 'text' => 'Strength and cardio machines across 1,000 m², plus free weights and a functional area.'],
                ['title' => 'Every day 06:00-23:00', 'text' => 'The hours are the same on every weekday and at weekends, so training fits easily into your schedule.'],
                ['title' => 'Free parking', 'text' => 'Parking is right in front of the Big Fashion shopping centre and is free of charge.'],
                ['title' => 'Fit Sport One Pass', 'text' => 'Training from 3,000 dinars a month, and the membership is valid at all three gyms.'],
            ],
        ],
        'amenities' => [
            'sr' => ['Technogym oprema', 'Zona snage', 'Slobodni tegovi', 'Kardio zona', 'Funkcionalna zona', 'Grupni treninzi', 'Probni trening po dogovoru', 'Besplatan parking'],
            'en' => ['Technogym equipment', 'Strength area', 'Free weights', 'Cardio area', 'Functional area', 'Group classes', 'Trial session by arrangement', 'Free parking'],
        ],
        'seo_title' => [
            'sr' => 'Fit Sport Big Fashion | Teretana u TC Big Fashion, Pančevo',
            'en' => 'Fit Sport Big Fashion | Gym at Big Fashion, Pančevo',
        ],
        'seo_description' => [
            'sr' => 'Teretana od 1.000 m² u TC Big Fashion, Miloša Obrenovića 12 u Pančevu. Technogym sprave, grupni treninzi i besplatan parking. Radimo svaki dan 06:00-23:00.',
            'en' => 'A 1,000 m² gym in the Big Fashion centre, Miloša Obrenovića 12, Pančevo. Technogym machines, group classes and free parking. Open daily 06:00-23:00.',
        ],
        'hours' => [
            1 => ['06:00', '23:00'], 2 => ['06:00', '23:00'], 3 => ['06:00', '23:00'], 4 => ['06:00', '23:00'],
            5 => ['06:00', '23:00'], 6 => ['06:00', '23:00'], 7 => ['06:00', '23:00'],
        ],
        'hours_note' => null,
    ],

    [
        'slug' => 'centar-pancevo',
        'id' => 3,
        'accent' => 'ink',
        // Real location (owner, 2026-11-22): Fit Sport took over Fitness Centar OCTAGON Pančevo.
        // Every fact below comes from octagonpancevo.rs (fetched 22.11.2026); the hours come from the owner.
        'verified' => true,
        'indexable' => true,
        'note' => 'Izvor: octagonpancevo.rs (adresa, telefon, mejl, link ka mapi, opis prostora, programi, termini, cenovnik, treneri i pravilnik), preuzeto 22.11.2026. Vlasnik je 22.11.2026 potvrdio da je Fit Sport preuzeo Octagon i tražio da se ovi podaci objave za Centar. Radno vreme 06:00-23:00 potvrdio je vlasnik; stari sajt navodi 06:00-23:30, proveriti i uskladiti.',
        'address_line' => 'Zmaj Jove Jovanovića 2',
        'city' => 'Pančevo',
        'postal_code' => '26000',
        'phone' => '+381 64 58 08 173',
        'email' => 'kontakt@fitsport.co.rs',
        // Place link from the header of octagonpancevo.rs; the coordinates are the ones inside that link.
        'map_url' => 'https://www.google.com/maps/place/%D0%97%D0%BC%D0%B0%D1%98+%D0%88%D0%BE%D0%B2%D0%B5+%D0%88%D0%BE%D0%B2%D0%B0%D0%BD%D0%BE%D0%B2%D0%B8%D1%9B%D0%B0+2,+%D0%9F%D0%B0%D0%BD%D1%87%D0%B5%D0%B2%D0%BE/@44.8715701,20.6401187,17z/data=!3m1!4b1!4m5!3m4!1s0x475a7eeb70cb25d1:0x7af7379e19db286b!8m2!3d44.8715701!4d20.6423074?hl=sr',
        'latitude' => '44.8715701',
        'longitude' => '20.6423074',
        'name' => [
            'sr' => 'Centar',
            'en' => 'Centar',
        ],
        'tagline' => [
            'sr' => 'Teretana u centru Pančeva sa salom za borilačke sportove na 2.000 m².',
            'en' => 'A gym in central Pančevo with a combat sports hall, across 2,000 m².',
        ],
        'intro' => [
            'sr' => 'Fit Sport Centar nalazi se u Ulici Zmaj Jove Jovanovića 2, na mestu nekadašnjeg Octagona. Na 2.000 m² na raspolaganju su ti slobodni tegovi, veliki izbor sprava za trening snage i kardio zona. Možeš da se priključiš grupnim, kružnim i funkcionalnim treninzima, a za borilačke sportove postoji posebna sala sa ringom.',
            'en' => 'Fit Sport Centar is at Zmaj Jove Jovanovića 2, where Octagon used to be. Across 2,000 m² you have free weights, a wide choice of strength machines and a cardio area. You can join group, circuit and functional training sessions, and there is a separate hall with a ring for combat sports.',
        ],
        'story' => [
            'sr' => '<h2>Nekadašnji Octagon, sada Fit Sport</h2>'
                .'<p>Fit Sport je preuzeo Fitness Centar Octagon u Ulici Zmaj Jove Jovanovića 2. Teretanu sada zovemo Fit Sport Centar, a ko je ovde već trenirao, naći će poznat prostor.</p>'
                .'<h2>Šta sve ima na 2.000 m²</h2>'
                .'<ul>'
                .'<li>Teretana sa velikim brojem sprava: leg pres, veslanje na kablu, kombinovane sprave tipa Smit, višenamenske klupe, benč, potisak za ramena i pec deck.</li>'
                .'<li>Slobodni tegovi: šipke, bučice i kettlebell-i, uz stazu za guranje sanki.</li>'
                .'<li>Kardio zona sa trakama za trčanje i biciklima.</li>'
                .'<li>Synergy 360, višenamenski kavez za kružni trening.</li>'
                .'<li>Sala za borilačke sportove sa ringom, džakovima i lutkom za sparing.</li>'
                .'</ul>'
                .'<p>Prostor ima profesionalnu ventilaciju sa grejanjem i hlađenjem, svlačionice i protein bar.</p>'
                .'<h2>Fit Sport One Pass: jedna članarina za sve tri teretane</h2>'
                .'<p>Fit Sport One Pass je članarina koja važi u sve tri naše teretane. Uzimaš je na mesec, 6 ili 12 meseci. Na 6 i 12 meseci mesečna članarina se automatski naplaćuje preko aplikacije GoFitness, a na 12 meseci plaćaš 40% manje svakog meseca nego kad uzimaš mesec po mesec.</p>'
                .'<p>Biraš program koji ti najviše odgovara (teretanu, Tae Bo ili HIIT), a članarina važi i ovde i u teretanama Big Fashion i Misa. Tae Bo, HIIT i joga održavaju se u teretani Big Fashion.</p>'
                .'<h2>Probni trening</h2>'
                .'<p>Želiš prvo da vidiš prostor? Pozovi nas ili pošalji poruku i zakazaćemo probni trening u terminu koji ti odgovara. Posle toga biraš Fit Sport One Pass na mesec, 6 ili 12 meseci, ili dnevni trening.</p>',
            'en' => '<h2>Formerly Octagon, now Fit Sport</h2>'
                .'<p>Fit Sport has taken over the Octagon fitness centre at Zmaj Jove Jovanovića 2. We now call the gym Fit Sport Centar, and anyone who trained here before will find a familiar space.</p>'
                .'<h2>What you will find across 2,000 m²</h2>'
                .'<ul>'
                .'<li>A gym floor with a large number of machines: leg press, cable row, Smith-type combination machines, multi-purpose benches, bench press, shoulder press and pec deck.</li>'
                .'<li>Free weights: barbells, dumbbells and kettlebells, plus a track for sled pushes.</li>'
                .'<li>A cardio area with treadmills and bikes.</li>'
                .'<li>Synergy 360, a multi-purpose rig for circuit training.</li>'
                .'<li>A combat sports hall with a ring, heavy bags and a sparring dummy.</li>'
                .'</ul>'
                .'<p>The space has a professional ventilation system with heating and cooling, changing rooms and a protein bar.</p>'
                .'<h2>Fit Sport One Pass: one membership for all three gyms</h2>'
                .'<p>Fit Sport One Pass is the membership that is valid at all three of our gyms. You take it out for one, 6 or 12 months. For 6 and 12 months, the monthly membership fee is charged automatically through the GoFitness app, and over 12 months you pay 40% less each month than you would paying month by month.</p>'
                .'<p>You choose the programme that suits you best (the gym, Tae Bo or HIIT), and the membership is valid here and at the Big Fashion and Misa gyms. Tae Bo, HIIT and yoga are held at the Big Fashion gym.</p>'
                .'<h2>Trial session</h2>'
                .'<p>Want to see the place first? Call us or send a message and we will book a trial session at a time that suits you. After that, you choose Fit Sport One Pass for one, 6 or 12 months, or a day pass.</p>',
        ],
        'highlights' => [
            'sr' => [
                ['title' => '2.000 m²', 'text' => 'Teretana, kardio zona, prostor za funkcionalni trening i sala za borilačke sportove.'],
                ['title' => 'Sala sa ringom', 'text' => 'Ring, džakovi i lutka za sparing.'],
                ['title' => 'Synergy 360 kavez', 'text' => 'Višenamenski kavez za kružni trening.'],
                ['title' => 'Fit Sport One Pass', 'text' => 'Jedna članarina za sve tri teretane, na mesec, 6 ili 12 meseci.'],
            ],
            'en' => [
                ['title' => '2,000 m²', 'text' => 'A gym floor, a cardio area, space for functional training and a combat sports hall.'],
                ['title' => 'A hall with a ring', 'text' => 'A ring, heavy bags and a sparring dummy.'],
                ['title' => 'Synergy 360 rig', 'text' => 'A multi-purpose rig for circuit training.'],
                ['title' => 'Fit Sport One Pass', 'text' => 'One membership for all three gyms, for a month, 6 or 12 months.'],
            ],
        ],
        'amenities' => [
            'sr' => ['Teretana sa velikim brojem sprava', 'Slobodni tegovi', 'Kardio zona', 'Grupni i kružni treninzi', 'Funkcionalni trening', 'Synergy 360 kavez', 'Sala za borilačke sportove sa ringom', 'Protein bar', 'Ventilacija sa grejanjem i hlađenjem', 'Svlačionice', 'Fit Sport One Pass'],
            'en' => ['Gym floor with many machines', 'Free weights', 'Cardio area', 'Group and circuit classes', 'Functional training', 'Synergy 360 rig', 'Combat sports hall with a ring', 'Protein bar', 'Ventilation with heating and cooling', 'Changing rooms', 'Fit Sport One Pass'],
        ],
        'seo_title' => [
            'sr' => 'Fit Sport Centar (bivši Octagon) | Teretana u centru Pančeva',
            'en' => 'Fit Sport Centar (formerly Octagon) | Gym in central Pančevo',
        ],
        'seo_description' => [
            'sr' => 'Nekadašnji Octagon u Ulici Zmaj Jove Jovanovića 2 sada je Fit Sport Centar: 2.000 m² teretane, kardio zona i sala za borilačke sportove sa ringom.',
            'en' => 'The former Octagon at Zmaj Jove Jovanovića 2 is now Fit Sport Centar: a 2,000 m² gym with a cardio area and a combat sports hall with a ring.',
        ],
        // Owner, 2026-11-22: every club is open daily 06:00-23:00 (octagonpancevo.rs says 06:00-23:30).
        'hours' => [
            1 => ['06:00', '23:00'], 2 => ['06:00', '23:00'], 3 => ['06:00', '23:00'], 4 => ['06:00', '23:00'],
            5 => ['06:00', '23:00'], 6 => ['06:00', '23:00'], 7 => ['06:00', '23:00'],
        ],
        'hours_note' => null,
    ],

    [
        'slug' => 'nova-misa-pancevo',
        'id' => 2,
        'accent' => 'teal',
        // Real location (owner, 2026-11-22). Address and size from the owner, 01.12.2026.
        // Opening soon (owner, 11.12.2026): equipment brands, 100+ machines, the cardio,
        // relax and recovery areas, free parking. The copy is written as if the gym is open;
        // only opening_soon (badge + "Uskoro" phone row) says otherwise. No phone yet, so it
        // stays unverified and out of the index.
        'verified' => false,
        'indexable' => false,
        'opening_soon' => true,
        // No group classes here (owner, 11.12.2026), so the page has no timetable section.
        'schedule' => false,
        'note' => 'Prava lokacija, uskoro se otvara. Radno vreme potvrdio vlasnik (svaki dan 06:00-23:00), adresu i površinu 01.12.2026, opremu, zone i parking 11.12.2026. Tekst je napisan kao da je teretana otvorena; "uskoro" pišu samo bedž i red za telefon (opening_soon). Kad se otvori, opening_soon na false; kad vlasnik pošalje telefon i mejl, upisati ih i postaviti verified na true.',
        'address_line' => 'Novoseljanski put 37A',
        'city' => 'Pančevo',
        'postal_code' => '26000',
        'phone' => null,
        'email' => null,
        'name' => [
            'sr' => 'Misa',
            'en' => 'Misa',
        ],
        'tagline' => [
            'sr' => 'Teretana od 1.200 m², sa kardio, relaks i recovery zonom.',
            'en' => 'A 1,200 m² gym with cardio, relaxation and recovery areas.',
        ],
        'intro' => [
            'sr' => 'Fit Sport teretana na Misi nalazi se na adresi Novoseljanski put 37A. Na 1.200 m² čeka te više od 100 sprava brendova Nautilus, Core Health & Fitness, Star Trac i Exigo, kardio zona, relaks zona i recovery zona za oporavak posle treninga.',
            'en' => 'The Fit Sport gym in Misa is at Novoseljanski put 37A. Across 1,200 m² you will find more than 100 machines from Nautilus, Core Health & Fitness, Star Trac and Exigo, a cardio area, a relaxation area and a recovery area for after your workout.',
        ],
        // Owner's text, 11.12.2026 (em dash, "klubovima" and "vam" changed to the house rules).
        'story' => [
            'sr' => '<h2>Teretana na Misi</h2>'
                .'<p>Naša treća teretana u Pančevu nalazi se u naselju Misa, na adresi Novoseljanski put 37A. Prostor od 1.200 m² organizovan je tako da jasno razdvaja trening snage, kardio i zonu za oporavak, pa svako može da trenira bez gužve i u svom ritmu.</p>'
                .'<h2>Više od 100 sprava svetskih brendova</h2>'
                .'<p>Sala je opremljena sa više od 100 sprava renomiranih proizvođača: <strong>Nautilus, Core Health & Fitness, Star Trac i Exigo</strong>. Izbor opreme pokriva sve nivoe treninga: od rekreativaca na početku do iskusnih vežbača koji rade sa velikim opterećenjima.</p>'
                .'<h2>Kardio, relaks i recovery zona</h2>'
                .'<p>Pored glavnog dela za trening, članovima su dostupne kardio zona, relaks zona i poseban deo za oporavak posle treninga. U recovery zoni nalaze se:</p>'
                .'<ul><li>masažne fotelje</li><li>kriokomora</li><li>Normatec čizme za kompresiju nogu</li></ul>'
                .'<h2>Parking i uslovi korišćenja</h2>'
                .'<p>Ispred samog objekta obezbeđen je besplatan parking. Cenovnik je isti kao u ostalim Fit Sport teretanama, a uz Fit Sport One Pass jedna članarina ti omogućava trening u sve tri naše teretane u Pančevu.</p>'
                .'<p><strong>Napomena:</strong> Na lokaciji Misa ne održavaju se grupni treninzi i ne važi FitPass kartica.</p>',
            'en' => '<h2>The gym in Misa</h2>'
                .'<p>Our third gym in Pančevo is in the Misa neighbourhood, at Novoseljanski put 37A. The 1,200 m² space is laid out to keep strength training, cardio and recovery clearly apart, so everyone can train without crowding and at their own pace.</p>'
                .'<h2>More than 100 machines from global brands</h2>'
                .'<p>The gym is equipped with more than 100 machines from renowned manufacturers: <strong>Nautilus, Core Health & Fitness, Star Trac and Exigo</strong>. The equipment covers every level of training: from recreational beginners to experienced lifters working with heavy loads.</p>'
                .'<h2>Cardio, relaxation and recovery areas</h2>'
                .'<p>Besides the main training floor, members have a cardio area, a relaxation area and a dedicated space for recovering after training. In the recovery area you will find:</p>'
                .'<ul><li>massage chairs</li><li>a cryotherapy chamber</li><li>Normatec compression boots</li></ul>'
                .'<h2>Parking and terms of use</h2>'
                .'<p>There is free parking right in front of the building. Prices are the same as at the other Fit Sport gyms, and with Fit Sport One Pass one membership lets you train at all three of our gyms in Pančevo.</p>'
                .'<p><strong>Note:</strong> There are no group classes at the Misa location, and FitPass cards are not accepted.</p>',
        ],
        'highlights' => [
            'sr' => [
                ['title' => 'Više od 100 sprava', 'text' => 'Nautilus, Core Health & Fitness, Star Trac i Exigo na 1.200 m².'],
                ['title' => 'Recovery zona', 'text' => 'Masažne fotelje, kriokomora i Normatec čizme za oporavak posle treninga.'],
                ['title' => 'Besplatan parking', 'text' => 'Parking je odmah ispred teretane i ne plaća se.'],
                ['title' => 'Fit Sport One Pass', 'text' => 'Iste cene kao u ostalim teretanama, a članarina važi u sve tri.'],
            ],
            'en' => [
                ['title' => 'More than 100 machines', 'text' => 'Nautilus, Core Health & Fitness, Star Trac and Exigo across 1,200 m².'],
                ['title' => 'Recovery area', 'text' => 'Massage chairs, a cryotherapy chamber and Normatec boots for recovering after your workout.'],
                ['title' => 'Free parking', 'text' => 'Parking is right in front of the gym and is free of charge.'],
                ['title' => 'Fit Sport One Pass', 'text' => 'The same prices as at our other gyms, and the membership is valid at all three.'],
            ],
        ],
        'amenities' => [
            'sr' => ['Više od 100 sprava', 'Kardio zona', 'Relaks zona', 'Recovery zona', 'Masažne fotelje', 'Kriokomora', 'Normatec čizme', 'Besplatan parking'],
            'en' => ['More than 100 machines', 'Cardio area', 'Relaxation area', 'Recovery area', 'Massage chairs', 'Cryotherapy chamber', 'Normatec boots', 'Free parking'],
        ],
        'seo_title' => [
            'sr' => 'Fit Sport Misa, teretana u Pančevu',
            'en' => 'Fit Sport Misa, gym in Pančevo',
        ],
        'seo_description' => [
            'sr' => 'Fit Sport Misa, Novoseljanski put 37A u Pančevu: teretana od 1.200 m² sa preko 100 sprava, kardio, relaks i recovery zonom. Besplatan parking.',
            'en' => 'Fit Sport Misa, Novoseljanski put 37A in Pančevo: a 1,200 m² gym with 100+ machines and cardio, relaxation and recovery areas. Free parking.',
        ],
        // Owner, 2026-11-22: every club is open daily 06:00-23:00.
        'hours' => [
            1 => ['06:00', '23:00'], 2 => ['06:00', '23:00'], 3 => ['06:00', '23:00'], 4 => ['06:00', '23:00'],
            5 => ['06:00', '23:00'], 6 => ['06:00', '23:00'], 7 => ['06:00', '23:00'],
        ],
        'hours_note' => null,
    ],

];
