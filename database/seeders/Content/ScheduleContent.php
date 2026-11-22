<?php

/*
|--------------------------------------------------------------------------
| Weekly schedules
|--------------------------------------------------------------------------
| Expanded for the current week plus the following weeks, in Europe/Belgrade
| local time (each date is converted on its own, so DST is handled).
|
| patterns (DEMO): Big Fashion follows the pattern of the old site's
| schedule, which is historical (May 2026), so every session is
| is_demo = true until the owner confirms the current timetable. Nova Misa
| is a sample. Uses role-based demo trainers.
| Row: [ISO weekday, 'HH:MM', training type slug, trainer slug|null, capacity]
|
| timetables (REAL, is_demo = false): sourced weekly timetables, without a
| trainer (the source names none per class) and without a capacity.
| Row: [ISO weekday, 'HH:MM' start, 'HH:MM' end, training type slug, note|null]
*/

return [

    'weeks' => 4,

    // Real timetables are seeded further ahead; editors extend them in the CMS.
    'timetable_weeks' => 12,

    'patterns' => [
        'big-fashion-pancevo' => [
            [1, '09:00', 'tae-bo', 'demo-trener-grupni', 20],
            [1, '19:00', 'hiit', 'demo-trener-hiit', 20],
            [1, '20:00', 'tae-bo', 'demo-trener-grupni', 20],
            [2, '20:00', 'zumba', 'demo-trener-grupni', 20],
            [3, '09:00', 'tae-bo', 'demo-trener-grupni', 20],
            [3, '19:00', 'hiit', 'demo-trener-hiit', 20],
            [3, '20:00', 'tae-bo', 'demo-trener-grupni', 20],
            [4, '20:00', 'zumba', 'demo-trener-grupni', 20],
            [5, '09:00', 'tae-bo', 'demo-trener-grupni', 20],
            [5, '19:00', 'hiit', 'demo-trener-hiit', 20],
            [6, '09:00', 'tae-bo', 'demo-trener-grupni', 20],
            [6, '12:00', 'zumba', 'demo-trener-grupni', 20],
        ],
        'nova-misa-pancevo' => [
            [1, '08:00', 'funkcionalni-trening', 'demo-trener-snage', 8],
            [2, '09:00', 'mobilnost', 'demo-trener-mobilnosti', 8],
            [3, '08:00', 'funkcionalni-trening', 'demo-trener-snage', 8],
            [4, '09:00', 'mobilnost', 'demo-trener-mobilnosti', 8],
            [5, '08:00', 'funkcionalni-trening', 'demo-trener-snage', 8],
            [6, '09:30', 'mobilnost', 'demo-trener-mobilnosti', 8],
        ],
    ],

    'timetables' => [
        // Centar (formerly Octagon): "Raspored termina" on octagonpancevo.rs/termini.html, fetched 22.11.2026.
        // Known conflicts with the program pages of the same site (termini.html wins):
        // - Kick Box Saturday is 16:00 on termini, 14:00 on programi/kick-box.html.
        // - Kick Box has start times only; programi.html says 50 minutes, so it ends at +50.
        // - Cardio Kick Box and Box are listed as 50 minutes on programi.html, but termini.html gives 60-minute slots.
        // - Cardio Kick Box Friday 21:00 is only on termini.html (programi/cardio-kick-box.html lists 20:00 only).
        // - MMA has start times only on termini.html (60 minutes assumed); programi/mma.html shows other
        //   times (Tue and Thu 18:45-20:00, Sat 14:00-15:30).
        'centar-pancevo' => [
            [2, '20:00', '20:50', 'kick-box', null],
            [4, '20:00', '20:50', 'kick-box', null],
            [6, '16:00', '16:50', 'kick-box', null],
            [7, '14:00', '14:50', 'kick-box', ['sr' => 'Sparing za takmičare', 'en' => 'Sparring for competitors']],

            [2, '18:30', '19:30', 'mma', null],
            [3, '17:00', '18:00', 'mma', null],
            [4, '18:30', '19:30', 'mma', null],
            [6, '11:00', '12:00', 'mma', null],
            [7, '11:00', '12:00', 'mma', ['sr' => 'Open mat, u dogovoru sa grupom', 'en' => 'Open mat, arranged with the group']],

            [2, '17:30', '18:30', 'total-body-workout', null],
            [4, '17:45', '18:45', 'total-body-workout', null],
            [6, '19:30', '20:30', 'total-body-workout', null],

            [1, '18:50', '19:50', 'boot-camp', null],
            [3, '18:50', '19:50', 'boot-camp', null],
            [5, '18:50', '19:50', 'boot-camp', null],

            [2, '16:45', '17:45', 'box', null],
            [3, '16:45', '17:45', 'box', null],
            [5, '16:45', '17:45', 'box', null],

            [1, '20:00', '21:00', 'cardio-kick-box', null],
            [1, '21:00', '22:00', 'cardio-kick-box', null],
            [3, '20:00', '21:00', 'cardio-kick-box', null],
            [3, '21:00', '22:00', 'cardio-kick-box', null],
            [5, '20:00', '21:00', 'cardio-kick-box', null],
            [5, '21:00', '22:00', 'cardio-kick-box', null],
        ],
    ],

];
