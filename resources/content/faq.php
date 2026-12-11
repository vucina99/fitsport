<?php

/*
|--------------------------------------------------------------------------
| Frequently asked questions
|--------------------------------------------------------------------------
| Shown on /faq in this order, grouped by category (labels in lang/sr/ui.php
| under faq.categories). Answers are plain text; a line break starts a new line.
| Every published answer repeats a fact the site already states or the owner
| gave (owner rewrite 01.12.2026, corrections 02.12.2026: answers always say
| "teretana", never "klub"; parking; 03.12.2026: One Pass is the membership
| itself, for a month, 6 or 12 months, paid through the GoFitness app;
| 04.12.2026: FitPass is accepted at Centar only; 10.12.2026: the contract and
| the card linked to GoFitness, entry through the QR gate, freezing rules and
| the gym sizes; 11.12.2026: freezing in the GoFitness app, early cancellation).
| hidden: written but waiting for the owner to confirm the fact in `note`.
*/

return [
    // ---------- Članarina i One Pass ----------
    [
        'category' => 'clanarina',
        'question' => ['sr' => 'Šta je Fit Sport One Pass?', 'en' => 'What is Fit Sport One Pass?'],
        'answer' => ['sr' => 'Fit Sport One Pass je članarina koja važi u sve tri teretane u Pančevu. Uzimaš je na mesec, 6 ili 12 meseci. Na 6 i 12 meseci mesečna cena je niža: na 12 meseci plaćaš 40% manje svakog meseca nego kad uzimaš mesec po mesec.', 'en' => 'Fit Sport One Pass is the membership valid at all three gyms in Pančevo. You take it out for one, 6 or 12 months. With 6 or 12 months the monthly price is lower: over 12 months you pay 40% less each month than you would paying month by month.'],
    ],
    [
        'category' => 'clanarina',
        'question' => ['sr' => 'Šta dobijam uz Fit Sport One Pass?', 'en' => 'What do I get with Fit Sport One Pass?'],
        'answer' => ['sr' => 'Biraš šta ti najviše odgovara: teretanu, Tae Bo ili HIIT. Fit Sport One Pass važi u sve tri naše teretane, pa za svaki trening biraš lokaciju koja ti je tog dana najpogodnija.', 'en' => 'You choose what suits you best: the gym, Tae Bo or HIIT. Fit Sport One Pass is valid at all three of our gyms, so for every session you pick the location that is most convenient for you that day.'],
    ],
    [
        'category' => 'clanarina',
        'question' => ['sr' => 'Kako funkcioniše Fit Sport One Pass?', 'en' => 'How does Fit Sport One Pass work?'],
        'answer' => ['sr' => 'Za Fit Sport One Pass na 6 ili 12 meseci potpisuješ ugovor sa teretanom na izabrani period i povezuješ platnu karticu sa aplikacijom GoFitness. Mesečna članarina se zatim automatski naplaćuje preko aplikacije, a u teretanu ulaziš skeniranjem QR koda iz aplikacije na pametnoj kapiji.', 'en' => 'For Fit Sport One Pass for 6 or 12 months, you sign an agreement with the gym for the chosen term and link a payment card to the GoFitness app. The monthly membership fee is then charged automatically through the app, and you enter the gym by scanning the QR code from the app at the smart gate.'],
    ],
    [
        'category' => 'clanarina',
        'question' => ['sr' => 'Kako se plaća Fit Sport One Pass?', 'en' => 'How is Fit Sport One Pass paid?'],
        'answer' => ['sr' => 'Fit Sport One Pass na 6 i 12 meseci plaćaš mesečnom članarinom, koja se automatski naplaćuje preko aplikacije GoFitness sa platne kartice koju povezuješ sa aplikacijom pri potpisivanju ugovora. Na 12 meseci možeš da platiš i odjednom.', 'en' => 'Fit Sport One Pass for 6 or 12 months is paid as a monthly membership fee, charged automatically through the GoFitness app from the payment card you link to the app when you sign the agreement. For 12 months you can also pay in a single payment.'],
    ],
    [
        'category' => 'clanarina',
        'question' => ['sr' => 'Šta potpisujem kada uzmem Fit Sport One Pass na 6 ili 12 meseci?', 'en' => 'What do I sign when I take Fit Sport One Pass for 6 or 12 months?'],
        'answer' => ['sr' => 'Ugovor sa teretanom na 6 ili 12 meseci. Pri potpisivanju povezuješ platnu karticu sa aplikacijom GoFitness, a mesečna članarina se zatim svakog meseca automatski naplaćuje sa te kartice, do isteka ugovora.', 'en' => 'An agreement with the gym for 6 or 12 months. When you sign, you link a payment card to the GoFitness app, and the monthly membership fee is then charged to that card automatically every month until the agreement ends.'],
    ],
    [
        'category' => 'clanarina',
        'question' => ['sr' => 'Mogu li da zamrznem članarinu?', 'en' => 'Can I freeze my membership?'],
        'answer' => ['sr' => 'Možeš. Uz Fit Sport One Pass na 12 meseci članarinu možeš da zamrzneš do mesec dana, a uz Fit Sport One Pass na 6 meseci do dve nedelje. Zamrzavanje je moguće preko aplikacije GoFitness, na nalogu koji koristiš. Ako je u pitanju povreda, nesrećan slučaj ili druga situacija zbog koje duže vreme ne možeš da treniraš, pozovi nas kako bismo zajedno razmotrili moguće opcije.', 'en' => 'Yes. With Fit Sport One Pass for 12 months you can freeze your membership for up to one month, and with Fit Sport One Pass for 6 months for up to two weeks. You can freeze it through the GoFitness app, on the account you use. If an injury, an accident or another situation keeps you from training for a longer time, give us a call and we will look at the options together.'],
    ],
    [
        'category' => 'clanarina',
        'question' => ['sr' => 'Koliko najkraće može da traje zamrzavanje?', 'en' => 'What is the shortest possible freeze?'],
        'answer' => ['sr' => 'Najmanje 7 dana. Kraće pauze, na primer od jednog, dva ili tri dana, nisu moguće.', 'en' => 'At least 7 days. Shorter freezes, of one, two or three days for example, are not possible.'],
    ],
    [
        'category' => 'clanarina',
        'question' => ['sr' => 'Šta se dešava sa ugovorom kada zamrznem članarinu?', 'en' => 'What happens to my agreement when I freeze my membership?'],
        'answer' => ['sr' => 'Ugovor se produžava za onoliko dana koliko je članarina bila zamrznuta. Ako, na primer, zamrzneš članarinu na 10 dana, ugovor ističe 10 dana kasnije, pa ne gubiš nijedan dan treninga.', 'en' => 'Your agreement is extended by the number of days the membership was frozen. If you freeze it for 10 days, for example, the agreement ends 10 days later, so you do not lose a single day of training.'],
    ],
    [
        'category' => 'clanarina',
        'question' => ['sr' => 'Da li moram da se obavežem na duži period?', 'en' => 'Do I have to commit to a longer period?'],
        'answer' => ['sr' => 'Ne moraš. Fit Sport One Pass na mesec i dnevni trening te ne obavezuju ni na šta. Ako želiš nižu mesečnu cenu, uzimaš ga na 6 ili 12 meseci i obavezuješ se na toliko mesečnih članarina.', 'en' => 'No. Fit Sport One Pass for one month and the day pass come with no commitment. If you want a lower monthly price, you take it for 6 or 12 months and commit to that many monthly fees.'],
    ],
    [
        'category' => 'clanarina', 'note' => 'Pravilo o raskidu ugovora od vlasnika 11.12.2026.',
        'question' => ['sr' => 'Šta ako želim da raskinem ugovor pre isteka?', 'en' => 'What if I want to end my agreement early?'],
        'answer' => ['sr' => 'Fit Sport One Pass na 6 ili 12 meseci ima nižu mesečnu cenu zato što se obavezuješ na ceo period ugovora. Ako ugovor raskineš pre isteka, svaki mesec koji si već iskoristio obračunava se po standardnoj mesečnoj članarini od 5.000 dinara, pa doplaćuješ razliku. Na primer, ako si uz Fit Sport One Pass na 12 meseci platio četiri članarine od 3.000 dinara i posle četvrtog meseca odustaneš, doplaćuješ još 2.000 dinara za svaki od ta četiri meseca.', 'en' => 'Fit Sport One Pass for 6 or 12 months has a lower monthly price because you commit to the full term of the agreement. If you end the agreement early, each month you have already used is recalculated at the standard monthly price of 5,000 dinars, and you pay the difference. For example, if you have Fit Sport One Pass for 12 months, have paid four monthly fees of 3,000 dinars and cancel after the fourth month, you pay a further 2,000 dinars for each of those four months.'],
    ],
    [
        'category' => 'clanarina', 'note' => 'Cena od vlasnika 08.12.2026. Uslov (važeći indeks) potvrditi.',
        'question' => ['sr' => 'Imate li studentsku članarinu?', 'en' => 'Do you have a student membership?'],
        'answer' => ['sr' => 'Imamo. Studenti uzimaju Fit Sport One Pass na 12 meseci za 2.600 dinara mesečno, umesto 3.000. Važi u sve tri teretane, za program po izboru: teretanu, Tae Bo ili HIIT. Na recepciju ponesi važeći indeks.', 'en' => 'Yes. Students take Fit Sport One Pass for 12 months at 2,600 dinars a month instead of 3,000. It is valid at all three gyms, for one programme of your choice: the gym, Tae Bo or HIIT. Bring a valid student ID to reception.'],
    ],
    [
        'category' => 'clanarina',
        'question' => ['sr' => 'Mogu li da dođem samo na jedan trening?', 'en' => 'Can I come for just one session?'],
        'answer' => ['sr' => 'Možeš. Plaćaš dnevni trening, bez članarine i bez obaveza. Cenu dnevnog treninga i Fit Sport One Pass-a naći ćeš u cenovniku.', 'en' => 'Yes. You buy a day pass, with no membership and no commitment. You will find the prices of the day pass and of Fit Sport One Pass on the pricing page.'],
    ],
    [
        'category' => 'clanarina', 'note' => 'Način plaćanja na recepciji (gotovina, kartica) potvrditi pa dopisati.',
        'question' => ['sr' => 'Gde se plaća članarina?', 'en' => 'Where do I pay the membership?'],
        'answer' => ['sr' => 'Fit Sport One Pass na mesec i dnevni trening plaćaš na recepciji teretane. Na 6 i 12 meseci mesečne članarine se automatski naplaćuju preko aplikacije GoFitness, a 12 meseci možeš da platiš i odjednom.', 'en' => 'You pay for Fit Sport One Pass for one month and for the day pass at the gym reception. For 6 and 12 months, the monthly fees are charged automatically through the GoFitness app, and 12 months can also be paid in a single payment.'],
    ],

    // ---------- Oprema i sprave ----------
    [
        'category' => 'oprema',
        'question' => ['sr' => 'Kakvu opremu imate?', 'en' => 'What equipment do you have?'],
        'answer' => ['sr' => 'Naše teretane opremili smo spravama svetskih brendova Technogym, Nautilus, Matrix, Precor i Concept2. Imaš zonu za trening snage, kardio zonu, prostor za funkcionalni trening i salu za borilačke sportove.', 'en' => 'Our gyms are equipped with machines from leading international brands: Technogym, Nautilus, Matrix, Precor and Concept2. There is a strength area, a cardio area, space for functional training and a combat sports hall.'],
    ],
    [
        'category' => 'oprema',
        'question' => ['sr' => 'Šta ima u zoni za trening snage?', 'en' => 'What is in the strength area?'],
        'answer' => ['sr' => 'Sprave sa pločama i kablovske sprave, Smit mašine, rekovi za čučanj, benč i višenamenske klupe, šipke, ploče i bučice svih težina. Sve što je potrebno za kompletan trening gornjeg i donjeg dela tela.', 'en' => 'Plate-loaded and cable machines, Smith machines, squat racks, bench press stations and multi-purpose benches, barbells, plates and dumbbells in every weight. Everything you need for a complete upper and lower body workout.'],
    ],
    [
        'category' => 'oprema',
        'question' => ['sr' => 'Šta ima u kardio zoni?', 'en' => 'What is in the cardio area?'],
        'answer' => ['sr' => 'Trake za trčanje, bicikli, eliptični trenažeri, veslački ergometri i air bike. Kardio možeš da radiš kao zagrevanje, kao poseban trening ili za kraj treninga.', 'en' => 'Treadmills, bikes, cross-trainers, rowing machines and an air bike. Use cardio as a warm-up, as a session of its own or to finish your workout.'],
    ],
    [
        'category' => 'oprema',
        'question' => ['sr' => 'Imate li prostor za funkcionalni trening?', 'en' => 'Do you have space for functional training?'],
        'answer' => ['sr' => 'Imamo. Teretane Big Fashion i Fit Sport Centar imaju stazu sa veštačkom travom za guranje sanki, uz prepone, medicinke i džakove za boks. Teretana Fit Sport Centar ima i Synergy 360 kavez i posebnu salu za borilačke sportove.', 'en' => 'Yes. The Big Fashion and Fit Sport Centar gyms both have an artificial turf track for sled pushes, plus hurdles, medicine balls and heavy bags. The Fit Sport Centar gym also has a Synergy 360 rig and a separate combat sports hall.'],
    ],
    [
        'category' => 'oprema',
        'question' => ['sr' => 'Ko će mi pokazati kako se koriste sprave?', 'en' => 'Who will show me how to use the machines?'],
        'answer' => ['sr' => 'Naši treneri. Ako tek počinješ, pokazaće ti kako da podesiš sprave i pravilno izvodiš vežbe.', 'en' => 'Our coaches. If you are just starting out, they will show you how to set up the machines and do the exercises correctly.'],
    ],

    // ---------- Grupni treninzi i treneri ----------
    [
        'category' => 'treninzi',
        'question' => ['sr' => 'Koje grupne treninge imate?', 'en' => 'Which group classes do you run?'],
        'answer' => ['sr' => 'Tae Bo, HIIT, Hatha Yoga i Workout Yoga. Opis svakog programa i ime trenera koji ga vodi naći ćeš na stranici Treninzi.', 'en' => 'Tae Bo, HIIT, Hatha Yoga and Workout Yoga. You will find a description of each programme and the name of its coach on the training programmes page.'],
    ],
    [
        'category' => 'treninzi',
        'question' => ['sr' => 'Gde se održavaju grupni treninzi?', 'en' => 'Where do the group classes take place?'],
        'answer' => ['sr' => 'Tae Bo, HIIT i joga održavaju se u teretani Big Fashion. Uskoro ćeš u teretani Fit Sport Centar moći da se priključiš grupnim, borilačkim, kružnim i funkcionalnim treninzima.', 'en' => 'Tae Bo, HIIT and yoga take place at the Big Fashion gym. Soon you will also be able to join group, combat, circuit and functional training sessions at the Fit Sport Centar gym.'],
    ],
    [
        'category' => 'treninzi',
        'question' => ['sr' => 'Gde mogu da vidim termine treninga?', 'en' => 'Where can I see the class times?'],
        'answer' => ['sr' => 'Aktuelni raspored treninga dostupan je na sajtu, a satnica ostaje ista svake nedelje.', 'en' => 'The current class timetable is on the website, and the times stay the same every week.'],
    ],
    [
        'category' => 'treninzi',
        'question' => ['sr' => 'Da li su grupni treninzi uključeni u Fit Sport One Pass?', 'en' => 'Are group classes included in Fit Sport One Pass?'],
        'answer' => ['sr' => 'Tae Bo ili HIIT možeš da izabereš kao svoj program uz Fit Sport One Pass, na mesec, 6 ili 12 meseci. Ako želiš oba programa, svaki se plaća posebno.', 'en' => 'You can choose Tae Bo or HIIT as your Fit Sport One Pass programme, for one, 6 or 12 months. If you want both programmes, each one is paid for separately.'],
    ],
    [
        'category' => 'treninzi',
        'question' => ['sr' => 'Da li je joga uključena u Fit Sport One Pass?', 'en' => 'Is yoga included in Fit Sport One Pass?'],
        'answer' => ['sr' => 'Nije. Hatha Yoga i Workout Yoga plaćaju se po svom cenovniku.', 'en' => 'No. Hatha Yoga and Workout Yoga have their own prices.'],
    ],
    [
        'category' => 'treninzi',
        'question' => ['sr' => 'Ko vodi treninge?', 'en' => 'Who runs the classes?'],
        'answer' => ['sr' => 'Svaki program vodi naš trener. Na stranici Treninzi uz svaki program piše ime trenera, a u rasporedu i ko vodi koji termin.', 'en' => 'Each programme is run by one of our coaches. The training programmes page names the coach of every programme, and the timetable shows who runs each class.'],
    ],

    // ---------- Lokacije, parking i radno vreme ----------
    [
        'category' => 'lokacija',
        'question' => ['sr' => 'Gde se nalaze vaše teretane?', 'en' => 'Where are your gyms?'],
        // Plain text with line breaks: the answer is shown with white-space: pre-line.
        'answer' => [
            'sr' => "Imamo tri teretane u Pančevu:\nBig Fashion: TC Big Fashion, Miloša Obrenovića 12, lokal 23\nFit Sport Centar: Zmaj Jove Jovanovića 2, nekadašnji Octagon\nMisa: Novoseljanski put 37A",
            'en' => "We have three gyms in Pančevo:\nBig Fashion: Big Fashion centre, Miloša Obrenovića 12, unit 23\nFit Sport Centar: Zmaj Jove Jovanovića 2, the former Octagon\nMisa: Novoseljanski put 37A",
        ],
    ],
    [
        'category' => 'lokacija',
        'question' => ['sr' => 'Koje je radno vreme?', 'en' => 'What are the opening hours?'],
        'answer' => ['sr' => 'Svakog dana od 06:00 do 23:00, i radnim danima i vikendom. Radno vreme je isto za sve teretane u Pančevu.', 'en' => 'Every day from 06:00 to 23:00, on weekdays and at weekends. The hours are the same at all three locations.'],
    ],
    [
        'category' => 'lokacija',
        'question' => ['sr' => 'Da li teretane imaju parking?', 'en' => 'Is there parking at the gyms?'],
        'answer' => ['sr' => 'Teretane Big Fashion i Misa imaju besplatan parking ispred ulaza. Kod teretane Fit Sport Centar parking je u zoni i plaća se.', 'en' => 'The Big Fashion and Misa gyms have free parking in front of the entrance. At the Fit Sport Centar gym, parking is in a paid parking zone.'],
    ],
    [
        'category' => 'lokacija',
        'question' => ['sr' => 'Mogu li da treniram u sve tri teretane?', 'en' => 'Can I train at all three gyms?'],
        'answer' => ['sr' => 'Možeš. Jedna članarina važi u sve tri Fit Sport teretane, pa treniraš tamo gde ti tog dana najviše odgovara.', 'en' => 'Yes. One membership is valid at all three Fit Sport gyms, so you train wherever suits you best that day.'],
    ],
    [
        'category' => 'lokacija',
        'question' => ['sr' => 'Po čemu se teretane razlikuju?', 'en' => 'How are the gyms different?'],
        'answer' => ['sr' => 'Big Fashion je teretana od 1.000 m² u tržnom centru, sa besplatnim parkingom, prodavnicom suplemenata i grupnim treninzima. Fit Sport Centar ima 2.000 m², prostor za funkcionalni trening i salu za borilačke sportove sa ringom. Misa ima 1.200 m² i više od 100 sprava za trening snage i kardio, uz kardio, relaks i recovery zonu sa masažnim foteljama, kriokomorom i Normatec čizmama.', 'en' => 'Big Fashion is a 1,000 m² gym inside a shopping centre, with free parking, a supplement shop and the group classes. Fit Sport Centar has 2,000 m², space for functional training and a combat sports hall with a ring. Misa has 1,200 m² and more than 100 strength and cardio machines, plus cardio, relaxation and recovery areas with massage chairs, a cryotherapy chamber and Normatec boots.'],
    ],
    [
        'category' => 'lokacija',
        'question' => ['sr' => 'Koliko su velike vaše teretane?', 'en' => 'How big are your gyms?'],
        'answer' => ['sr' => 'Teretana Big Fashion ima 1.000 m², Fit Sport Centar 2.000 m², a teretana na Misi 1.200 m².', 'en' => 'The Big Fashion gym covers 1,000 m², Fit Sport Centar 2,000 m² and the Misa gym 1,200 m².'],
    ],
    [
        'category' => 'lokacija',
        'question' => ['sr' => 'Da li primate FitPass karticu?', 'en' => 'Do you accept FitPass cards?'],
        'answer' => ['sr' => 'FitPass kartica važi samo u teretani Fit Sport Centar. U teretanama Big Fashion i Misa ne važi. Za sve tri teretane nudimo Fit Sport One Pass, jedinstvenu članarinu koja ti omogućava da treniraš u sve tri naše teretane u Pančevu.', 'en' => 'FitPass cards are only accepted at the Fit Sport Centar gym, not at Big Fashion or Misa. For all three gyms we offer Fit Sport One Pass, a single membership that lets you train at all three of our gyms in Pančevo.'],
    ],

    // ---------- Prvi dolazak ----------
    [
        'category' => 'pocetak',
        'question' => ['sr' => 'Kako ulazim u teretanu?', 'en' => 'How do I get into the gym?'],
        'answer' => ['sr' => 'Preko aplikacije GoFitness. Na ulazu u teretanu nalazi se pametna kapija: otvoriš QR kod u aplikaciji, skeniraš ga na kapiji i kapija se otvara.', 'en' => 'Through the GoFitness app. There is a smart gate at the gym entrance: open the QR code in the app, scan it at the gate and the gate opens.'],
    ],
    [
        'category' => 'pocetak',
        'question' => ['sr' => 'Gde mogu da preuzmem aplikaciju GoFitness?', 'en' => 'Where can I download the GoFitness app?'],
        'answer' => ['sr' => 'Aplikacija GoFitness je besplatna i dostupna je na App Store-u za iPhone i na Google Play prodavnici za Android telefone. Linkove za preuzimanje naći ćeš u meniju sajta i na početnoj strani.', 'en' => 'The GoFitness app is free and available on the App Store for iPhone and on Google Play for Android phones. You will find the download links in the site menu and on the home page.'],
    ],
    [
        'category' => 'pocetak', 'note' => 'Da li je probni trening besplatan nije navedeno; ne tvrditi.',
        'question' => ['sr' => 'Da li mogu da dođem na probni trening?', 'en' => 'Can I come for a trial session?'],
        'answer' => ['sr' => 'Možeš. Javi se telefonom ili porukom i dogovorićemo termin koji ti odgovara.', 'en' => 'Yes. Call or send us a message and we will arrange a time that suits you.'],
    ],
    [
        'category' => 'pocetak',
        'question' => ['sr' => 'Kako da se upišem?', 'en' => 'How do I sign up?'],
        'answer' => ['sr' => 'Dođi na recepciju bilo koje naše teretane ili nas pozovi. Pomoći ćemo ti oko upisa i odgovoriti na sva pitanja pre nego što se odlučiš.', 'en' => 'Come to the reception of any of our gyms or give us a call. We will help you sign up and answer all your questions before you decide.'],
    ],
    [
        'category' => 'pocetak',
        'question' => ['sr' => 'Šta da ponesem na trening?', 'en' => 'What should I bring to a session?'],
        'answer' => ['sr' => 'Čistu odeću i obuću za trening. Hrana i staklene flaše su zabranjene.', 'en' => 'Clean training clothes and shoes. Food and glass bottles are not allowed.'],
    ],
    [
        'category' => 'pocetak', 'note' => 'Pravilo teretane Fit Sport Centar (octagonpancevo.rs). Potvrditi da važi za sve teretane.',
        'question' => ['sr' => 'Da li maloletni mogu da treniraju?', 'en' => 'Can under-18s train?'],
        'answer' => ['sr' => 'Mogu, ali samo uz nadzor instruktora.', 'en' => 'Yes, but only under an instructor\'s supervision.'],
    ],
    [
        'category' => 'pocetak', 'note' => 'Pravilo teretane Fit Sport Centar (octagonpancevo.rs). Potvrditi da važi za sve teretane.',
        'question' => ['sr' => 'Treba li mi lekarski pregled pre početka?', 'en' => 'Do I need a medical check before I start?'],
        'answer' => ['sr' => 'Nije obavezan, ali pre početka vežbanja preporučujemo konsultaciju sa lekarom, posebno posle duže pauze ili ako imaš zdravstvenih tegoba.', 'en' => 'It is not required, but we recommend talking to a doctor before you start, especially after a long break or if you have health issues.'],
    ],

    // ---------- Drafts: not confirmed yet ----------
    [
        'category' => 'treninzi', 'hidden' => true, 'note' => 'Vlasnik 30.11.2026: personalni trening se za sada ne prikazuje.',
        'question' => ['sr' => 'Imate li personalne trenere?', 'en' => 'Do you offer personal training?'],
        'answer' => ['sr' => 'Imamo. Personalni trening možeš da uzmeš kao pojedinačan termin ili kao mesečni paket sa tri treninga nedeljno. Cene su u cenovniku.', 'en' => 'Yes. You can book personal training as a single session or as a monthly package with three sessions a week. Prices are on the pricing page.'],
    ],
    [
        'category' => 'lokacija', 'hidden' => true,
        'note' => 'Stari FAQ kaže da se radi i praznicima, a kontakt stranica pominje samo vikend. Potvrditi praznično radno vreme.',
        'question' => ['sr' => 'Da li radite praznicima?', 'en' => 'Are you open on public holidays?'],
        'answer' => ['sr' => 'Praznično radno vreme objavljujemo u novostima pre svakog praznika.', 'en' => 'We post holiday opening hours in the news section before each holiday.'],
    ],
    [
        'category' => 'pocetak', 'hidden' => true,
        'note' => 'Potvrditi da li sve teretane imaju svlačionice, tuševe i ormariće (Fit Sport Centar ima svlačionice).',
        'question' => ['sr' => 'Imate li svlačionice i tuševe?', 'en' => 'Do you have changing rooms and showers?'],
        'answer' => ['sr' => 'Imamo svlačionice sa ormarićima i tuševima.', 'en' => 'Yes, there are changing rooms with lockers and showers.'],
    ],
];
