<?php

/*
|--------------------------------------------------------------------------
| 301 redirects from the old site (SOURCE_AUDIT section 15)
|--------------------------------------------------------------------------
| Old URL => new URL, answered with a 301 before routing (single hop, see
| HandleRedirects). Only paths that change. The old public /api/treninzi
| endpoint is handled in routing (410 Gone).
*/

return [
    '/politika-kolacica' => '/kolacici',
    // The third club was briefly published under a provisional name before the owner confirmed "Centar".
    '/lokacije/zagrebacka-pancevo' => '/lokacije/centar-pancevo',
    '/en/locations/zagrebacka-pancevo' => '/en/locations/centar-pancevo',
    // Owner dropped the terms of use page (2026-11-22); privacy covers what the site does with data.
    '/uslovi-koriscenja' => '/politika-privatnosti',
    '/en/terms' => '/en/privacy-policy',
];
