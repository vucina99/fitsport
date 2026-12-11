<?php

/*
|--------------------------------------------------------------------------
| Weekly timetable
|--------------------------------------------------------------------------
| The group classes are the same every week, so this is the whole timetable:
| the site repeats it week after week. Change a class here and deploy.
| Times are Europe/Belgrade wall-clock time.
|
| Row: [ISO weekday (1 = Monday), 'HH:MM' start, 'HH:MM' end, programme slug,
|       coach slug or null, optional note ['sr' => ..., 'en' => ...]]
|
| A class is only shown while its programme is visible (programmes.php), so
| the Centar classes stay off the site until the owner brings its programmes
| back.
*/

return [

    // Big Fashion group classes, sent by the owner on 30.11.2026 ("always the same, no changes").
    // The source gives start times only; 60-minute classes are assumed (see the programme notes).
    'big-fashion-pancevo' => [
        [1, '09:00', '10:00', 'tae-bo', 'anja-obradovic'],
        [1, '20:00', '21:00', 'tae-bo', 'anja-obradovic'],
        [3, '09:00', '10:00', 'tae-bo', 'anja-obradovic'],
        [3, '20:00', '21:00', 'tae-bo', 'anja-obradovic'],
        [5, '09:00', '10:00', 'tae-bo', 'anja-obradovic'],
        [6, '09:00', '10:00', 'tae-bo', 'anja-obradovic'],

        [1, '19:00', '20:00', 'hiit', 'vladimir-ilic'],
        [3, '19:00', '20:00', 'hiit', 'vladimir-ilic'],
        [5, '19:00', '20:00', 'hiit', 'vladimir-ilic'],

        [4, '19:30', '20:30', 'hatha-yoga', 'dragana-stanojevic'],
        [7, '19:30', '20:30', 'hatha-yoga', 'dragana-stanojevic'],
        [2, '19:30', '20:30', 'workout-yoga', 'dragana-stanojevic'],
        [6, '19:30', '20:30', 'workout-yoga', 'dragana-stanojevic'],
    ],

    // Centar (formerly Octagon): "Raspored termina" on octagonpancevo.rs/termini.html, fetched 22.11.2026.
    // Known conflicts with the programme pages of the same site (termini.html wins):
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
        [7, '14:00', '14:50', 'kick-box', null, ['sr' => 'Sparing za takmičare', 'en' => 'Sparring for competitors']],

        [2, '18:30', '19:30', 'mma', null],
        [3, '17:00', '18:00', 'mma', null],
        [4, '18:30', '19:30', 'mma', null],
        [6, '11:00', '12:00', 'mma', null],
        [7, '11:00', '12:00', 'mma', null, ['sr' => 'Open mat, u dogovoru sa grupom', 'en' => 'Open mat, arranged with the group']],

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

];
