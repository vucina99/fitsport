<?php

/*
|--------------------------------------------------------------------------
| Partners
|--------------------------------------------------------------------------
| Only partners listed on the old /partneri page. No member benefit is
| described in the source and logo/permission status is unknown, so both
| are draft until the owner confirms. Corporate clients named on the old
| corporate page are NOT seeded (permission needed).
| Matching key for idempotent seeding: name.
*/

return [
    [
        'name' => 'PanSport',
        'url' => 'https://www.pansport.rs/prodavnica/fit-sport-pancevo',
        'sort_order' => 1,
        'status' => 'draft',
        'admin_note' => 'Naveden na starom sajtu. Nepoznata vrsta saradnje (popust za članove?) i prava na logo. Potvrditi pre objave.',
        'description' => ['sr' => 'Prodavnica sportske opreme i odeće.', 'en' => 'Sports equipment and clothing shop.'],
        'benefit' => null,
    ],
    [
        'name' => 'Technogym',
        'url' => 'https://www.technogym.com',
        'sort_order' => 2,
        'status' => 'draft',
        'admin_note' => 'Naveden na starom sajtu. Potvrditi da li postoji formalno partnerstvo i pravo korišćenja logotipa; ne koristiti formulaciju "zvanični partner/distributer".',
        'description' => ['sr' => 'Proizvođač fitnes opreme koju koristimo u teretani.', 'en' => 'The maker of the fitness equipment we use in the gym.'],
        'benefit' => null,
    ],
];
