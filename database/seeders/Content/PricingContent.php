<?php

/*
|--------------------------------------------------------------------------
| Price categories and plans (RSD)
|--------------------------------------------------------------------------
| Big Fashion: exactly as listed on fitsport.co.rs/cenovnik on 21.11.2026,
| all flagged needs_confirmation until the owner confirms current prices.
| Nova Misa and Centar: DEMO prices (is_demo = true), not real offers.
| confirmation_note is internal (admin only).
*/

$sourceNote = 'Cena sa fitsport.co.rs/cenovnik (21.11.2026). Potvrditi da je aktuelna i da je plaćanje i dalje samo gotovinom.';
$demoNote = 'DEMO cena, nije stvarna ponuda. Zameniti ili obrisati pre objave lokacije.';

return [

    'categories' => [
        ['slug' => 'clanarine', 'sort_order' => 1, 'name' => ['sr' => 'Članarine', 'en' => 'Memberships'], 'description' => ['sr' => 'Pristup teretani', 'en' => 'Gym access']],
        ['slug' => 'personalni', 'sort_order' => 2, 'name' => ['sr' => 'Personalni treninzi', 'en' => 'Personal training'], 'description' => ['sr' => 'Trening jedan na jedan sa trenerom', 'en' => 'One-to-one sessions with a coach']],
        ['slug' => 'grupni', 'sort_order' => 3, 'name' => ['sr' => 'Grupni programi', 'en' => 'Group classes'], 'description' => ['sr' => 'Treninzi u grupi sa trenerom', 'en' => 'Coached group sessions']],
        ['slug' => 'kombinovani', 'sort_order' => 4, 'name' => ['sr' => 'Kombinovani paketi', 'en' => 'Combined packages'], 'description' => ['sr' => 'Grupni program i pristup teretani', 'en' => 'Group classes plus gym access']],
    ],

    'plans' => [

        // Big Fashion (sourced, pending owner confirmation)
        'big-fashion-pancevo' => [
            [
                'category' => 'clanarine', 'sort_order' => 1, 'price' => 5000, 'unit' => 'month', 'is_featured' => true,
                'name' => ['sr' => 'Mesečna članarina', 'en' => 'Monthly membership'],
                'description' => ['sr' => 'Neograničeno korišćenje kluba tokom celog meseca, bez vremenskog ograničenja.', 'en' => 'Unlimited use of the club for the whole month, with no time restrictions.'],
                'conditions' => null,
                'confirmation_note' => $sourceNote,
            ],
            [
                'category' => 'clanarine', 'sort_order' => 2, 'price' => 700, 'unit' => 'day', 'is_featured' => false,
                'name' => ['sr' => 'Dnevni termin', 'en' => 'Day pass'],
                'description' => ['sr' => 'Jedan dolazak, bez vremenskog ograničenja tog dana.', 'en' => 'One visit, with no time limit on that day.'],
                'conditions' => null,
                'confirmation_note' => $sourceNote,
            ],
            [
                'category' => 'clanarine', 'sort_order' => 3, 'price' => 5000, 'unit' => 'package', 'is_featured' => false,
                'name' => ['sr' => 'Komplet 12 termina', 'en' => '12-visit pack'],
                'description' => ['sr' => 'Dvanaest dolazaka, bez vremenskog ograničenja po dolasku.', 'en' => 'Twelve visits, with no time limit per visit.'],
                'conditions' => ['sr' => 'Prema postojećem cenovniku, termini se koriste tokom kalendarske godine.', 'en' => 'According to the current price list, visits can be used within the calendar year.'],
                'confirmation_note' => 'Nejasno: važi li paket do 31. decembra bez obzira na datum kupovine, ili 12 meseci od kupovine? '.$sourceNote,
            ],
            [
                'category' => 'clanarine', 'sort_order' => 4, 'price' => 4500, 'unit' => 'month', 'is_featured' => false,
                'name' => ['sr' => 'Prepodnevni termin', 'en' => 'Morning pass'],
                'description' => ['sr' => 'Pristup klubu svakog dana od 07:00 do 16:00.', 'en' => 'Club access every day from 07:00 to 16:00.'],
                'conditions' => null,
                'confirmation_note' => $sourceNote,
            ],
            [
                'category' => 'personalni', 'sort_order' => 5, 'price' => 1500, 'unit' => 'session', 'is_featured' => false,
                'name' => ['sr' => 'Personalni trening, jedan termin', 'en' => 'Personal training, single session'],
                'description' => ['sr' => 'Jedan trening uz stalno prisustvo i pomoć trenera.', 'en' => 'One session with your coach present and assisting throughout.'],
                'conditions' => null,
                'confirmation_note' => $sourceNote,
            ],
            [
                'category' => 'personalni', 'sort_order' => 6, 'price' => 15000, 'unit' => 'month', 'is_featured' => false,
                'name' => ['sr' => 'Personalni trening, mesečni paket', 'en' => 'Personal training, monthly package'],
                'description' => ['sr' => 'Tri treninga nedeljno sa trenerom tokom celog meseca.', 'en' => 'Three coached sessions a week for the whole month.'],
                'conditions' => ['sr' => 'Oko 12 treninga mesečno.', 'en' => 'Around 12 sessions a month.'],
                'confirmation_note' => 'Izvor navodi 3 puta nedeljno, oko 12 treninga. '.$sourceNote,
            ],
            [
                'category' => 'grupni', 'sort_order' => 7, 'price' => 4000, 'unit' => 'month', 'is_featured' => false,
                'name' => ['sr' => 'Grupni programi (HIIT, Pilates, Yoga, Tae Bo)', 'en' => 'Group classes (HIIT, Pilates, Yoga, Tae Bo)'],
                'description' => ['sr' => 'Mesečni paket grupnih treninga za izabrani program.', 'en' => 'A monthly pass for the group programme of your choice.'],
                'conditions' => ['sr' => 'Prema postojećem cenovniku: 12 grupnih treninga mesečno.', 'en' => 'According to the current price list: 12 group sessions a month.'],
                'confirmation_note' => 'Potvrditi period i broj treninga po paketu, kao i da li se Pilates i Yoga i dalje održavaju. '.$sourceNote,
            ],
            [
                'category' => 'kombinovani', 'sort_order' => 8, 'price' => 5000, 'unit' => 'month', 'is_featured' => false,
                'name' => ['sr' => 'Grupni program i članarina', 'en' => 'Group class and membership'],
                'description' => ['sr' => 'Jedan grupni program po izboru (HIIT, Pilates, Yoga ili Tae Bo) i neograničeno korišćenje kluba tokom meseca.', 'en' => 'One group programme of your choice (HIIT, Pilates, Yoga or Tae Bo) and unlimited use of the club for the month.'],
                'conditions' => null,
                'confirmation_note' => 'Cena je ista kao mesečna članarina. Potvrditi da li je grupni program uključen bez doplate i da li "jedan grupni trening po izboru" znači jedan program za ceo mesec. '.$sourceNote,
            ],
        ],

        // Nova Misa (sample prices, is_demo until the club is verified)
        'nova-misa-pancevo' => [
            ['category' => 'clanarine', 'sort_order' => 1, 'price' => 4800, 'unit' => 'month', 'is_featured' => true,
                'name' => ['sr' => 'Mesečna članarina', 'en' => 'Monthly membership'],
                'description' => ['sr' => 'Pristup studiju u celom radnom vremenu.', 'en' => 'Studio access during all opening hours.'],
                'conditions' => null, 'confirmation_note' => $demoNote],
            ['category' => 'clanarine', 'sort_order' => 2, 'price' => 4000, 'unit' => 'month', 'is_featured' => false,
                'name' => ['sr' => 'Jutarnja članarina', 'en' => 'Morning membership'],
                'description' => ['sr' => 'Pristup radnim danima od 07:00 do 13:00.', 'en' => 'Access on weekdays from 07:00 to 13:00.'],
                'conditions' => null, 'confirmation_note' => $demoNote],
            ['category' => 'clanarine', 'sort_order' => 3, 'price' => 3600, 'unit' => 'package', 'is_featured' => false,
                'name' => ['sr' => 'Paket 8 termina', 'en' => '8-visit pack'],
                'description' => ['sr' => 'Osam dolazaka za one koji treniraju dva puta nedeljno.', 'en' => 'Eight visits for people who train twice a week.'],
                'conditions' => ['sr' => 'Važi dva meseca od kupovine.', 'en' => 'Valid for two months from purchase.'], 'confirmation_note' => $demoNote],
            ['category' => 'grupni', 'sort_order' => 4, 'price' => 4200, 'unit' => 'month', 'is_featured' => false,
                'name' => ['sr' => 'Funkcionalni trening u maloj grupi', 'en' => 'Small-group functional training'],
                'description' => ['sr' => 'Tri treninga nedeljno u grupi do osam ljudi.', 'en' => 'Three sessions a week in a group of up to eight.'],
                'conditions' => null, 'confirmation_note' => $demoNote],
            ['category' => 'grupni', 'sort_order' => 5, 'price' => 3500, 'unit' => 'month', 'is_featured' => false,
                'name' => ['sr' => 'Mobilnost', 'en' => 'Mobility'],
                'description' => ['sr' => 'Dva treninga nedeljno za pokretljivost i stabilnost.', 'en' => 'Two sessions a week for mobility and stability.'],
                'conditions' => null, 'confirmation_note' => $demoNote],
            ['category' => 'personalni', 'sort_order' => 6, 'price' => 1600, 'unit' => 'session', 'is_featured' => false,
                'name' => ['sr' => 'Personalni trening', 'en' => 'Personal training'],
                'description' => ['sr' => 'Jedan trening jedan na jedan sa trenerom.', 'en' => 'One one-to-one session with a coach.'],
                'conditions' => null, 'confirmation_note' => $demoNote],
        ],

        // Centar, formerly Octagon (sample prices, is_demo until the club is verified)
        'centar-pancevo' => [
            ['category' => 'clanarine', 'sort_order' => 1, 'price' => 5200, 'unit' => 'month', 'is_featured' => true,
                'name' => ['sr' => 'Mesečna članarina', 'en' => 'Monthly membership'],
                'description' => ['sr' => 'Pristup sali u celom radnom vremenu, uključujući kasne termine.', 'en' => 'Gym access during all opening hours, including late evenings.'],
                'conditions' => null, 'confirmation_note' => $demoNote],
            ['category' => 'clanarine', 'sort_order' => 2, 'price' => 750, 'unit' => 'day', 'is_featured' => false,
                'name' => ['sr' => 'Dnevni termin', 'en' => 'Day pass'],
                'description' => ['sr' => 'Jedan dolazak u toku dana.', 'en' => 'One visit during the day.'],
                'conditions' => null, 'confirmation_note' => $demoNote],
            ['category' => 'clanarine', 'sort_order' => 3, 'price' => 4300, 'unit' => 'month', 'is_featured' => false,
                'name' => ['sr' => 'Studentska članarina', 'en' => 'Student membership'],
                'description' => ['sr' => 'Mesečna članarina za studente i učenike.', 'en' => 'Monthly membership for students.'],
                'conditions' => ['sr' => 'Uz važeću studentsku ili đačku ispravu.', 'en' => 'With a valid student card.'], 'confirmation_note' => $demoNote],
            ['category' => 'grupni', 'sort_order' => 4, 'price' => 4200, 'unit' => 'month', 'is_featured' => false,
                'name' => ['sr' => 'Kondicioni trening', 'en' => 'Conditioning classes'],
                'description' => ['sr' => 'Tri kratka i intenzivna grupna treninga nedeljno.', 'en' => 'Three short, intense group sessions a week.'],
                'conditions' => null, 'confirmation_note' => $demoNote],
            ['category' => 'kombinovani', 'sort_order' => 5, 'price' => 6000, 'unit' => 'month', 'is_featured' => false,
                'name' => ['sr' => 'Snaga i kondicija', 'en' => 'Strength and conditioning'],
                'description' => ['sr' => 'Mesečna članarina i kondicioni treninzi u jednom paketu.', 'en' => 'Monthly membership plus conditioning classes in one package.'],
                'conditions' => null, 'confirmation_note' => $demoNote],
            ['category' => 'personalni', 'sort_order' => 6, 'price' => 1700, 'unit' => 'session', 'is_featured' => false,
                'name' => ['sr' => 'Personalni trening', 'en' => 'Personal training'],
                'description' => ['sr' => 'Jedan trening jedan na jedan, sa planom za snagu.', 'en' => 'One one-to-one session with a strength plan.'],
                'conditions' => null, 'confirmation_note' => $demoNote],
        ],

    ],

];
