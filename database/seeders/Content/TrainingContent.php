<?php

/*
|--------------------------------------------------------------------------
| Training types and trainers
|--------------------------------------------------------------------------
| Tae Bo, HIIT and Zumba descriptions are based on the old /treninzi page,
| with health claims softened. Pilates and Yoga are priced on the old site
| but not described: draft until the owner confirms. "Plivači" appears only
| on the old schedule: draft with an admin question. Mobility and
| conditioning exist for the demo locations (is_demo).
|
| Trainers: the three coach names from the old schedule are drafts (not
| public) until each coach consents. Demo schedules use role-based demo
| trainers.
|
| Centar (formerly Octagon): kick-box, cardio-kick-box, box, mma,
| total-body-workout and boot-camp come from octagonpancevo.rs (programs and
| timetable, fetched 22.11.2026). MMA, Total Body Workout and Boot Camp have
| no description there, so theirs are deliberately one neutral sentence.
| Sort order starts at 20 so the home page keeps its first six programs.
| The three Octagon coaches are published from treneri.html (the owner asked
| for all Octagon content on the Centar page); CentarMediaSeeder attaches
| their photos. The schema has no trainer-location or trainer-program link,
| so the bios name the disciplines instead.
*/

return [

    'types' => [
        [
            'slug' => 'teretana', 'sort_order' => 1, 'intensity' => 2, 'duration_minutes' => 60, 'status' => 'published', 'is_demo' => false, 'admin_note' => null,
            'name' => ['sr' => 'Trening snage i teretana', 'en' => 'Strength training and gym floor'],
            'summary' => ['sr' => 'Slobodan trening na spravama i sa tegovima, svojim tempom.', 'en' => 'Open gym training on machines and free weights, at your own pace.'],
            'description' => [
                'sr' => '<p>Sala je podeljena na zonu za snagu, kardio deo i funkcionalnu zonu. Možeš da radiš po svom planu ili da uz personalni trening dobiješ program prilagođen cilju.</p>',
                'en' => '<p>The gym floor is split into a strength area, a cardio section and a functional zone. Follow your own plan, or add personal training for a programme built around your goal.</p>',
            ],
        ],
        [
            'slug' => 'hiit', 'sort_order' => 2, 'intensity' => 3, 'duration_minutes' => 60, 'status' => 'published', 'is_demo' => false, 'admin_note' => null,
            'name' => ['sr' => 'HIIT', 'en' => 'HIIT'],
            'summary' => ['sr' => 'Kratki intervali punog napora sa kratkim pauzama.', 'en' => 'Short bursts of hard effort with brief recovery.'],
            'description' => [
                'sr' => '<p>HIIT je trening visokog intenziteta: kratki intervali maksimalnog napora smenjuju se sa kratkim odmorom. Za sat vremena podigneš puls i dobro se oznojiš, a vežbe se prilagođavaju nivou kondicije.</p>',
                'en' => '<p>HIIT is high-intensity interval training: short intervals of maximum effort alternate with brief rest. In one hour you raise your heart rate and work up a real sweat, and the exercises are scaled to your fitness level.</p>',
            ],
        ],
        [
            'slug' => 'tae-bo', 'sort_order' => 3, 'intensity' => 3, 'duration_minutes' => 60, 'status' => 'published', 'is_demo' => false, 'admin_note' => null,
            'name' => ['sr' => 'Tae Bo', 'en' => 'Tae Bo'],
            'summary' => ['sr' => 'Udarci iz boksa i borilačkih veština uz ritam aerobika.', 'en' => 'Boxing and martial arts strikes set to an aerobics rhythm.'],
            'description' => [
                'sr' => '<p>Tae Bo spaja udarce iz boksa i borilačkih veština sa ritmom aerobika. Radi se celo telo, kroz dinamične kombinacije koje se prilagođavaju svim nivoima. Dobar izbor ako želiš trening koji je naporan, ali i zabavan.</p>',
                'en' => '<p>Tae Bo combines boxing and martial arts strikes with the rhythm of aerobics. It works the whole body through dynamic combinations that suit every level. A good choice if you want a workout that is hard but also fun.</p>',
            ],
        ],
        [
            'slug' => 'zumba', 'sort_order' => 4, 'intensity' => 2, 'duration_minutes' => 60, 'status' => 'published', 'is_demo' => false, 'admin_note' => null,
            'name' => ['sr' => 'Zumba', 'en' => 'Zumba'],
            'summary' => ['sr' => 'Ples uz muziku koji spaja zabavu i vežbanje.', 'en' => 'A dance workout that mixes fun and exercise.'],
            'description' => [
                'sr' => '<p>Zumba kombinuje latino i internacionalne plesne korake sa aerobnim pokretima. Iskustvo u plesu nije potrebno, dovoljno je da želiš da se pomeraš uz muziku.</p>',
                'en' => '<p>Zumba blends Latin and international dance steps with aerobic movement. No dance experience is needed, just a willingness to move to the music.</p>',
            ],
        ],
        [
            'slug' => 'pilates', 'sort_order' => 5, 'intensity' => 1, 'duration_minutes' => 60, 'status' => 'draft', 'is_demo' => false,
            'admin_note' => 'Pilates je naveden u cenovniku starog sajta, ali nema opis ni termine. Potvrditi da li se održava i ko ga vodi.',
            'name' => ['sr' => 'Pilates', 'en' => 'Pilates'],
            'summary' => ['sr' => 'Grupni trening za snagu trupa, fleksibilnost i držanje tela.', 'en' => 'Group sessions for core strength, flexibility and posture.'],
            'description' => [
                'sr' => '<p>Grupni pilates jača mišiće trupa i radi na fleksibilnosti i držanju tela.</p>',
                'en' => '<p>Group Pilates strengthens the core and works on flexibility and posture.</p>',
            ],
        ],
        [
            'slug' => 'yoga', 'sort_order' => 6, 'intensity' => 1, 'duration_minutes' => 60, 'status' => 'draft', 'is_demo' => false,
            'admin_note' => 'Yoga je navedena u cenovniku starog sajta, ali nema opis ni termine. Potvrditi da li se održava i ko je vodi.',
            'name' => ['sr' => 'Yoga', 'en' => 'Yoga'],
            'summary' => ['sr' => 'Položaji, disanje i opuštanje u grupi.', 'en' => 'Poses, breathing and relaxation in a group.'],
            'description' => [
                'sr' => '<p>Grupna yoga kombinuje položaje tela, disanje i opuštanje.</p>',
                'en' => '<p>Group yoga combines physical poses, breathing and relaxation.</p>',
            ],
        ],
        [
            'slug' => 'personalni-trening', 'sort_order' => 7, 'intensity' => 2, 'duration_minutes' => 60, 'status' => 'published', 'is_demo' => false, 'admin_note' => null,
            'name' => ['sr' => 'Personalni trening', 'en' => 'Personal training'],
            'summary' => ['sr' => 'Trening jedan na jedan, uz trenera koji je stalno pored tebe.', 'en' => 'One-to-one sessions with a coach beside you throughout.'],
            'description' => [
                'sr' => '<p>Na personalnom treningu trener je uz tebe tokom celog termina: pokazuje tehniku, prati opterećenje i prilagođava plan. Možeš da uzmeš jedan termin ili mesečni paket sa tri treninga nedeljno.</p>',
                'en' => '<p>In a personal training session your coach is with you for the whole hour, showing technique, tracking the load and adjusting the plan. Book a single session or a monthly package with three sessions a week.</p>',
            ],
        ],
        [
            'slug' => 'funkcionalni-trening', 'sort_order' => 8, 'intensity' => 2, 'duration_minutes' => 60, 'status' => 'published', 'is_demo' => false, 'admin_note' => null,
            'name' => ['sr' => 'Funkcionalni trening', 'en' => 'Functional training'],
            'summary' => ['sr' => 'Vežbe sa kettlebell-ima, TRX trakama i medicinkama.', 'en' => 'Work with kettlebells, TRX straps and medicine balls.'],
            'description' => [
                'sr' => '<p>Funkcionalni trening koristi pokrete koje telo radi i van sale: guranje, vučenje, čučanj, nošenje i rotaciju. U funkcionalnoj zoni su kettlebell-i, TRX trake i medicinke.</p>',
                'en' => '<p>Functional training uses movements your body also does outside the gym: pushing, pulling, squatting, carrying and rotating. The functional zone has kettlebells, TRX straps and medicine balls.</p>',
            ],
        ],
        [
            'slug' => 'mobilnost', 'sort_order' => 9, 'intensity' => 1, 'duration_minutes' => 45, 'status' => 'published', 'is_demo' => true,
            'admin_note' => 'DEMO program za lokaciju Nova Misa. Potvrditi pre objave.',
            'name' => ['sr' => 'Mobilnost', 'en' => 'Mobility'],
            'summary' => ['sr' => 'Miran trening za pokretljivost zglobova i stabilnost.', 'en' => 'A calm session for joint mobility and stability.'],
            'description' => [
                'sr' => '<p>Trening mobilnosti radi na obimu pokreta, stabilnosti i kontroli tela. Tempo je miran, a vežbe se prilagođavaju svakom vežbaču.</p>',
                'en' => '<p>Mobility training works on range of motion, stability and body control. The pace is calm and every exercise can be adapted.</p>',
            ],
        ],
        [
            'slug' => 'kondicioni-trening', 'sort_order' => 10, 'intensity' => 3, 'duration_minutes' => 45, 'status' => 'draft', 'is_demo' => true,
            'admin_note' => 'DEMO program, više se ne koristi: Centar ima stvarni raspored sa octagonpancevo.rs. Obrisati ako ne treba.',
            'name' => ['sr' => 'Kondicioni trening', 'en' => 'Conditioning'],
            'summary' => ['sr' => 'Kratki, intenzivni krugovi za izdržljivost i snagu.', 'en' => 'Short, intense circuits for endurance and strength.'],
            'description' => [
                'sr' => '<p>Kondicioni trening se radi u krugovima: sanke, veslački ergometar, skokovi i nošenje tereta. Namenjen je onima koji žele bolju izdržljivost uz trening snage.</p>',
                'en' => '<p>Conditioning runs in circuits: sleds, rowing machine, jumps and loaded carries. It is aimed at people who want better endurance alongside their strength training.</p>',
            ],
        ],
        [
            'slug' => 'plivaci', 'sort_order' => 11, 'intensity' => 2, 'duration_minutes' => 60, 'status' => 'draft', 'is_demo' => false,
            'admin_note' => 'Na starom rasporedu postoji termin "Plivači" (ponedeljak i sreda 17:30, subota 10:00) bez opisa i cene. Šta je ovaj program (suvi trening za plivače, deca?), za koga je i koliko košta? Engleski naziv takođe čeka potvrdu.',
            'name' => ['sr' => 'Plivači', 'en' => 'Swimmers (name to be confirmed)'],
            'summary' => ['sr' => 'Program sa starog rasporeda, opis čeka potvrdu.', 'en' => 'Programme from the old timetable, description to be confirmed.'],
            'description' => null,
        ],

        // Centar (formerly Octagon), source: octagonpancevo.rs/programi.html and termini.html.
        [
            'slug' => 'kick-box', 'sort_order' => 20, 'intensity' => 3, 'duration_minutes' => 50, 'status' => 'published', 'is_demo' => false,
            'admin_note' => 'Izvor: octagonpancevo.rs/programi/kick-box.html (trajanje 50 minuta prema strani Programi).',
            'name' => ['sr' => 'Kick Box', 'en' => 'Kickboxing'],
            'summary' => ['sr' => 'Borilački sport sa udarcima rukama i nogama, za žene i muškarce.', 'en' => 'A combat sport with punches and kicks, for women and men alike.'],
            'description' => [
                'sr' => '<p>Kick Box spaja udarce rukama iz boksa sa udarcima nogama. Na treningu se radi na tehnici i kondiciji, a treniraju ga podjednako žene i muškarci, rekreativci i takmičari.</p>',
                'en' => '<p>Kickboxing combines boxing punches with kicks. Sessions work on technique and conditioning, and it is trained by women and men alike, recreational athletes and competitors.</p>',
            ],
        ],
        [
            'slug' => 'cardio-kick-box', 'sort_order' => 21, 'intensity' => 3, 'duration_minutes' => 60, 'status' => 'published', 'is_demo' => false,
            'admin_note' => 'Izvor: octagonpancevo.rs/programi/cardio-kick-box.html. Strana Programi navodi 50 minuta, a termini u rasporedu traju po 60 minuta.',
            'name' => ['sr' => 'Cardio Kick Box', 'en' => 'Cardio Kickboxing'],
            'summary' => ['sr' => 'Udarci na džaku i rad u paru, uz mnogo kardio rada.', 'en' => 'Bag work and partner drills with plenty of cardio.'],
            'description' => [
                'sr' => '<p>Deo treninga radi se na džakovima za boks, a deo u paru. Kombinuju se udarci rukama i nogama, najviše iz boksa i kik boksa. Trening razvija snagu, izdržljivost, ravnotežu i koordinaciju, troši dosta energije i pomaže da izbaciš stres.</p>',
                'en' => '<p>Part of the session is done on heavy bags and part with a partner. It combines punches and kicks, mostly from boxing and kickboxing. The workout builds strength, endurance, balance and coordination, burns plenty of energy and helps you shake off stress.</p>',
            ],
        ],
        [
            'slug' => 'box', 'sort_order' => 22, 'intensity' => 3, 'duration_minutes' => 60, 'status' => 'published', 'is_demo' => false,
            'admin_note' => 'Izvor: octagonpancevo.rs/programi/box.html. Strana Programi navodi 50 minuta, a termini u rasporedu traju po 60 minuta.',
            'name' => ['sr' => 'Box', 'en' => 'Boxing'],
            'summary' => ['sr' => 'Tehnika i taktika boksa, za početnike i za iskusne.', 'en' => 'Boxing technique and tactics, for beginners and experienced boxers.'],
            'description' => [
                'sr' => '<p>U boksu su tehnika, taktika i upornost važne koliko i snaga. Trening popravlja kondiciju i koncentraciju. Ako nikad nisi trenirao boks, trener će ti pokazati osnove, a iskusni dolaze da usavrše tehniku.</p>',
                'en' => '<p>In boxing, technique, tactics and persistence matter as much as strength. Training improves both fitness and focus. If you have never boxed before, the coach will show you the basics, while experienced boxers come to refine their technique.</p>',
            ],
        ],
        [
            'slug' => 'mma', 'sort_order' => 23, 'intensity' => 3, 'duration_minutes' => 60, 'status' => 'published', 'is_demo' => false,
            'admin_note' => 'Naveden u rasporedu i cenovniku na octagonpancevo.rs, bez opisa programa. Opis je namerno kratak i neutralan; dopuniti uz trenera.',
            'name' => ['sr' => 'MMA', 'en' => 'MMA'],
            'summary' => ['sr' => 'Mešovite borilačke veštine, tehnika u stavu i u parteru.', 'en' => 'Mixed martial arts, with technique standing and on the ground.'],
            'description' => [
                'sr' => '<p>MMA su mešovite borilačke veštine: na treningu se radi tehnika u stavu i u parteru.</p>',
                'en' => '<p>MMA is mixed martial arts: sessions cover technique both standing and on the ground.</p>',
            ],
        ],
        [
            'slug' => 'total-body-workout', 'sort_order' => 24, 'intensity' => 2, 'duration_minutes' => 60, 'status' => 'published', 'is_demo' => false,
            'admin_note' => 'Naveden samo u rasporedu na octagonpancevo.rs, bez opisa. Opis je namerno jedna neutralna rečenica; dopuniti uz trenera.',
            'name' => ['sr' => 'Total Body Workout', 'en' => 'Total Body Workout'],
            'summary' => ['sr' => 'Grupni trening celog tela.', 'en' => 'A full-body group workout.'],
            'description' => [
                'sr' => '<p>Total Body Workout je grupni trening u kome se radi celo telo.</p>',
                'en' => '<p>Total Body Workout is a group session that works the whole body.</p>',
            ],
        ],
        [
            'slug' => 'boot-camp', 'sort_order' => 25, 'intensity' => 3, 'duration_minutes' => 60, 'status' => 'published', 'is_demo' => false,
            'admin_note' => 'Naveden samo u rasporedu na octagonpancevo.rs, bez opisa. Opis je namerno jedna neutralna rečenica; dopuniti uz trenera.',
            'name' => ['sr' => 'Boot Camp', 'en' => 'Boot Camp'],
            'summary' => ['sr' => 'Kružni kondicioni trening u grupi.', 'en' => 'Circuit-style conditioning in a group.'],
            'description' => [
                'sr' => '<p>Boot Camp je kružni kondicioni trening u grupi.</p>',
                'en' => '<p>Boot Camp is a circuit-style conditioning session in a group.</p>',
            ],
        ],
    ],

    'trainers' => [
        // Named on the old site's schedule only. Draft until consent.
        [
            'slug' => 'anja-obradovic', 'name' => 'Anja Obradović', 'sort_order' => 1, 'status' => 'draft', 'is_demo' => false,
            'admin_note' => 'Ime preuzeto sa rasporeda starog sajta (Tae Bo, Plivači). Objaviti tek uz saglasnost trenerke; biografija i fotografija nedostaju.',
            'role' => ['sr' => 'Trenerka grupnih programa', 'en' => 'Group class coach'],
            'bio' => null,
        ],
        [
            'slug' => 'vladimir-ilic', 'name' => 'Vladimir Ilić', 'sort_order' => 2, 'status' => 'draft', 'is_demo' => false,
            'admin_note' => 'Ime preuzeto sa rasporeda starog sajta (HIIT). Objaviti tek uz saglasnost trenera; biografija i fotografija nedostaju.',
            'role' => ['sr' => 'Trener HIIT programa', 'en' => 'HIIT coach'],
            'bio' => null,
        ],
        [
            'slug' => 'tatjana-kukric', 'name' => 'Tatjana Kukrić', 'sort_order' => 3, 'status' => 'draft', 'is_demo' => false,
            'admin_note' => 'Ime preuzeto sa rasporeda starog sajta (Zumba). Objaviti tek uz saglasnost trenerke; biografija i fotografija nedostaju.',
            'role' => ['sr' => 'Trenerka zumbe', 'en' => 'Zumba coach'],
            'bio' => null,
        ],

        // Centar coaches, source: octagonpancevo.rs/treneri.html (fetched 22.11.2026).
        [
            'slug' => 'ognjen-dragojerac', 'name' => 'Ognjen Dragojerac', 'sort_order' => 4, 'status' => 'published', 'is_demo' => false,
            'admin_note' => 'Izvor: octagonpancevo.rs/treneri.html. Vlasnik je tražio da se sadržaj Octagona objavi za Centar. Broj godina trenerskog staža je sa starog sajta; proveriti da li je i dalje tačan.',
            'role' => ['sr' => 'Trener', 'en' => 'Coach'],
            'bio' => [
                'sr' => '<p>Kao takmičar u kik boksu Ognjen je višestruki prvak države i Balkana, osvajač mnogo evropskih i internacionalnih kupova i više puta proglašen za najboljeg borca turnira. Kao reprezentativac Srbije nastupao je na Svetskom prvenstvu i na balkanskim i internacionalnim takmičenjima.</p>'
                    .'<p>Kik boks trener je četiri godine, a njegovi takmičari imaju mnogo rezultata sa turnira. Ima i sertifikat personalnog trenera u fitnesu.</p>',
                'en' => '<p>As a kickboxing competitor, Ognjen is a multiple national and Balkan champion, has won many European and international cups and has been named best fighter of a tournament several times. He has represented Serbia at the World Championships and at Balkan and international events.</p>'
                    .'<p>He has coached kickboxing for four years, and his fighters have earned many tournament results. He is also a certified fitness personal trainer.</p>',
            ],
        ],
        [
            'slug' => 'biljana-regoje', 'name' => 'Biljana Regoje', 'sort_order' => 5, 'status' => 'published', 'is_demo' => false,
            'admin_note' => 'Izvor: octagonpancevo.rs/treneri.html. Vlasnik je tražio da se sadržaj Octagona objavi za Centar.',
            'role' => ['sr' => 'Trener', 'en' => 'Coach'],
            'bio' => [
                'sr' => '<p>Biljana je završila kurs za operativnog trenera na Visokoj sportskoj i zdravstvenoj školi. Vodi Cardio Kick Box treninge za žene.</p>',
                'en' => '<p>Biljana completed the operational trainer course at the College of Sports and Health (Visoka sportska i zdravstvena škola). She leads Cardio Kickboxing classes for women.</p>',
            ],
        ],
        [
            'slug' => 'ivan-tanasic', 'name' => 'Ivan Tanasić', 'sort_order' => 6, 'status' => 'published', 'is_demo' => false,
            'admin_note' => 'Izvor: octagonpancevo.rs/treneri.html. Vlasnik je tražio da se sadržaj Octagona objavi za Centar. Godine starosti namerno nisu navedene; godine iskustva su sa starog sajta, proveriti da li su i dalje tačne.',
            'role' => ['sr' => 'Trener', 'en' => 'Coach'],
            'bio' => [
                'sr' => '<p>Ivan je fitnes instruktor personalnih i grupnih programa sa više od deset godina iskustva. Ima crni pojas u karateu, bivši je amaterski kik bokser i bivši profesionalni MMA borac.</p>'
                    .'<p>Više od deset godina vodi rekreativni kik boks klub „Kerber“, prošao je Muay Thai obuku na Tajlandu i zvanični je fitnes instruktor kompanije Coca-Cola. Ima iskustva u radu sa osobama sa intelektualnim teškoćama, a sportom i fitnesom se bavi ukupno 27 godina.</p>',
                'en' => '<p>Ivan is a fitness instructor for personal and group programmes with more than ten years of experience. He holds a black belt in karate and is a former amateur kickboxer and former professional MMA fighter.</p>'
                    .'<p>For more than ten years he has run the recreational kickboxing club "Kerber". He trained in Muay Thai in Thailand and is an official Coca-Cola fitness instructor. He has experience working with people with intellectual disabilities and has been involved in sport and fitness for 27 years in total.</p>',
            ],
        ],

        // Role-based demo profiles used by demo schedules.
        [
            'slug' => 'demo-trener-hiit', 'name' => 'Demo trener HIIT', 'sort_order' => 10, 'status' => 'published', 'is_demo' => true,
            'admin_note' => 'DEMO profil. Zameniti stvarnim trenerom uz saglasnost.',
            'role' => ['sr' => 'HIIT i kondicija', 'en' => 'HIIT and conditioning'],
            'bio' => ['sr' => '<p>Primer profila trenera. Ovde ide kratka biografija kada je trener potvrdi.</p>', 'en' => '<p>Sample coach profile. A short bio goes here once the coach approves it.</p>'],
        ],
        [
            'slug' => 'demo-trener-grupni', 'name' => 'Demo trenerka grupnih programa', 'sort_order' => 11, 'status' => 'published', 'is_demo' => true,
            'admin_note' => 'DEMO profil. Zameniti stvarnom trenerkom uz saglasnost.',
            'role' => ['sr' => 'Tae Bo i Zumba', 'en' => 'Tae Bo and Zumba'],
            'bio' => ['sr' => '<p>Primer profila trenerke. Ovde ide kratka biografija kada je trenerka potvrdi.</p>', 'en' => '<p>Sample coach profile. A short bio goes here once the coach approves it.</p>'],
        ],
        [
            'slug' => 'demo-trener-snage', 'name' => 'Demo trener snage', 'sort_order' => 12, 'status' => 'published', 'is_demo' => true,
            'admin_note' => 'DEMO profil. Zameniti stvarnim trenerom uz saglasnost.',
            'role' => ['sr' => 'Trening snage i funkcionalni trening', 'en' => 'Strength and functional training'],
            'bio' => ['sr' => '<p>Primer profila trenera. Ovde ide kratka biografija kada je trener potvrdi.</p>', 'en' => '<p>Sample coach profile. A short bio goes here once the coach approves it.</p>'],
        ],
        [
            'slug' => 'demo-trener-mobilnosti', 'name' => 'Demo trenerka mobilnosti', 'sort_order' => 13, 'status' => 'published', 'is_demo' => true,
            'admin_note' => 'DEMO profil. Zameniti stvarnom trenerkom uz saglasnost.',
            'role' => ['sr' => 'Mobilnost i rad u malim grupama', 'en' => 'Mobility and small-group training'],
            'bio' => ['sr' => '<p>Primer profila trenerke. Ovde ide kratka biografija kada je trenerka potvrdi.</p>', 'en' => '<p>Sample coach profile. A short bio goes here once the coach approves it.</p>'],
        ],
    ],

];
