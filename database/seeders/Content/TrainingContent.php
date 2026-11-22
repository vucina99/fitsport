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
            'slug' => 'kondicioni-trening', 'sort_order' => 10, 'intensity' => 3, 'duration_minutes' => 45, 'status' => 'published', 'is_demo' => true,
            'admin_note' => 'DEMO program za lokaciju Zagrebačka. Potvrditi pre objave.',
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
