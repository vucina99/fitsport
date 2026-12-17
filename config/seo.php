<?php

return [
    /*
    | Master switch for search engine indexing. Off everywhere except production
    | so staging and local previews never leak into search results.
    */
    'allow_indexing' => (bool) env('SEO_ALLOW_INDEXING', env('APP_ENV') === 'production'),

    /*
    | English pages are indexed (with hreflang and in the sitemap) only while this
    | is on. Off covers the pages from resources/content and the news posts, whose
    | per-post English approval in the admin then no longer matters for search.
    | Owner, 17.12.2026: English stays on the site but out of Google, because the
    | English pages were shown in results instead of the Serbian ones.
    */
    'english_approved' => (bool) env('FITSPORT_ENGLISH_APPROVED', false),

    'site_name' => env('SEO_SITE_NAME', 'Fit Sport Pančevo'),

    // Google Search Console ownership (HTML tag method). The token is public; empty turns it off.
    'google_site_verification' => env('GOOGLE_SITE_VERIFICATION', '5-Pp90AeGkzb1xTtxVupsj5bHEXG7En37VpI23bSi8Y'),

    /*
    | <lastmod> in the sitemap for the pages and clubs in resources/content (Y-m-d).
    | Move it forward when their text, prices or photos really change: Google only
    | uses lastmod while it stays accurate. News posts use their own update date.
    */
    'content_updated_at' => '2026-12-13',

    /*
    | Other names of the brand for the WebSite and Organization markup, so a search for
    | "fitsport" or "fit sport" is recognised as the brand. The domain is added last.
    */
    'alternate_names' => ['Fit Sport', 'FitSport'],

    'title_separator' => ' | ',

    // Big Fashion floor with the logo, cropped from the club photos (11.12.2026).
    'default_og_image' => '/img/og/fitsport-pancevo-og.jpg',

    'hreflang' => [
        'sr' => 'sr-RS',
        'en' => 'en',
    ],

    'html_lang' => [
        'sr' => 'sr-Latn-RS',
        'en' => 'en',
    ],
];
