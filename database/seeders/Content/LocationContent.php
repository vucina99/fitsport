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
            'sr' => 'Teretana u TC Big Fashion, otvorena svaki dan od 06:00 do 23:00.',
            'en' => 'A gym inside the Big Fashion centre, open every day from 06:00 to 23:00.',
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
        'status' => 'draft',
        'is_demo' => true,
        'is_verified' => false,
        'is_indexable' => false,
        'verification_note' => 'DEMO lokacija. Adresa, telefon, radno vreme, cene, raspored i fotografije su primeri i čekaju potvrdu vlasnika.',
        'address_line' => 'DEMO adresa, čeka potvrdu (Nova Misa, Pančevo)',
        'city' => 'Pančevo',
        'postal_code' => null,
        'phone' => null,
        'email' => null,
        'name' => [
            'sr' => 'Nova Misa',
            'en' => 'Nova Misa',
        ],
        'tagline' => [
            'sr' => 'Koncept manjeg studija u kraju: male grupe i jutarnji termini.',
            'en' => 'A concept for a smaller neighbourhood studio: small groups and morning sessions.',
        ],
        'intro' => [
            'sr' => 'Nova Misa je koncept manjeg studija u kraju, sa malim grupama, mirnim tempom i najviše termina pre podne. Zamišljen je za roditelje koji treniraju dok su deca u školi ili vrtiću, za starije vežbače i za sve koji žele da se kreću lakše, bez gužve oko sprava.',
            'en' => 'Nova Misa is a concept for a smaller neighbourhood studio, with small groups, a steady pace and most sessions in the morning. It is aimed at parents who train while the children are at school or nursery, at older members, and at anyone who wants to move more easily without queuing for machines.',
        ],
        'story' => [
            'sr' => '<p>Napomena: ovo je demo sadržaj. Adresa, radno vreme, cene i fotografije su primeri i čekaju potvrdu.</p>'
                .'<h2>Manje ljudi, više pažnje</h2>'
                .'<p>Ideja je da grupa bude dovoljno mala da trener stigne do svakog: da ispravi položaj leđa, skrati opseg pokreta kad treba i doda opterećenje kad je vreme. Tempo je miran, a pauze između vežbi nisu gubljenje vremena nego deo treninga.</p>'
                .'<h2>Šta se radi na treningu</h2>'
                .'<p>Program bi spajao dve stvari koje se u svakodnevnom životu najviše osete:</p>'
                .'<ul>'
                .'<li>Mobilnost: kukovi, ramena i kičma koji se pomeraju bez ukočenosti.</li>'
                .'<li>Funkcionalna snaga: čučanj, iskorak, guranje, vučenje i nošenje, sa tegovima prilagođenim svakome.</li>'
                .'<li>Ravnoteža i stabilnost: vežbe koje pomažu da se sigurnije krećeš i na stepenicama i na neravnom terenu.</li>'
                .'</ul>'
                .'<h2>Za koga je ovaj koncept</h2>'
                .'<h3>Roditelji</h3>'
                .'<p>Jutarnji termini su zamišljeni tako da se uklope između polaska dece u školu i ostatka dana.</p>'
                .'<h3>Stariji vežbači</h3>'
                .'<p>Mala grupa, jasna uputstva i vežbe koje se lako prilagode znače da niko ne mora da prati tempo koji mu ne odgovara.</p>'
                .'<h3>Povratak posle pauze</h3>'
                .'<p>Za one koji nisu trenirali duže vreme i žele da krenu postepeno, uz nekoga ko prati tehniku.</p>',
            'en' => '<p>Note: this is demo content. The address, opening hours, prices and photos are examples awaiting confirmation.</p>'
                .'<h2>Fewer people, more attention</h2>'
                .'<p>The idea is a group small enough for the coach to reach everyone: to correct a rounded back, shorten a range of movement when needed and add load when the time is right. The pace is steady, and the rests between exercises are part of the session rather than wasted time.</p>'
                .'<h2>What a session involves</h2>'
                .'<p>The programme would combine the things you notice most in everyday life:</p>'
                .'<ul>'
                .'<li>Mobility: hips, shoulders and spine that move without stiffness.</li>'
                .'<li>Functional strength: squatting, lunging, pushing, pulling and carrying, with weights matched to each person.</li>'
                .'<li>Balance and stability: exercises that help you move with more confidence, on stairs and on uneven ground.</li>'
                .'</ul>'
                .'<h2>Who this concept is for</h2>'
                .'<h3>Parents</h3>'
                .'<p>Morning sessions are planned to fit between the school run and the rest of the day.</p>'
                .'<h3>Older members</h3>'
                .'<p>A small group, clear coaching and easily adapted exercises mean nobody has to keep up with a pace that does not suit them.</p>'
                .'<h3>Coming back after a break</h3>'
                .'<p>For people who have not trained for a while and want to build up gradually, with someone keeping an eye on their technique.</p>',
        ],
        'highlights' => [
            'sr' => [
                ['title' => 'Male grupe', 'text' => 'Trener stigne da ispravi tehniku svakom vežbaču.'],
                ['title' => 'Jutarnji termini', 'text' => 'Najviše treninga je pre podne, posle polaska dece u školu.'],
                ['title' => 'Mobilnost i stabilnost', 'text' => 'Vežbe za pokretljivost, ravnotežu i snagu za svaki dan.'],
                ['title' => 'Bez žurbe', 'text' => 'Miran tempo i vežbe prilagođene svakom nivou.'],
            ],
            'en' => [
                ['title' => 'Small groups', 'text' => 'The coach has time to check everyone\'s technique.'],
                ['title' => 'Morning sessions', 'text' => 'Most classes run before noon, after the school run.'],
                ['title' => 'Mobility and stability', 'text' => 'Work on movement, balance and everyday strength.'],
                ['title' => 'No rush', 'text' => 'A steady pace and exercises adapted to every level.'],
            ],
        ],
        'amenities' => [
            'sr' => ['Male grupe', 'Jutarnji termini', 'Mobilnost', 'Funkcionalni trening', 'Trening za starije', 'Personalni treninzi'],
            'en' => ['Small groups', 'Morning sessions', 'Mobility', 'Functional training', 'Training for older adults', 'Personal training'],
        ],
        'seo_title' => [
            'sr' => 'Fit Sport Nova Misa, studio za male grupe (demo)',
            'en' => 'Fit Sport Nova Misa, small-group studio (demo)',
        ],
        'seo_description' => [
            'sr' => 'Demo koncept lokacije Nova Misa: male grupe, mobilnost i funkcionalni trening u jutarnjim terminima, za roditelje i starije. Podaci čekaju potvrdu.',
            'en' => 'Demo concept for Nova Misa: small groups, mobility and functional training in morning sessions, for parents and older adults. Details unconfirmed.',
        ],
        'hours' => [
            1 => ['07:00', '21:00'], 2 => ['07:00', '21:00'], 3 => ['07:00', '21:00'], 4 => ['07:00', '21:00'],
            5 => ['07:00', '21:00'], 6 => ['08:00', '14:00'], 7 => null,
        ],
        'hours_note' => ['sr' => 'DEMO radno vreme', 'en' => 'DEMO opening hours'],
    ],

    [
        'slug' => 'zagrebacka-pancevo',
        'sort_order' => 3,
        'accent' => 'ink',
        'status' => 'draft',
        'is_demo' => true,
        'is_verified' => false,
        'is_indexable' => false,
        'verification_note' => 'DEMO lokacija. Privremeni naziv na osnovu korisnikovog opisa ("Zagredi Otstagon"); vlasnik treba da potvrdi tačan naziv i lokaciju. Adresa, radno vreme, cene, raspored i fotografije su primeri.',
        'address_line' => 'DEMO adresa, čeka potvrdu (Zagrebačka, Pančevo)',
        'city' => 'Pančevo',
        'postal_code' => null,
        'phone' => null,
        'email' => null,
        'name' => [
            'sr' => 'Zagrebačka',
            'en' => 'Zagrebačka',
        ],
        'tagline' => [
            'sr' => 'Koncept sale za snagu i kondiciju, otvorene do kasno uveče.',
            'en' => 'A concept for a strength and conditioning gym that stays open late.',
        ],
        'intro' => [
            'sr' => 'Zagrebačka je radni naziv za koncept sale posvećene snazi i kondiciji: otvoren prostor za sopstveni program, kratki kondicioni treninzi u manjim grupama i rad do kasno uveče. Zamišljena je za studente, sportiste i sve koji na trening stižu tek posle posla ili treninga u klubu.',
            'en' => 'Zagrebačka is the working name for a concept gym built around strength and conditioning: an open floor for your own programme, short conditioning classes in smaller groups and late opening hours. It is aimed at students, athletes and anyone who only gets to train after work or club practice.',
        ],
        'story' => [
            'sr' => '<p>Napomena: ovo je demo sadržaj. Naziv lokacije je privremen, a adresa, radno vreme, cene i fotografije su primeri i čekaju potvrdu.</p>'
                .'<h2>Prostor za osnovne pokrete</h2>'
                .'<p>Koncept polazi od otvorenog dela sale sa dovoljno mesta za čučanj, mrtvo dizanje, potisak i rad sa sankama. Ko ima svoj program, radi ga bez čekanja na slobodnu spravu, a napredak se prati kroz kilograme i ponavljanja, ne kroz osećaj.</p>'
                .'<h2>Kondicija u kratkim blokovima</h2>'
                .'<p>Kondicioni treninzi bi trajali oko 45 minuta: zagrevanje, glavni blok intervala ili kružnog rada i kratko istezanje. Dovoljno da se ozbiljno umoriš i stigneš kući na vreme.</p>'
                .'<h2>Za koga je ovaj koncept</h2>'
                .'<ul>'
                .'<li>Studenti koji treniraju posle predavanja i ispita.</li>'
                .'<li>Sportisti iz klubova kojima treba dodatni rad na snazi i kondiciji van sezone ili uz redovne treninge.</li>'
                .'<li>Rekreativci koji žele da podignu ozbiljnije opterećenje i prate napredak iz nedelje u nedelju.</li>'
                .'</ul>'
                .'<h3>Zašto kasni termini</h3>'
                .'<p>Mnogi sportisti i studenti stižu tek uveče, kad su druge sale pred zatvaranje. Zato bi sala radila duže, a najviše grupnih termina bilo bi posle 19 časova.</p>',
            'en' => '<p>Note: this is demo content. The location name is provisional, and the address, opening hours, prices and photos are examples awaiting confirmation.</p>'
                .'<h2>Room for the main lifts</h2>'
                .'<p>The concept starts with an open floor that has enough space for squats, deadlifts, presses and sled work. If you follow your own programme, you can get on with it without waiting for a free machine, and progress is tracked in kilos and reps rather than by feel.</p>'
                .'<h2>Conditioning in short blocks</h2>'
                .'<p>Conditioning classes would last around 45 minutes: a warm-up, a main block of intervals or circuits and a short cool-down. Enough to work properly hard and still get home at a reasonable hour.</p>'
                .'<h2>Who this concept is for</h2>'
                .'<ul>'
                .'<li>Students training after lectures and exams.</li>'
                .'<li>Club athletes who need extra strength and conditioning work in the off-season or alongside regular practice.</li>'
                .'<li>Recreational lifters who want to train heavier and track their progress week by week.</li>'
                .'</ul>'
                .'<h3>Why late opening</h3>'
                .'<p>Many athletes and students only arrive in the evening, when other gyms are about to close. That is why the gym would stay open longer, with most group sessions after 7pm.</p>',
        ],
        'highlights' => [
            'sr' => [
                ['title' => 'Snaga i kondicija', 'text' => 'Osnovni pokreti i kratki kondicioni treninzi.'],
                ['title' => 'Kasni termini', 'text' => 'Najviše grupnih treninga posle 19 časova.'],
                ['title' => 'Otvoren prostor', 'text' => 'Mesta za čučanj, mrtvo dizanje i rad sa sankama.'],
                ['title' => 'Za sportiste i studente', 'text' => 'Dodatni rad uz klupske treninge i predavanja.'],
            ],
            'en' => [
                ['title' => 'Strength and conditioning', 'text' => 'The main lifts and short conditioning classes.'],
                ['title' => 'Late opening', 'text' => 'Most group sessions start after 7pm.'],
                ['title' => 'Open floor', 'text' => 'Room for squats, deadlifts and sled work.'],
                ['title' => 'For athletes and students', 'text' => 'Extra work alongside club practice and lectures.'],
            ],
        ],
        'amenities' => [
            'sr' => ['Trening snage', 'Kondicioni trening', 'Otvoren prostor', 'Kasni termini', 'Praćenje napretka', 'Personalni treninzi'],
            'en' => ['Strength training', 'Conditioning', 'Open floor', 'Late opening', 'Progress tracking', 'Personal training'],
        ],
        'seo_title' => [
            'sr' => 'Fit Sport Zagrebačka, snaga i kondicija (demo)',
            'en' => 'Fit Sport Zagrebačka, strength and conditioning (demo)',
        ],
        'seo_description' => [
            'sr' => 'Demo koncept lokacije Zagrebačka: trening snage, kondicija i otvoren prostor, sa terminima do kasno uveče. Naziv i podaci čekaju potvrdu.',
            'en' => 'Demo concept for Zagrebačka: strength training, conditioning and an open floor, with late opening. The name and details are awaiting confirmation.',
        ],
        'hours' => [
            1 => ['08:00', '23:30'], 2 => ['08:00', '23:30'], 3 => ['08:00', '23:30'], 4 => ['08:00', '23:30'],
            5 => ['08:00', '23:30'], 6 => ['09:00', '22:00'], 7 => ['10:00', '20:00'],
        ],
        'hours_note' => ['sr' => 'DEMO radno vreme', 'en' => 'DEMO opening hours'],
    ],

];
