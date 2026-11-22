<?php

/*
|--------------------------------------------------------------------------
| FAQ
|--------------------------------------------------------------------------
| Based on the old site's FAQ (SOURCE_AUDIT section 10), reworded. Items whose
| facts are unclear or not sourced are status = draft with an admin_note.
| Matching key for idempotent seeding: question->sr.
*/

return [
    [
        'category' => 'treninzi', 'sort_order' => 1, 'status' => 'published', 'admin_note' => 'Da li je probni trening besplatan nije navedeno; ne tvrditi.',
        'question' => ['sr' => 'Da li mogu da dođem na probni trening?', 'en' => 'Can I come for a trial session?'],
        'answer' => ['sr' => 'Možeš. Javi se telefonom ili porukom i dogovorićemo termin koji ti odgovara.', 'en' => 'Yes. Call or send us a message and we will arrange a time that suits you.'],
    ],
    [
        'category' => 'opste', 'sort_order' => 2, 'status' => 'published', 'admin_note' => null,
        'question' => ['sr' => 'Koje je radno vreme?', 'en' => 'What are the opening hours?'],
        'answer' => ['sr' => 'Sva tri kluba, Big Fashion, Nova Misa i Centar, rade svakog dana od 06:00 do 23:00, i radnim danima i vikendom.', 'en' => 'All three clubs, Big Fashion, Nova Misa and Centar, are open every day from 06:00 to 23:00, on weekdays and at weekends.'],
    ],
    [
        'category' => 'lokacija', 'sort_order' => 3, 'status' => 'published', 'admin_note' => null,
        'question' => ['sr' => 'Gde se nalazite i ima li parkinga?', 'en' => 'Where are you and is there parking?'],
        'answer' => ['sr' => 'U tržnom centru Big Fashion, Miloša Obrenovića 12, lokal 23, Pančevo. Ispred centra je besplatan parking.', 'en' => 'In the Big Fashion shopping centre, Miloša Obrenovića 12, unit 23, Pančevo. There is free parking in front of the centre.'],
    ],
    [
        'category' => 'clanarina', 'sort_order' => 4, 'status' => 'published', 'admin_note' => 'Plaćanje samo gotovinom potvrditi pre lansiranja.',
        'question' => ['sr' => 'Kako se plaća članarina?', 'en' => 'How do I pay for a membership?'],
        'answer' => ['sr' => 'Članarina se trenutno plaća samo gotovinom. Plaćanje karticom za sada nije moguće.', 'en' => 'Memberships are currently paid in cash only. Card payment is not available at the moment.'],
    ],
    [
        'category' => 'clanarina', 'sort_order' => 5, 'status' => 'published', 'admin_note' => null,
        'question' => ['sr' => 'Da li moram da potpišem ugovor?', 'en' => 'Do I have to sign a contract?'],
        'answer' => ['sr' => 'Ne. Članarine su bez ugovora, biraš mesečnu članarinu, dnevni termin ili paket termina.', 'en' => 'No. Memberships have no contract: choose a monthly membership, a day pass or a visit pack.'],
    ],
    [
        'category' => 'treninzi', 'sort_order' => 6, 'status' => 'published', 'admin_note' => null,
        'question' => ['sr' => 'Imate li personalne trenere?', 'en' => 'Do you offer personal training?'],
        'answer' => ['sr' => 'Imamo. Personalni trening možeš da uzmeš kao pojedinačan termin ili kao mesečni paket sa tri treninga nedeljno. Cene su u cenovniku.', 'en' => 'Yes. You can book personal training as a single session or as a monthly package with three sessions a week. Prices are on the pricing page.'],
    ],
    [
        'category' => 'opste', 'sort_order' => 7, 'status' => 'published', 'admin_note' => null,
        'question' => ['sr' => 'Kakvu opremu imate?', 'en' => 'What equipment do you have?'],
        'answer' => ['sr' => 'Technogym opremu, sa zonom za trening snage, kardio delom i zonom za funkcionalni trening.', 'en' => 'Technogym equipment, with a strength area, a cardio section and a functional training zone.'],
    ],
    [
        'category' => 'clanarina', 'sort_order' => 8, 'status' => 'draft',
        'admin_note' => 'Stari sajt kaže da je zamrzavanje moguće po dogovoru. Potvrditi pravila (najduže trajanje, najava) pre objave.',
        'question' => ['sr' => 'Mogu li da zamrznem članarinu?', 'en' => 'Can I freeze my membership?'],
        'answer' => ['sr' => 'Javi nam se i dogovorićemo rešenje koje odgovara tvojoj situaciji.', 'en' => 'Get in touch and we will agree on a solution that fits your situation.'],
    ],
    [
        'category' => 'opste', 'sort_order' => 9, 'status' => 'draft',
        'admin_note' => 'Stari FAQ kaže da se radi i praznicima, a kontakt stranica pominje samo vikend. Potvrditi praznično radno vreme.',
        'question' => ['sr' => 'Da li radite praznicima?', 'en' => 'Are you open on public holidays?'],
        'answer' => ['sr' => 'Praznično radno vreme objavljujemo u novostima pre svakog praznika.', 'en' => 'We post holiday opening hours in the news section before each holiday.'],
    ],
    [
        'category' => 'treninzi', 'sort_order' => 10, 'status' => 'draft',
        'admin_note' => 'Nije sa starog sajta. Potvrditi pravila kluba (peškir, garderoba, ormarići) pre objave.',
        'question' => ['sr' => 'Šta da ponesem na prvi trening?', 'en' => 'What should I bring to my first session?'],
        'answer' => ['sr' => 'Čiste patike za salu, peškir i flašicu vode.', 'en' => 'Clean indoor trainers, a towel and a bottle of water.'],
    ],
];
