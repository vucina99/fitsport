<?php

return [
    /*
    | Master switch for search engine indexing. Off everywhere except production
    | so staging and local previews never leak into search results.
    */
    'allow_indexing' => (bool) env('SEO_ALLOW_INDEXING', env('APP_ENV') === 'production'),

    'site_name' => env('SEO_SITE_NAME', 'Fit Sport Pančevo'),

    'title_separator' => ' | ',

    'default_og_image' => '/img/og/fitsport-og.png',

    'hreflang' => [
        'sr' => 'sr-RS',
        'en' => 'en',
    ],

    'html_lang' => [
        'sr' => 'sr-Latn-RS',
        'en' => 'en',
    ],
];
