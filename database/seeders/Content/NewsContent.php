<?php

/*
|--------------------------------------------------------------------------
| News (ALL DEMO)
|--------------------------------------------------------------------------
| Sample posts for previewing the design. is_demo = true, so they only render
| when demo content is switched on. Replace or delete before launch.
| published_days_ago is relative to the seeding date.
| Matching key for idempotent seeding: slug->sr.
*/

$notice = [
    'sr' => '<p><strong>Ovo je primer vesti</strong> za pregled izgleda stranice. Zameniti ili obrisati pre objave sajta.</p>',
    'en' => '<p><strong>This is a sample post</strong> for previewing the page layout. Replace or delete it before the site goes live.</p>',
];

return [
    [
        'published_days_ago' => 2,
        'slug' => ['sr' => 'primer-raspored-grupnih-treninga', 'en' => 'sample-group-class-timetable'],
        'title' => ['sr' => 'Primer vesti: novi raspored grupnih treninga', 'en' => 'Sample post: new group class timetable'],
        'excerpt' => ['sr' => 'Kako izgleda obaveštenje o izmeni rasporeda.', 'en' => 'What a timetable update looks like.'],
        'body' => [
            'sr' => $notice['sr'].'<p>Ovde ide kratko obaveštenje o izmenama rasporeda: koji termini se pomeraju, od kog datuma i gde se vidi ceo raspored.</p>',
            'en' => $notice['en'].'<p>A short note about timetable changes goes here: which classes move, from which date, and where to find the full timetable.</p>',
        ],
        'seo_title' => ['sr' => 'Primer vesti: raspored grupnih treninga', 'en' => 'Sample post: group class timetable'],
        'seo_description' => ['sr' => 'Primer obaveštenja o izmeni rasporeda grupnih treninga.', 'en' => 'A sample notice about a group class timetable change.'],
    ],
    [
        'published_days_ago' => 9,
        'slug' => ['sr' => 'primer-priprema-za-prvi-trening', 'en' => 'sample-first-session-tips'],
        'title' => ['sr' => 'Primer vesti: kako da se pripremiš za prvi trening', 'en' => 'Sample post: getting ready for your first session'],
        'excerpt' => ['sr' => 'Primer kraćeg saveta za nove članove.', 'en' => 'A sample short tip for new members.'],
        'body' => [
            'sr' => $notice['sr'].'<p>Ovde može da stoji nekoliko praktičnih saveta za prvi dolazak, kada ih uprava i treneri potvrde.</p>',
            'en' => $notice['en'].'<p>A few practical tips for a first visit can go here once the management and coaches confirm them.</p>',
        ],
        'seo_title' => ['sr' => 'Primer vesti: priprema za prvi trening', 'en' => 'Sample post: first session tips'],
        'seo_description' => ['sr' => 'Primer vesti sa savetima za prvi trening u teretani.', 'en' => 'A sample post with tips for a first gym session.'],
    ],
    [
        'published_days_ago' => 20,
        'slug' => ['sr' => 'primer-praznicno-radno-vreme', 'en' => 'sample-holiday-opening-hours'],
        'title' => ['sr' => 'Primer vesti: radno vreme tokom praznika', 'en' => 'Sample post: opening hours over the holidays'],
        'excerpt' => ['sr' => 'Primer obaveštenja o prazničnom radnom vremenu.', 'en' => 'A sample holiday opening hours notice.'],
        'body' => [
            'sr' => $notice['sr'].'<p>Ovde ide obaveštenje o prazničnom radnom vremenu kada ga uprava potvrdi.</p>',
            'en' => $notice['en'].'<p>The holiday opening hours notice goes here once the management confirms it.</p>',
        ],
        'seo_title' => ['sr' => 'Primer vesti: praznično radno vreme', 'en' => 'Sample post: holiday opening hours'],
        'seo_description' => ['sr' => 'Primer obaveštenja o radnom vremenu teretane tokom praznika.', 'en' => 'A sample notice about gym opening hours over the holidays.'],
    ],
];
