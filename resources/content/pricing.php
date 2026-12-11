<?php

/*
|--------------------------------------------------------------------------
| Price list (RSD)
|--------------------------------------------------------------------------
| Network price list, given by the owner on 30.11.2026: the same at every
| club. One Pass is the membership itself (owner, 03.12.2026): it is valid at
| all three gyms and you take it for a month, 6 or 12 months; the 6 and 12
| month instalments are taken automatically through the GoFitness app, and 12
| months can also be paid at once. It covers one programme of your choice
| (gym, Tae Bo or HIIT); yoga keeps its own price. Group classes only run at
| Big Fashion, so their prices only exist there; Misa and Centar show the
| group heading with a note instead (group_notes, owner, 04.12.2026).
| Personal training is off the site for now (owner, 30.11.2026). Students get
| the 12 month One Pass for 2.600 a month (owner, 08.12.2026); it has its own
| category so the One Pass savings are still worked out on the regular plans.
|
| Order = order on the page. commitment_months: number of monthly instalments
| the member commits to. with_one_pass: a group class that One Pass covers, so
| the list shows its One Pass rates next to the monthly price. note: where the
| price comes from (never shown). confirmed: clubs that are not verified yet
| whose prices the owner did confirm, so they show as real prices (Misa, owner,
| 04.12.2026).
*/

$ownerNote = 'Cenu dao vlasnik 30.11.2026.';
$oneProgramme = ['sr' => 'Program po izboru: teretana, Tae Bo ili HIIT.', 'en' => 'One programme of your choice: the gym, Tae Bo or HIIT.'];

// One membership, valid at all three gyms.
$membership = [
    [
        'category' => 'one-pass', 'price' => 3000, 'unit' => 'month', 'commitment_months' => 12, 'is_featured' => true,
        'name' => ['sr' => 'One Pass, 12 meseci', 'en' => 'One Pass, 12 months'],
        'description' => ['sr' => $oneProgramme['sr'].' Članarina od 3.000 dinara automatski se naplaćuje svakog meseca preko aplikacije GoFitness.', 'en' => $oneProgramme['en'].' The monthly fee of 3,000 dinars is charged automatically every month through the GoFitness app.'],
        'conditions' => ['sr' => 'Obaveza na 12 mesečnih uplata. Važi u sve tri teretane i za određene grupne treninge.', 'en' => 'A commitment of 12 monthly payments. Valid at all three gyms and for selected group classes.'],
        'note' => $ownerNote,
    ],
    [
        'category' => 'one-pass', 'price' => 3600, 'unit' => 'month', 'commitment_months' => 6, 'is_featured' => false,
        'name' => ['sr' => 'One Pass, 6 meseci', 'en' => 'One Pass, 6 months'],
        'description' => ['sr' => $oneProgramme['sr'].' Članarina od 3.600 dinara automatski se naplaćuje svakog meseca preko aplikacije GoFitness.', 'en' => $oneProgramme['en'].' The monthly fee of 3,600 dinars is charged automatically every month through the GoFitness app.'],
        'conditions' => ['sr' => 'Obaveza na 6 mesečnih uplata. Važi u sve tri teretane i za određene grupne treninge.', 'en' => 'A commitment of 6 monthly payments. Valid at all three gyms and for selected group classes.'],
        'note' => $ownerNote,
    ],
    [
        'category' => 'one-pass', 'price' => 5000, 'unit' => 'month', 'commitment_months' => null, 'is_featured' => false,
        'name' => ['sr' => 'One Pass, 1 mesec', 'en' => 'One Pass, 1 month'],
        'description' => ['sr' => 'Jedan mesec teretane, bez obaveze za sledeći. Tae Bo i HIIT na mesec plaćaju se po ceni grupnih treninga.', 'en' => 'One month of gym access, with no commitment for the following month. Tae Bo and HIIT by the month are paid at the group class price.'],
        'conditions' => ['sr' => 'Važi u sve tri teretane.', 'en' => 'Valid at all three gyms.'],
        'note' => $ownerNote,
    ],
    [
        'category' => 'one-pass', 'price' => 33000, 'unit' => 'year', 'commitment_months' => null, 'is_featured' => false,
        'name' => ['sr' => 'One Pass, godišnja uplata u celosti', 'en' => 'One Pass, full annual payment'],
        'description' => ['sr' => 'Cela godina za program po izboru (teretana, Tae Bo ili HIIT), plaćena jednom uplatom.', 'en' => 'A full year of one programme of your choice (gym, Tae Bo or HIIT), paid in a single payment.'],
        'conditions' => ['sr' => 'Važi u sve tri teretane. Joga nije uključena.', 'en' => 'Valid at all three gyms. Yoga is not included.'],
        'note' => $ownerNote,
    ],
    [
        'category' => 'dnevni', 'price' => 700, 'unit' => 'day', 'commitment_months' => null, 'is_featured' => false,
        'name' => ['sr' => 'Dnevni trening', 'en' => 'Day pass'],
        'description' => ['sr' => 'Jedan dolazak, bez vremenskog ograničenja tog dana.', 'en' => 'One visit, with no time limit on that day.'],
        'conditions' => null,
        'note' => $ownerNote,
    ],
    // Last in the list so the home price card (first five plans) stays the same; the
    // category puts it under its own heading on the price list.
    [
        'category' => 'studenti', 'price' => 2600, 'unit' => 'month', 'commitment_months' => 12, 'is_featured' => false,
        'name' => ['sr' => 'Studentski One Pass, 12 meseci', 'en' => 'Student One Pass, 12 months'],
        'description' => ['sr' => $oneProgramme['sr'].' Članarina od 2.600 dinara automatski se naplaćuje svakog meseca preko aplikacije GoFitness.', 'en' => $oneProgramme['en'].' The monthly fee of 2,600 dinars is charged automatically every month through the GoFitness app.'],
        'conditions' => ['sr' => 'Obaveza na 12 mesečnih uplata. Za studente, uz važeći indeks. Važi u sve tri teretane.', 'en' => 'A commitment of 12 monthly payments. For students with a valid student ID. Valid at all three gyms.'],
        'note' => 'Cenu dao vlasnik 08.12.2026. Uslov (važeći indeks) i naplatu preko GoFitness potvrditi.',
    ],
];

// Group classes, which only run at Big Fashion.
$group = [
    [
        'category' => 'grupni', 'price' => 4000, 'unit' => 'month', 'commitment_months' => null, 'is_featured' => false, 'with_one_pass' => true,
        'name' => ['sr' => 'Tae Bo', 'en' => 'Tae Bo'],
        'description' => ['sr' => 'Udarci iz boksa i borilačkih veština uz ritam aerobika.', 'en' => 'Boxing and martial arts strikes set to an aerobics rhythm.'],
        'conditions' => null,
        'note' => $ownerNote,
    ],
    [
        'category' => 'grupni', 'price' => 4000, 'unit' => 'month', 'commitment_months' => null, 'is_featured' => false, 'with_one_pass' => true,
        'name' => ['sr' => 'HIIT', 'en' => 'HIIT'],
        'description' => ['sr' => 'Kratki intervali punog napora sa kratkim pauzama.', 'en' => 'Short bursts of hard effort with brief recovery.'],
        'conditions' => null,
        'note' => $ownerNote,
    ],
    [
        'category' => 'grupni', 'price' => 4000, 'unit' => 'month', 'commitment_months' => null, 'is_featured' => false,
        'name' => ['sr' => 'Hatha Yoga', 'en' => 'Hatha Yoga'],
        'description' => ['sr' => 'Miran čas položaja i disanja, sa zadržavanjem u svakom položaju.', 'en' => 'A calm class of postures and breathing, holding each posture for a while.'],
        'conditions' => ['sr' => 'Joga nije deo Fit Sport One Pass ponude.', 'en' => 'Yoga is not part of the Fit Sport One Pass offer.'],
        'note' => $ownerNote,
    ],
    [
        'category' => 'grupni', 'price' => 4000, 'unit' => 'month', 'commitment_months' => null, 'is_featured' => false,
        'name' => ['sr' => 'Workout Yoga', 'en' => 'Workout Yoga'],
        'description' => ['sr' => 'Dinamičnija joga, sa više rada na snazi i izdržljivosti.', 'en' => 'A more dynamic yoga class with more work on strength and endurance.'],
        'conditions' => ['sr' => 'Joga nije deo Fit Sport One Pass ponude.', 'en' => 'Yoga is not part of the Fit Sport One Pass offer.'],
        'note' => $ownerNote,
    ],
    [
        'category' => 'grupni', 'price' => 5500, 'unit' => 'month', 'commitment_months' => null, 'is_featured' => false,
        'name' => ['sr' => 'Hatha Yoga i Workout Yoga', 'en' => 'Hatha Yoga and Workout Yoga'],
        'description' => ['sr' => 'Obe joge: miran čas položaja i disanja i dinamičnija joga sa više rada na snazi.', 'en' => 'Both yoga classes: a calm class of postures and breathing, and a more dynamic one with more work on strength.'],
        'conditions' => ['sr' => 'Joga nije deo Fit Sport One Pass ponude.', 'en' => 'Yoga is not part of the Fit Sport One Pass offer.'],
        'note' => $ownerNote,
    ],
];

return [

    'categories' => [
        ['slug' => 'one-pass', 'name' => ['sr' => 'One Pass', 'en' => 'One Pass'], 'description' => null],
        ['slug' => 'studenti', 'name' => ['sr' => 'Za studente', 'en' => 'For students'], 'description' => null],
        ['slug' => 'dnevni', 'name' => ['sr' => 'Bez članarine', 'en' => 'No membership'], 'description' => ['sr' => 'Za jedan dolazak', 'en' => 'For a single visit']],
        ['slug' => 'grupni', 'name' => ['sr' => 'Grupni programi', 'en' => 'Group classes'], 'description' => ['sr' => 'Treninzi u grupi sa trenerom', 'en' => 'Coached group sessions']],
    ],

    'plans' => [

        // Big Fashion: the memberships plus the group classes, which only run here (owner, 30.11.2026).
        'big-fashion-pancevo' => [
            ...$membership,
            ...$group,
        ],

        // Nova Misa: not verified yet, but its prices are confirmed (see 'confirmed' below).
        'nova-misa-pancevo' => [
            ...$membership,
        ],

        // Centar, formerly Octagon.
        'centar-pancevo' => [
            ...$membership,
        ],

    ],

    // Not verified yet, but the owner confirmed the prices are the same as at Big Fashion (04.12.2026).
    'confirmed' => ['nova-misa-pancevo'],

    // A note under a price group heading on one gym's list (owner, 04.12.2026). The heading is
    // shown even when the gym has no plans in that group, so the note says why. FitPass is
    // only accepted at Centar (owner, 04.12.2026). kind: info (default) is a plain note;
    // fitpass and fitpass-no show as a FitPass card with a tick or a cross.
    'group_notes' => [
        'big-fashion-pancevo' => [
            'dnevni' => ['sr' => 'FitPass kartica ne važi u teretani Big Fashion.', 'en' => 'FitPass cards are not accepted at the Big Fashion gym.', 'kind' => 'fitpass-no'],
        ],
        'nova-misa-pancevo' => [
            'dnevni' => ['sr' => 'FitPass kartica ne važi u teretani Misa.', 'en' => 'FitPass cards are not accepted at the Misa gym.', 'kind' => 'fitpass-no'],
            'grupni' => ['sr' => 'U teretani Misa nema grupnih treninga. Grupni treninzi održavaju se u teretanama Big Fashion i Centar.', 'en' => 'There are no group classes at the Misa gym. Group classes are held at the Big Fashion and Centar gyms.'],
        ],
        'centar-pancevo' => [
            'dnevni' => ['sr' => 'FitPass kartica važi u teretani Centar.', 'en' => 'FitPass cards are accepted at the Centar gym.', 'kind' => 'fitpass'],
            'grupni' => ['sr' => 'Grupni treninzi u teretani Centar stižu uskoro.', 'en' => 'Group classes at the Centar gym are coming soon.'],
        ],
    ],

];
