<?php

/*
|--------------------------------------------------------------------------
| Sample weekly schedules (ALL DEMO)
|--------------------------------------------------------------------------
| Expanded for the current week plus the following weeks, in Europe/Belgrade
| local time. Big Fashion follows the pattern of the old site's schedule,
| which is historical (May 2026), so every session is is_demo = true until
| the owner confirms the current timetable. Uses role-based demo trainers.
|
| Row: [ISO weekday, 'HH:MM', training type slug, trainer slug|null, capacity]
*/

return [

    'weeks' => 4,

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
        'zagrebacka-pancevo' => [
            [1, '19:00', 'kondicioni-trening', 'demo-trener-hiit', 14],
            [2, '20:30', 'hiit', 'demo-trener-hiit', 14],
            [3, '19:00', 'kondicioni-trening', 'demo-trener-hiit', 14],
            [4, '20:30', 'hiit', 'demo-trener-hiit', 14],
            [5, '19:00', 'kondicioni-trening', 'demo-trener-snage', 14],
            [6, '11:00', 'kondicioni-trening', 'demo-trener-snage', 14],
        ],
    ],

];
