<?php

/*
|--------------------------------------------------------------------------
| Site-wide contact details and profiles
|--------------------------------------------------------------------------
| Contact and social values come from fitsport.co.rs (SOURCE_AUDIT 3.1) and
| the owner. Only values listed under `verified` go into the Organization
| structured data. A social profile set to null still shows its icon as a
| placeholder (owner, 22.11.2026).
|
| analytics_id / pixel_id: Google Analytics and Meta Pixel ids. The scripts
| only load after the visitor accepts the matching cookie category.
*/

return [

    'name' => 'Fit Sport',
    'phone' => '+381 13 332 303',
    'email' => 'kontakt@fitsport.co.rs',

    'socials' => [
        'instagram' => 'https://www.instagram.com/fitsport.pancevo/',
        // From the owner (18.12.2026), the id form of facebook.com/p/FitSport-61597229099462
        // so a page rename does not break it.
        'facebook' => 'https://www.facebook.com/profile.php?id=61597229099462',
        // From the owner (13.12.2026), without the share-tracking parameters.
        'tiktok' => 'https://www.tiktok.com/@fitsport.pancevo',
    ],

    // The members' app: entry through the QR gate and the One Pass instalments
    // (owner, 10.12.2026). Store listings by GoSoftware d.o.o., the GoFitness
    // developer, checked 10.12.2026. Play also lists a Fit Sport branded app
    // (rs.fitsport.app); swap the links if the owner prefers that one.
    'app' => [
        'name' => 'GoFitness',
        'ios' => 'https://apps.apple.com/rs/app/gofitness-app/id6759954935',
        'android' => 'https://play.google.com/store/apps/details?id=com.gofitness.mobile',
    ],

    // Not set up yet.
    'analytics_id' => null,
    'pixel_id' => null,

    // Values confirmed for the Organization structured data (source: fitsport.co.rs, 21.11.2026;
    // TikTok from the owner, 13.12.2026).
    'verified' => ['phone', 'email', 'instagram', 'facebook', 'tiktok'],

];
