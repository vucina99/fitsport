<?php

/*
|--------------------------------------------------------------------------
| Site settings
|--------------------------------------------------------------------------
| Keys are read by HandleInertiaRequests (lead agent contract). Contact and
| social values come from fitsport.co.rs (SOURCE_AUDIT 3.1), so they are
| marked verified for Organization JSON-LD; the owner should still reconfirm.
*/

$source = 'Izvor: fitsport.co.rs, preuzeto 21.11.2026.';

return [
    'site.name' => ['value' => 'Fit Sport', 'verified' => true, 'note' => $source],
    'contact.phone' => ['value' => '+381 13 332 303', 'verified' => true, 'note' => $source],
    'contact.email' => ['value' => 'kontakt@fitsport.co.rs', 'verified' => true, 'note' => $source],
    'social.instagram' => ['value' => 'https://www.instagram.com/fitsport.pancevo/', 'verified' => true, 'note' => $source],
    'social.facebook' => ['value' => 'https://www.facebook.com/FitSportHealthFitnessClub', 'verified' => true, 'note' => $source],
    'social.tiktok' => ['value' => null, 'verified' => false, 'note' => 'Nije na starom sajtu. Uneti link TikTok profila u Podešavanjima.'],
    'analytics.id' => ['value' => null, 'verified' => false, 'note' => 'Nije podešeno. Analitika zahteva saglasnost za kolačiće.'],
    'meta.pixel_id' => ['value' => null, 'verified' => false, 'note' => 'Nije podešeno. Meta Pixel se učitava samo uz saglasnost za marketinške kolačiće.'],
];
