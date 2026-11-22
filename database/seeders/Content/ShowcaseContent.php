<?php

/*
|--------------------------------------------------------------------------
| Design showcase (ALL INVENTED, LOCAL ONLY)
|--------------------------------------------------------------------------
| Filler so the owner can see every page fully designed. Nothing here is a
| real fact: addresses, phone numbers, hours, stories and news are made up.
| Every row is saved with is_demo = true, so it carries DEMO badges, is
| noindex and disappears when demo content is switched off. Loaded only by
| DemoShowcaseSeeder, which refuses to run in production.
|
| Photos: public/img/demo, free licences from Wikimedia Commons, credits in
| public/img/demo/credits.json. They do not show Fit Sport clubs.
*/

return [

    // key => file in public/img/demo; location = gallery filter (slug or null)
    'photos' => [
        'machines-floor' => ['location' => 'nova-misa-pancevo', 'alt' => ['sr' => 'Sala sa spravama za snagu', 'en' => 'Gym floor with strength machines']],
        'treadmills' => ['location' => 'nova-misa-pancevo', 'alt' => ['sr' => 'Red traka za trčanje', 'en' => 'A row of treadmills']],
        'dumbbell-rack' => ['location' => 'nova-misa-pancevo', 'alt' => ['sr' => 'Stalak sa bučicama', 'en' => 'Dumbbell rack']],
        'plates-bw' => ['location' => 'centar-pancevo', 'alt' => ['sr' => 'Tegovi na šipki, crno-bela fotografija', 'en' => 'Weight plates on a bar, black and white']],
        'boxing' => ['location' => 'centar-pancevo', 'alt' => ['sr' => 'Trening boksa sa rukavicama', 'en' => 'Boxing training with gloves']],
        'squat-barbell' => ['location' => 'centar-pancevo', 'alt' => ['sr' => 'Čučanj sa šipkom u teretani', 'en' => 'Barbell squat in the gym']],
        'dumbbells-hands' => ['location' => 'big-fashion-pancevo', 'alt' => ['sr' => 'Vežbačica sa dve bučice', 'en' => 'A woman holding two dumbbells']],
        'dumbbells-colour' => ['location' => 'big-fashion-pancevo', 'alt' => ['sr' => 'Šarene bučice na gomili', 'en' => 'A pile of colourful dumbbells']],
        'personal-training' => ['location' => 'big-fashion-pancevo', 'alt' => ['sr' => 'Trener ispravlja vežbu na lopti', 'en' => 'A coach correcting an exercise on a ball']],
        'group-aerobics' => ['location' => null, 'alt' => ['sr' => 'Grupni trening na otvorenom', 'en' => 'An outdoor group workout']],
        'dumbbells-floor' => ['location' => null, 'alt' => ['sr' => 'Dve bučice na betonu', 'en' => 'Two dumbbells on concrete']],
    ],

    // Big Fashion keeps its real data; the showcase only gives it a demo photo.
    'heroes' => [
        'big-fashion-pancevo' => 'dumbbells-hands',
        'nova-misa-pancevo' => 'machines-floor',
        'centar-pancevo' => 'plates-bw',
    ],

    'locations' => [
        'nova-misa-pancevo' => [
            'address_line' => 'Ulica Novih Vrtova 14',
            'phone' => '+381 13 000 0201',
            'email' => 'novamisa@fitsport.test',
            'tagline' => [
                'sr' => 'Mirnija sala u naselju, sa kardio zonom i studijom za grupne treninge.',
                'en' => 'A quieter neighbourhood gym with a cardio area and a group class studio.',
            ],
            'intro' => [
                'sr' => 'Klub za one koji žele da treniraju blizu kuće. Prostrana kardio zona, sprave za ceo trup i mali studio za grupne treninge, uz parking u dvorištu zgrade.',
                'en' => 'A club for people who want to train close to home. A spacious cardio area, machines for the whole body and a small studio for group classes, with parking in the courtyard.',
            ],
            'story' => [
                'sr' => '<h2>Teretana u komšiluku</h2>'
                    .'<p>Nova Misa je klub u koji se dolazi peške ili biciklom. Sala je u prizemlju, sa velikim prozorima i dosta dnevnog svetla, pa jutarnji trening ne deluje kao obaveza.</p>'
                    .'<h2>Šta ima u sali</h2>'
                    .'<ul><li>Kardio zona sa deset traka, biciklima i veslačkim ergometrom.</li><li>Sprave za noge, leđa i grudi, poređane redom kojim se radi kružni trening.</li><li>Studio za pilates, mobilnost i HIIT u manjim grupama do dvanaest ljudi.</li></ul>'
                    .'<h2>Za koga je</h2>'
                    .'<p>Za one koji tek počinju, za rekreativce posle posla i za sve koji vole da treniraju bez gužve. Treneri su u sali tokom celog radnog vremena i rado pokažu kako se koristi svaka sprava.</p>'
                    .'<h2>Prvi dolazak</h2>'
                    .'<p>Zakaži probni trening telefonom ili preko forme. Na prvom treningu pravimo kratku procenu kondicije i dogovaramo plan za prvih mesec dana.</p>',
                'en' => '<h2>A gym around the corner</h2>'
                    .'<p>Nova Misa is a club people walk or cycle to. The gym is on the ground floor with large windows and plenty of daylight, so a morning session never feels like a chore.</p>'
                    .'<h2>What is on the floor</h2>'
                    .'<ul><li>A cardio area with ten treadmills, bikes and a rowing machine.</li><li>Machines for legs, back and chest, set out in circuit order.</li><li>A studio for pilates, mobility and HIIT in small groups of up to twelve.</li></ul>'
                    .'<h2>Who it is for</h2>'
                    .'<p>Beginners, people who train after work and anyone who prefers a gym without crowds. Coaches are on the floor during all opening hours and happy to show how every machine works.</p>'
                    .'<h2>Your first visit</h2>'
                    .'<p>Book a trial session by phone or through the form. In the first session we run a short fitness check and agree a plan for your first month.</p>',
            ],
            'highlights' => [
                'sr' => [
                    ['title' => 'Dnevno svetlo', 'text' => 'Sala u prizemlju sa velikim prozorima.'],
                    ['title' => 'Rani termini', 'text' => 'Sala je otvorena od 06:00, i vikendom.'],
                    ['title' => 'Mali studio', 'text' => 'Grupni treninzi do dvanaest ljudi.'],
                    ['title' => 'Parking u dvorištu', 'text' => 'Mesto za auto i bicikl ispred ulaza.'],
                ],
                'en' => [
                    ['title' => 'Daylight', 'text' => 'A ground floor gym with large windows.'],
                    ['title' => 'Early sessions', 'text' => 'Open from 06:00, weekends included.'],
                    ['title' => 'Small studio', 'text' => 'Group classes of up to twelve people.'],
                    ['title' => 'Courtyard parking', 'text' => 'Space for cars and bikes by the entrance.'],
                ],
            ],
            'amenities' => [
                'sr' => ['Kardio zona', 'Kružni trening', 'Studio za grupne treninge', 'Svlačionice sa tuševima', 'Parking', 'Probni trening'],
                'en' => ['Cardio area', 'Circuit training', 'Group class studio', 'Changing rooms with showers', 'Parking', 'Trial session'],
            ],
            'hours' => [1 => ['06:00', '23:00'], 2 => ['06:00', '23:00'], 3 => ['06:00', '23:00'], 4 => ['06:00', '23:00'], 5 => ['06:00', '23:00'], 6 => ['06:00', '23:00'], 7 => ['06:00', '23:00']],
        ],

        'centar-pancevo' => [
            'address_line' => 'Prolaz kod Sata 3',
            'phone' => '+381 13 000 0302',
            'email' => 'centar@fitsport.test',
            'tagline' => [
                'sr' => 'Klub u centru grada, nekadašnji Octagon, sa ringom i zonom za snagu.',
                'en' => 'A city centre club, formerly Octagon, with a ring and a strength area.',
            ],
            'intro' => [
                'sr' => 'Centar je klub za one koji vole snagu i borilačke sportove. Platforme za dizanje, ring za boks i kikboks, i grupni treninzi do kasno uveče.',
                'en' => 'Centar is a club for people who like strength work and combat sports. Lifting platforms, a ring for boxing and kickboxing, and group classes until late in the evening.',
            ],
            'story' => [
                'sr' => '<h2>Nekadašnji Octagon</h2>'
                    .'<p>Prostor u centru grada mnogi Pančevci znaju kao Octagon. Zadržali smo ring i duh borilačke sale, a dodali platforme za dizanje i novu kardio zonu.</p>'
                    .'<h2>Prostor</h2>'
                    .'<ul><li>Četiri platforme sa šipkama, tegovima i stalcima za čučanj.</li><li>Ring i džakovi za boks, kikboks i Tae Bo.</li><li>Kardio zona sa trakama, eliptičnim trenažerima i biciklima.</li></ul>'
                    .'<h2>Treninzi</h2>'
                    .'<p>Uveče su na rasporedu boks za rekreativce, Tae Bo i HIIT. Vikendom radimo otvorene treninge snage, na kojima trener prolazi tehniku osnovnih dizanja sa svakim ko dođe.</p>'
                    .'<h2>Kako do nas</h2>'
                    .'<p>Klub je u pešačkoj zoni, dva minuta od glavnog trga. Najbliži javni parking je u susednoj ulici.</p>',
                'en' => '<h2>Formerly Octagon</h2>'
                    .'<p>Many people in Pančevo know this city centre space as Octagon. We kept the ring and the fight gym feel, and added lifting platforms and a new cardio area.</p>'
                    .'<h2>The space</h2>'
                    .'<ul><li>Four platforms with barbells, plates and squat racks.</li><li>A ring and heavy bags for boxing, kickboxing and Tae Bo.</li><li>A cardio area with treadmills, cross-trainers and bikes.</li></ul>'
                    .'<h2>Classes</h2>'
                    .'<p>Evenings bring recreational boxing, Tae Bo and HIIT. At weekends we run open strength sessions where a coach goes through the main lifts with everyone who comes.</p>'
                    .'<h2>Getting here</h2>'
                    .'<p>The club is in the pedestrian zone, two minutes from the main square. The nearest public car park is in the next street.</p>',
            ],
            'highlights' => [
                'sr' => [
                    ['title' => 'Ring za boks', 'text' => 'Ring i džakovi za borilačke treninge.'],
                    ['title' => 'Platforme za snagu', 'text' => 'Četiri mesta za čučanj, mrtvo i benč.'],
                    ['title' => 'Do 23:00', 'text' => 'Trening i kasno uveče, svakog dana.'],
                    ['title' => 'Centar grada', 'text' => 'Dva minuta od glavnog trga.'],
                ],
                'en' => [
                    ['title' => 'Boxing ring', 'text' => 'A ring and bags for combat training.'],
                    ['title' => 'Lifting platforms', 'text' => 'Four stations for squat, deadlift and bench.'],
                    ['title' => 'Until 23:00', 'text' => 'Late evening training, every day.'],
                    ['title' => 'City centre', 'text' => 'Two minutes from the main square.'],
                ],
            ],
            'amenities' => [
                'sr' => ['Ring za boks', 'Platforme za dizanje', 'Kardio zona', 'Grupni treninzi', 'Personalni treninzi', 'Svlačionice sa tuševima'],
                'en' => ['Boxing ring', 'Lifting platforms', 'Cardio area', 'Group classes', 'Personal training', 'Changing rooms with showers'],
            ],
            'hours' => [1 => ['06:00', '23:00'], 2 => ['06:00', '23:00'], 3 => ['06:00', '23:00'], 4 => ['06:00', '23:00'], 5 => ['06:00', '23:00'], 6 => ['06:00', '23:00'], 7 => ['06:00', '23:00']],
        ],
    ],

    // Matched by sr slug: the three seeded sample posts get fuller copy, three more are added.
    'news' => [
        [
            'slug' => ['sr' => 'primer-raspored-grupnih-treninga', 'en' => 'sample-group-class-timetable'],
            'days_ago' => 2,
            'cover' => 'group-aerobics',
            'title' => ['sr' => 'Novi raspored grupnih treninga od decembra', 'en' => 'New group class timetable from December'],
            'excerpt' => ['sr' => 'Više večernjih termina za HIIT i Zumbu, i novi subotnji Tae Bo.', 'en' => 'More evening HIIT and Zumba sessions, plus a new Saturday Tae Bo class.'],
            'body' => [
                'sr' => '<p>Od prvog decembra uvodimo nekoliko promena u rasporedu grupnih treninga. Najviše ste tražili kasnije termine, pa HIIT i Zumba sada imaju i termin u 20:00.</p><h2>Šta se menja</h2><ul><li>HIIT utorkom i četvrtkom u 20:00.</li><li>Zumba ponedeljkom i sredom u 19:00 i 20:00.</li><li>Novi Tae Bo subotom u 10:00.</li></ul><p>Ceo raspored je na stranici Raspored, a za pitanja pozovi klub u koji dolaziš.</p>',
                'en' => '<p>From the first of December we are making a few changes to the group class timetable. Later sessions were the most requested, so HIIT and Zumba now also run at 20:00.</p><h2>What changes</h2><ul><li>HIIT on Tuesdays and Thursdays at 20:00.</li><li>Zumba on Mondays and Wednesdays at 19:00 and 20:00.</li><li>A new Tae Bo class on Saturdays at 10:00.</li></ul><p>The full timetable is on the Schedule page. For questions, call the club you train at.</p>',
            ],
        ],
        [
            'slug' => ['sr' => 'primer-priprema-za-prvi-trening', 'en' => 'sample-first-session-tips'],
            'days_ago' => 9,
            'cover' => 'squat-barbell',
            'title' => ['sr' => 'Prvi trening: pet stvari koje treba da znaš', 'en' => 'Your first session: five things to know'],
            'excerpt' => ['sr' => 'Šta da poneseš, kada da jedeš i zašto je u redu da kreneš polako.', 'en' => 'What to bring, when to eat and why it is fine to start slowly.'],
            'body' => [
                'sr' => '<p>Prvi dolazak u teretanu ume da bude stresan. Evo kratkog spiska koji pomaže.</p><ul><li>Ponesi peškir, flašicu vode i patike koje nosiš samo u sali.</li><li>Jedi nešto lagano sat ili dva pre treninga.</li><li>Javi se treneru na ulazu, pokazaće ti salu.</li><li>Prve nedelje radi lakše nego što misliš da možeš.</li><li>Zapiši šta si radio, da sledeći put znaš odakle nastavljaš.</li></ul>',
                'en' => '<p>A first visit to the gym can be stressful. Here is a short list that helps.</p><ul><li>Bring a towel, a water bottle and trainers you only wear indoors.</li><li>Eat something light an hour or two before.</li><li>Say hello to the coach at the door, they will show you around.</li><li>In the first week, train lighter than you think you can.</li><li>Write down what you did, so next time you know where to pick up.</li></ul>',
            ],
        ],
        [
            'slug' => ['sr' => 'primer-praznicno-radno-vreme', 'en' => 'sample-holiday-opening-hours'],
            'days_ago' => 20,
            'cover' => 'dumbbells-colour',
            'title' => ['sr' => 'Radno vreme tokom novogodišnjih praznika', 'en' => 'Opening hours over the New Year holidays'],
            'excerpt' => ['sr' => 'Svi klubovi rade i za praznike, uz skraćeno radno vreme prvog januara.', 'en' => 'All clubs stay open over the holidays, with shorter hours on 1 January.'],
            'body' => [
                'sr' => '<p>Klubovi rade tokom celih praznika, kao i obično od 06:00 do 23:00. Jedina promena je prvi januar, kada su sva tri kluba otvorena od 10:00 do 18:00.</p><p>Grupni treninzi se ne održavaju 1. i 2. januara, a od 3. januara raspored je ponovo uobičajen.</p>',
                'en' => '<p>The clubs stay open throughout the holidays, as usual from 06:00 to 23:00. The only change is 1 January, when all three clubs open from 10:00 to 18:00.</p><p>There are no group classes on 1 and 2 January; the usual timetable is back from 3 January.</p>',
            ],
        ],
        [
            'slug' => ['sr' => 'demo-boks-i-tae-bo-u-centru', 'en' => 'demo-boxing-and-tae-bo-at-centar'],
            'days_ago' => 4,
            'cover' => 'boxing',
            'title' => ['sr' => 'Tae Bo i boks za rekreativce u Centru', 'en' => 'Tae Bo and recreational boxing at Centar'],
            'excerpt' => ['sr' => 'Ring u bivšem Octagonu ponovo radi, uz treninge za početnike.', 'en' => 'The ring at the former Octagon is back, with sessions for beginners.'],
            'body' => [
                'sr' => '<p>U klubu Centar ponovo radi ring. Utorkom i četvrtkom u 19:00 je boks za rekreativce, a subotom u 10:00 Tae Bo.</p><p>Rukavice i bandaže možeš da pozajmiš na recepciji za prvih nekoliko treninga.</p>',
                'en' => '<p>The ring at Centar is open again. Recreational boxing runs on Tuesdays and Thursdays at 19:00, and Tae Bo on Saturdays at 10:00.</p><p>You can borrow gloves and wraps at reception for your first few sessions.</p>',
            ],
        ],
        [
            'slug' => ['sr' => 'demo-personalni-trening-tri-meseca', 'en' => 'demo-personal-training-three-months'],
            'days_ago' => 14,
            'cover' => 'personal-training',
            'title' => ['sr' => 'Personalni trening: plan za prva tri meseca', 'en' => 'Personal training: a plan for your first three months'],
            'excerpt' => ['sr' => 'Kako izgleda saradnja sa trenerom, od procene do prvih rezultata.', 'en' => 'What working with a coach looks like, from the first check to first results.'],
            'body' => [
                'sr' => '<p>Personalni trening počinje razgovorom o cilju i kratkom procenom pokretljivosti i snage. Na osnovu toga trener pravi plan za prva tri meseca.</p><h2>Kako teče</h2><p>Prvi mesec je učenje tehnike, drugi je postepeno povećanje opterećenja, a treći je provera napretka i nov plan.</p>',
                'en' => '<p>Personal training starts with a conversation about your goal and a short check of mobility and strength. From there the coach builds a plan for the first three months.</p><h2>How it goes</h2><p>Month one is about technique, month two gradually adds load, and month three checks progress and sets a new plan.</p>',
            ],
        ],
        [
            'slug' => ['sr' => 'demo-nova-kardio-zona', 'en' => 'demo-new-cardio-area'],
            'days_ago' => 30,
            'cover' => 'treadmills',
            'title' => ['sr' => 'Nova kardio zona u Novoj Misi', 'en' => 'A new cardio area at Nova Misa'],
            'excerpt' => ['sr' => 'Deset novih traka za trčanje i veslački ergometar.', 'en' => 'Ten new treadmills and a rowing machine.'],
            'body' => [
                'sr' => '<p>Kardio zona u Novoj Misi je proširena. Postavili smo deset novih traka za trčanje, dva bicikla i veslački ergometar.</p><p>U najvećoj gužvi, između 17:00 i 20:00, molimo da kardio trening traje najviše 30 minuta.</p>',
                'en' => '<p>The cardio area at Nova Misa has grown. We have added ten new treadmills, two bikes and a rowing machine.</p><p>At the busiest time, between 17:00 and 20:00, please keep cardio sessions to 30 minutes.</p>',
            ],
        ],
    ],

    'partners' => [
        [
            'name' => 'Sportska prodavnica',
            'description' => ['sr' => 'Patike, odeća i oprema za trening.', 'en' => 'Trainers, clothing and training gear.'],
            'benefit' => ['sr' => '10% popusta uz člansku karticu.', 'en' => '10% off with a membership card.'],
        ],
        [
            'name' => 'Studio za fizioterapiju',
            'description' => ['sr' => 'Masaža i oporavak posle povreda.', 'en' => 'Massage and injury recovery.'],
            'benefit' => ['sr' => 'Prva procena bez naplate.', 'en' => 'First assessment free of charge.'],
        ],
        [
            'name' => 'Zdrava kuhinja',
            'description' => ['sr' => 'Obroci sa dosta proteina, spremni za poneti.', 'en' => 'High protein meals to take away.'],
            'benefit' => ['sr' => 'Šejk gratis uz svaki peti obrok.', 'en' => 'A free shake with every fifth meal.'],
        ],
    ],
];
