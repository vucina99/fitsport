<?php

/*
|--------------------------------------------------------------------------
| Centar photos (formerly Octagon)
|--------------------------------------------------------------------------
| Files in public/img/octagon, re-encoded from the full-size originals on
| octagonpancevo.rs (Fit Sport took over Octagon; owner, 22.11.2026).
| public/img/octagon/sources.json maps each file to its original URL and
| the caption used on the old site. Loaded by CentarMediaSeeder.
|
| Left out on purpose: shots with a large Octagon logo (floor of the ring,
| reception, watermarked class photos), class photos that show identifiable
| members, the night exterior and duplicates of the same frame.
|
| gallery: file key => alt text, in display order (the location page shows
| the first eight). hero: the wide gym shot used as the Centar hero.
*/

return [

    // Our own photos: no credit line under them (owner, 22.11.2026).
    'credit' => null,

    'hero' => 'centar-sprave-za-snagu',

    'gallery' => [
        'centar-sprave-za-snagu' => ['sr' => 'Sala sa spravama za snagu i osvetljenim zelenim stubovima', 'en' => 'Gym floor with strength machines and lit green pillars'],
        'centar-synergy-360' => ['sr' => 'Synergy 360 kavez za kružni trening', 'en' => 'Synergy 360 rig for circuit training'],
        'centar-ring' => ['sr' => 'Ring sa mrežom u sali za borilačke sportove', 'en' => 'Fenced ring in the combat sports hall'],
        'centar-kardio-zona' => ['sr' => 'Kardio zona sa trakama za trčanje i eliptičnim trenažerima', 'en' => 'Cardio area with treadmills and cross-trainers'],
        'centar-dzakovi' => ['sr' => 'Džakovi za boks u sali za borilačke sportove', 'en' => 'Heavy bags in the combat sports hall'],
        'centar-benc-klupe' => ['sr' => 'Klupe za benč sa šipkama i tegovima', 'en' => 'Bench press stations with barbells and plates'],
        'centar-kettlebell' => ['sr' => 'Crveni kettlebell-i poređani na podu', 'en' => 'Red kettlebells lined up on the floor'],
        'centar-svlacionica' => ['sr' => 'Svlačionica sa ormarićima, klupom i tuševima', 'en' => 'Changing room with lockers, a bench and showers'],
        'centar-sprave-red' => ['sr' => 'Red sprava za snagu između zelenih stubova', 'en' => 'A row of strength machines between green pillars'],
        'centar-bucice' => ['sr' => 'Bučice poređane na stalku', 'en' => 'Dumbbells lined up on a rack'],
        'centar-kablovska-sprava' => ['sr' => 'Kablovska sprava sa više stanica i klupa', 'en' => 'Multi-station cable machine and a bench'],
        'centar-sanke' => ['sr' => 'Sanke za guranje na plavoj stazi', 'en' => 'Push sled on a blue track'],
        'centar-funkcionalna-zona' => ['sr' => 'Synergy 360 kavez pored kardio sprava', 'en' => 'Synergy 360 rig next to the cardio machines'],
        'centar-trake-za-trcanje' => ['sr' => 'Red traka za trčanje', 'en' => 'A row of treadmills'],
        'centar-sala-za-borilacke-sportove' => ['sr' => 'Sala za borilačke sportove sa džakovima i strunjačama', 'en' => 'Combat sports hall with heavy bags and mats'],
        'centar-stalak-bucice' => ['sr' => 'Stalci sa bučicama ispred ogledala', 'en' => 'Dumbbell racks in front of a mirror'],
        'centar-stalak-tegovi' => ['sr' => 'Stalak sa tegovima i klupe za vežbanje', 'en' => 'Plate rack and training benches'],
        'centar-smit-masina' => ['sr' => 'Smit mašina ispred ogledala', 'en' => 'Smith machine in front of a mirror'],
        'centar-smit-i-stalak' => ['sr' => 'Smit mašina i stalak za čučanj sa tegovima', 'en' => 'Smith machine and a squat rack with plates'],
        'centar-kablovske-stanice' => ['sr' => 'Kablovske sprave u teretani', 'en' => 'Cable stations on the gym floor'],
        'centar-veslac-i-staza' => ['sr' => 'Veslački ergometar, bicikl i staza za sanke', 'en' => 'Rowing machine, bike and sled track'],
        'centar-sprave-uz-prozore' => ['sr' => 'Sprave za snagu duž prozora sale', 'en' => 'Strength machines along the gym windows'],
        'centar-kardio-sprave' => ['sr' => 'Kardio sprave poređane uz zelene stubove', 'en' => 'Cardio machines lined up by the green pillars'],
        'centar-svlacionica-ormarici' => ['sr' => 'Svlačionica sa zelenim ormarićima', 'en' => 'Changing room with green lockers'],
    ],

    // trainer slug => file key
    'trainers' => [
        'ognjen-dragojerac' => 'trener-ognjen-dragojerac',
        'biljana-regoje' => 'trener-biljana-regoje',
        'ivan-tanasic' => 'trener-ivan-tanasic',
    ],

];
