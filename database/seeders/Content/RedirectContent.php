<?php

/*
|--------------------------------------------------------------------------
| 301 redirects from the old site (SOURCE_AUDIT section 15)
|--------------------------------------------------------------------------
| Only paths that change. Identical paths need no row. The old public
| /api/treninzi endpoint is handled in routing (not a redirect).
*/

return [
    ['from' => '/politika-kolacica', 'to' => '/kolacici', 'status_code' => 301],
    // The third club was briefly published under a provisional name before the owner confirmed "Centar".
    ['from' => '/lokacije/zagrebacka-pancevo', 'to' => '/lokacije/centar-pancevo', 'status_code' => 301],
    ['from' => '/en/locations/zagrebacka-pancevo', 'to' => '/en/locations/centar-pancevo', 'status_code' => 301],
];
