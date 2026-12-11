<?php

/*
|--------------------------------------------------------------------------
| Partners
|--------------------------------------------------------------------------
| Shown in file order (owner, 09.12.2026, who also supplied the logos in
| public/img/partneri): Pansport and GoFitness as large rows, then one logo
| collage of the equipment brands, Technogym first and the rest by brand
| strength. The collage text that names every brand is
| ui.partners.equipment_lead and equipment_text (owner's copy, 09.12.2026). Facts come from each brand's own site; never
| call anyone an "official partner" or "distributor".
|
| group:   'featured' (large row with text) or 'equipment' (collage tile)
| logo:    path under public/, trimmed to the mark (no transparent padding)
| surface: background behind the logo, 'dark' for light or coloured logos and
|          'light' for dark ones (collage logos on a light tile turn one dark tone)
*/

return [
    [
        'name' => 'Pansport',
        'group' => 'featured',
        'logo' => 'img/partneri/Pansport.png',
        'surface' => 'dark',
        'url' => 'https://www.pansport.rs/prodavnica/fit-sport-pancevo',
        'category' => ['sr' => 'Suplementi', 'en' => 'Supplements'],
        'description' => [
            'sr' => 'Pansport od 2001. godine snabdeva sportiste širom Srbije suplementima i opremom za trening. U ponudi su proteini, kreatin, aminokiseline i vitamini, kao i rukavice, kaiševi i šejkeri. Njihovu ponudu naći ćeš i u prodavnici u Pančevu, gde možeš da izabereš ono što ti je potrebno za trening i oporavak.',
            'en' => 'Since 2001, Pansport has supplied athletes all over Serbia with supplements and training gear. The range includes protein, creatine, amino acids and vitamins, as well as gloves, belts and shakers. You will also find their products in the shop in Pančevo, where you can pick what you need for training and recovery.',
        ],
        'benefit' => null,
    ],
    [
        'name' => 'GoFitness',
        'group' => 'featured',
        'logo' => 'img/partneri/GoFitness.png',
        'surface' => 'light',
        'url' => 'https://gofitness.app',
        'category' => ['sr' => 'Aplikacija za članarinu', 'en' => 'Membership app'],
        'description' => [
            'sr' => 'GoFitness je softver za teretane razvijen u Srbiji i prisutan na tržištu od 2016. godine. Ako izabereš Fit Sport One Pass na 6 ili 12 meseci, članarinu plaćaš mesečno putem aplikacije. Karticu povežeš samo jednom, a svaka naredna uplata ide automatski, bez odlaska na recepciju.',
            'en' => 'GoFitness is gym software developed in Serbia and on the market since 2016. If you choose the 6 or 12 month Fit Sport One Pass, you pay the membership fee monthly through the app. You link your card just once, and every payment after that goes through automatically, with no trip to the front desk.',
        ],
        'benefit' => null,
    ],
    [
        'name' => 'Technogym',
        'group' => 'equipment',
        'logo' => 'img/partneri/Technogym.png',
        'surface' => 'dark',
    ],
    [
        'name' => 'Nautilus',
        'group' => 'equipment',
        'logo' => 'img/partneri/Nautilus.png',
    ],
    [
        'name' => 'Star Trac',
        'group' => 'equipment',
        'logo' => 'img/partneri/Star-Trac.png',
    ],
    [
        'name' => 'Core Health & Fitness',
        'group' => 'equipment',
        'logo' => 'img/partneri/Core-Health-and-Fitness.png',
    ],
    [
        'name' => 'Exigo',
        'group' => 'equipment',
        'logo' => 'img/partneri/Exigo.png',
        'surface' => 'dark',
    ],
];
