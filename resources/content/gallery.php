<?php

/*
|--------------------------------------------------------------------------
| Club photos
|--------------------------------------------------------------------------
| The gallery page and the club pages read their photos from here: per club,
| the folder in public/, the hero photo (on the club cards and next to the
| club text on its page) and the gallery in display order (file name without
| .webp => alt text). Photos of the same part of the club sit next to each
| other, the way you walk through it.
|
| File names describe the photo in Serbian, after the club ("centar-red-traka-
| za-trcanje"): Google reads them as a hint about the image (renamed 11.12.2026).
|
| To add a photo: put the .webp in the folder, list it here, then run
| `php artisan fitsport:photo-sizes` once. It writes the small copies the
| grid loads (sm/ 480 px, md/ 960 px); the full photo only loads in the
| lightbox. Our own photos: no credit line under them.
*/

return [

    // Owner, 01.12.2026: the club's own photos. Hero: owner, 03.12.2026.
    'big-fashion-pancevo' => [
        'folder' => 'img/big',
        'hero' => 'big-fashion-kablovske-stanice-i-klupe-u-sali',
        'photos' => [
            // The whole floor
            'big-fashion-sala-sa-spravama-za-snagu-i-dugim-linijama-svetla' => ['sr' => 'Sala sa spravama za snagu i dugim linijama svetla', 'en' => 'The gym floor with strength machines and long light strips'],
            'big-fashion-kablovske-stanice-i-klupe-u-sali' => ['sr' => 'Kablovske stanice i klupe u sali', 'en' => 'Cable stations and benches on the gym floor'],
            'big-fashion-red-klupa-i-sprava-za-snagu-duz-sale' => ['sr' => 'Red klupa i sprava za snagu duž sale', 'en' => 'A row of benches and strength machines along the gym'],
            'big-fashion-kablovske-sprave-i-klupe-na-drvenom-podu' => ['sr' => 'Kablovske sprave i klupe na drvenom podu', 'en' => 'Cable machines and benches on a wooden floor'],

            // Plate-loaded machines
            'big-fashion-zute-sprave-sa-plocama-u-zoni-za-snagu' => ['sr' => 'Žute sprave sa pločama u zoni za snagu', 'en' => 'Yellow plate-loaded machines in the strength area'],
            'big-fashion-sprave-sa-plocama-i-klupa-u-zoni-za-snagu' => ['sr' => 'Sprave sa pločama i klupa u zoni za snagu', 'en' => 'Plate-loaded machines and a bench in the strength area'],
            'big-fashion-red-zutih-sprava-sa-plocama' => ['sr' => 'Red žutih sprava sa pločama', 'en' => 'A row of yellow plate-loaded machines'],
            'big-fashion-sprava-za-veslanje-t-sipkom' => ['sr' => 'Sprava za veslanje T-šipkom', 'en' => 'T-bar row machine'],
            'big-fashion-sprave-sa-plocama-za-noge' => ['sr' => 'Sprave sa pločama za noge', 'en' => 'Plate-loaded leg machines'],
            'big-fashion-sprave-sa-plocama-poredjane-u-sali' => ['sr' => 'Sprave sa pločama poređane u sali', 'en' => 'Plate-loaded machines lined up on the floor'],
            'big-fashion-sprava-za-biceps-sa-plocama' => ['sr' => 'Sprava za biceps sa pločama', 'en' => 'Plate-loaded biceps curl machine'],
            'big-fashion-ploce-na-stalku-pored-sprava' => ['sr' => 'Ploče na stalku pored sprava', 'en' => 'Plates on a rack beside the machines'],
            'big-fashion-technogym-ploca-od-20-kg-na-spravi' => ['sr' => 'Technogym ploča od 20 kg na spravi', 'en' => 'A 20 kg Technogym plate on a machine'],

            // Free weights
            'big-fashion-rekovi-za-cucanj-sa-plocama-u-boji' => ['sr' => 'Rekovi za čučanj sa pločama u boji', 'en' => 'Squat racks with coloured plates'],
            'big-fashion-rekovi-za-cucanj-i-klupe' => ['sr' => 'Rekovi za čučanj i klupe', 'en' => 'Squat racks and benches'],
            'big-fashion-ploce-u-boji-slozene-pored-klupe' => ['sr' => 'Ploče u boji složene pored klupe', 'en' => 'Coloured bumper plates stacked beside a bench'],
            'big-fashion-technogym-ploce-na-stalku' => ['sr' => 'Technogym ploče na stalku', 'en' => 'Technogym plates on a rack'],
            'big-fashion-stalak-sa-bucicama-i-sala-u-pozadini' => ['sr' => 'Stalak sa bučicama i sala u pozadini', 'en' => 'A dumbbell rack with the gym behind it'],
            'big-fashion-stalak-sa-sipkama-sa-fiksnim-tegovima' => ['sr' => 'Stalak sa šipkama sa fiksnim tegovima', 'en' => 'A rack of fixed-weight barbells'],
            'big-fashion-technogym-bucice-na-stalku' => ['sr' => 'Technogym bučice na stalku', 'en' => 'Technogym dumbbells on a rack'],
            'big-fashion-hromirane-bucice-na-stalku' => ['sr' => 'Hromirane bučice na stalku', 'en' => 'Chrome dumbbells on a rack'],

            // Cardio
            'big-fashion-trake-za-trcanje-uz-prozore' => ['sr' => 'Trake za trčanje uz prozore', 'en' => 'Treadmills along the windows'],
            'big-fashion-sobni-bicikli-uz-zid' => ['sr' => 'Sobni bicikli uz zid', 'en' => 'Exercise bikes along the wall'],
            'big-fashion-air-bike-i-technogym-veslacki-ergometar' => ['sr' => 'Air bike i Technogym veslački ergometar', 'en' => 'An air bike and a Technogym rower'],
            'big-fashion-bicikl-i-sanke-na-stazi-za-funkcionalni-trening' => ['sr' => 'Bicikl i sanke na stazi za funkcionalni trening', 'en' => 'A bike and a sled on the functional track'],

            // Functional track
            'big-fashion-medicinke-na-stalku-pored-staze-sa-vestackom-travom' => ['sr' => 'Medicinke na stalku pored staze sa veštačkom travom', 'en' => 'Medicine balls beside the artificial turf track'],
            'big-fashion-prepone-na-stazi-sa-vestackom-travom' => ['sr' => 'Prepone na stazi sa veštačkom travom', 'en' => 'Hurdles on the artificial turf track'],
            'big-fashion-sanke-na-stazi-za-funkcionalni-trening' => ['sr' => 'Sanke na stazi za funkcionalni trening', 'en' => 'A sled on the functional track'],
            'big-fashion-funkcionalna-zona-sa-fit-sport-zidom' => ['sr' => 'Funkcionalna zona sa Fit Sport zidom', 'en' => 'The functional zone with the Fit Sport wall'],

            // Heavy bags
            'big-fashion-dzakovi-za-boks-u-funkcionalnoj-zoni' => ['sr' => 'Džakovi za boks u funkcionalnoj zoni', 'en' => 'Heavy bags in the functional zone'],
            'big-fashion-dzak-za-boks-i-pogled-na-salu' => ['sr' => 'Džak za boks i pogled na salu', 'en' => 'A heavy bag with a view of the gym'],

            // Reception
            'big-fashion-recepcija-sa-prodavnicom-suplemenata' => ['sr' => 'Recepcija sa prodavnicom suplemenata', 'en' => 'Reception with the supplement shop'],
            'big-fashion-recepcija-i-frizider-sa-napicima' => ['sr' => 'Recepcija i frižider sa napicima', 'en' => 'Reception and a drinks fridge'],
            'big-fashion-uredjaj-za-merenje-i-vaga-pored-ulaza-u-salu' => ['sr' => 'Uređaj za merenje i vaga pored ulaza u salu', 'en' => 'A measuring station and scales by the gym entrance'],
        ],
    ],

    // Fit Sport Centar (formerly Octagon), photos chosen by the owner on 03.12.2026.
    'centar-pancevo' => [
        'folder' => 'img/oct',
        // Owner, 03.12.2026: the retouched photo, the biceps bench armrest is no longer torn.
        'hero' => 'centar-skot-klupa-i-sipke-sa-fiksnim-tegovima',
        'photos' => [
            // The whole floor
            'centar-dug-pogled-na-salu-sa-spravama-za-snagu-i-zelenim-stubovima' => ['sr' => 'Dug pogled na salu sa spravama za snagu i zelenim stubovima', 'en' => 'A long view of the gym floor with strength machines and green pillars'],
            'centar-sprave-za-snagu-izmedju-osvetljenih-zelenih-stubova' => ['sr' => 'Sprave za snagu između osvetljenih zelenih stubova', 'en' => 'Strength machines between lit green pillars'],
            'centar-sala-sa-spravama-sa-plavim-sedistima' => ['sr' => 'Sala sa spravama sa plavim sedištima', 'en' => 'The gym floor with blue-seated machines'],
            'centar-red-sprava-za-snagu-sa-plavim-sedistima' => ['sr' => 'Red sprava za snagu sa plavim sedištima', 'en' => 'A row of strength machines with blue seats'],
            'centar-stairmaster-i-sala-sa-spravama-u-pozadini' => ['sr' => 'StairMaster i sala sa spravama u pozadini', 'en' => 'A StairMaster with the gym floor behind it'],

            // Machines and cable stations
            'centar-sprave-za-snagu-sa-tegovima-na-kablu' => ['sr' => 'Sprave za snagu sa tegovima na kablu', 'en' => 'Selectorised strength machines'],
            'centar-kablovska-sprava-pored-zelenog-stuba' => ['sr' => 'Kablovska sprava pored zelenog stuba', 'en' => 'A cable machine beside a green pillar'],
            'centar-kablovska-sprava-i-leg-pres-u-pozadini' => ['sr' => 'Kablovska sprava i leg pres u pozadini', 'en' => 'A cable machine with a leg press behind it'],
            'centar-funkcionalna-kablovska-stanica' => ['sr' => 'Funkcionalna kablovska stanica', 'en' => 'A functional cable station'],
            'centar-visenamenska-kablovska-stanica-sa-klupom' => ['sr' => 'Višenamenska kablovska stanica sa klupom', 'en' => 'A multi-station cable machine with a bench'],
            'centar-sprave-za-grudi-i-ledja' => ['sr' => 'Sprave za grudi i leđa', 'en' => 'Chest and back machines'],

            // Free weights
            'centar-stalak-za-cucanj-sa-plocama' => ['sr' => 'Stalak za čučanj sa pločama', 'en' => 'A squat rack with plates'],
            'centar-stalci-za-cucanj-ispred-ogledala' => ['sr' => 'Stalci za čučanj ispred ogledala', 'en' => 'Squat racks in front of a mirror'],
            'centar-stalak-za-cucanj-i-platforma-za-dizanje' => ['sr' => 'Stalak za čučanj i platforma za dizanje', 'en' => 'A squat rack and a lifting platform'],
            'centar-klupa-za-benc-sa-sipkom-i-plocama' => ['sr' => 'Klupa za benč sa šipkom i pločama', 'en' => 'A bench press station with a barbell and plates'],
            'centar-klupe-za-benc-i-stalci-sa-plocama' => ['sr' => 'Klupe za benč i stalci sa pločama', 'en' => 'Bench press stations and plate racks'],
            'centar-skot-klupa-i-sipke-sa-fiksnim-tegovima' => ['sr' => 'Skot klupa i šipke sa fiksnim tegovima', 'en' => 'A preacher bench and fixed-weight barbells'],
            'centar-klupe-bucice-i-lopte-za-vezbanje' => ['sr' => 'Klupe, bučice i lopte za vežbanje', 'en' => 'Benches, dumbbells and exercise balls'],
            'centar-red-bucica-na-stalku' => ['sr' => 'Red bučica na stalku', 'en' => 'A row of dumbbells on a rack'],
            'centar-bucice-sa-crvenim-oznakama-tezine' => ['sr' => 'Bučice sa crvenim oznakama težine', 'en' => 'Dumbbells with red weight labels'],
            'centar-technogym-ploce-na-stalku' => ['sr' => 'Technogym ploče na stalku', 'en' => 'Technogym plates on a rack'],
            'centar-technogym-ploce-izbliza' => ['sr' => 'Technogym ploče izbliza', 'en' => 'Technogym plates up close'],
            'centar-ploce-u-boji-za-dizanje-tegova' => ['sr' => 'Ploče u boji za dizanje tegova', 'en' => 'Coloured bumper plates'],

            // Functional training
            'centar-kavez-za-funkcionalni-trening-sa-karikama' => ['sr' => 'Kavez za funkcionalni trening sa karikama', 'en' => 'A functional training rig with gymnastic rings'],
            'centar-kavez-za-funkcionalni-trening-i-kutija-za-skokove' => ['sr' => 'Kavez za funkcionalni trening i kutija za skokove', 'en' => 'A functional training rig and a plyo box'],
            'centar-girje-i-medicinke-na-stalku' => ['sr' => 'Girje i medicinke na stalku', 'en' => 'Kettlebells and medicine balls on a rack'],
            'centar-sanke-na-stazi-za-funkcionalni-trening' => ['sr' => 'Sanke na stazi za funkcionalni trening', 'en' => 'A sled on the functional training track'],

            // Cardio
            'centar-red-traka-za-trcanje' => ['sr' => 'Red traka za trčanje', 'en' => 'A row of treadmills'],
            'centar-elipticni-trenazeri' => ['sr' => 'Eliptični trenažeri', 'en' => 'Cross-trainers'],
            'centar-elipticni-trenazeri-i-trake-za-trcanje' => ['sr' => 'Eliptični trenažeri i trake za trčanje', 'en' => 'Cross-trainers and treadmills'],
            'centar-sobni-bicikli-pored-zelenog-stuba' => ['sr' => 'Sobni bicikli pored zelenog stuba', 'en' => 'Exercise bikes beside a green pillar'],

            // Combat sports hall
            'centar-sala-za-borilacke-sportove-sa-dzakovima' => ['sr' => 'Sala za borilačke sportove sa džakovima', 'en' => 'The combat sports hall with heavy bags'],
            'centar-dzakovi-za-boks-na-crvenoj-strunjaci' => ['sr' => 'Džakovi za boks na crvenoj strunjači', 'en' => 'Heavy bags over red mats'],
            'centar-kavez-za-mma-u-sali-za-borilacke-sportove' => ['sr' => 'Kavez za MMA u sali za borilačke sportove', 'en' => 'The MMA cage in the combat sports hall'],
            'centar-unutrasnjost-kaveza-za-mma' => ['sr' => 'Unutrašnjost kaveza za MMA', 'en' => 'Inside the MMA cage'],

            // Changing rooms and reception
            'centar-svlacionica-sa-zelenim-ormaricima' => ['sr' => 'Svlačionica sa zelenim ormarićima', 'en' => 'Changing room with green lockers'],
            'centar-svlacionica-sa-ormaricima-klupom-i-tusevima' => ['sr' => 'Svlačionica sa ormarićima, klupom i tuševima', 'en' => 'Changing room with lockers, a bench and showers'],
            'centar-tusevi-u-svlacionici' => ['sr' => 'Tuševi u svlačionici', 'en' => 'Showers in the changing room'],
            'centar-recepcija-sa-friziderima-za-napitke' => ['sr' => 'Recepcija sa frižiderima za napitke', 'en' => 'Reception with drinks fridges'],
        ],
    ],

];
