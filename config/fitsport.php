<?php

/*
|--------------------------------------------------------------------------
| Fit Sport domain configuration
|--------------------------------------------------------------------------
| The application time zone stays UTC (config/app.php). The timetable and
| news dates are shown in `fitsport.timezone`. The site's content itself
| (clubs, prices, timetable, FAQ, gallery, page copy) lives in
| resources/content, not in configuration.
*/

return [

    'timezone' => env('FITSPORT_TIMEZONE', 'Europe/Belgrade'),

    'currency' => 'RSD',

    'locales' => ['sr', 'en'],
    'source_locale' => 'sr',
    'target_locale' => 'en',

    // Demo content (sample news, prices of a club that is not verified yet) renders
    // publicly only when this is on. Defaults to true only in the local environment.
    'show_demo_content' => (bool) env('FITSPORT_SHOW_DEMO', env('APP_ENV', 'production') === 'local'),

    'retention' => [
        'contact_months' => (int) env('FITSPORT_RETENTION_CONTACT_MONTHS', 24),
        // Only resolved/closed complaints are pruned.
        'complaint_months' => (int) env('FITSPORT_RETENTION_COMPLAINT_MONTHS', 36),
        'activity_log_months' => (int) env('FITSPORT_RETENTION_ACTIVITY_MONTHS', 24),
    ],

    'translation' => [
        // "null" (default, not configured) or "anthropic"
        'provider' => env('TRANSLATION_PROVIDER', 'null'),
        'anthropic' => [
            'api_key' => env('ANTHROPIC_API_KEY'),
            'model' => env('ANTHROPIC_TRANSLATION_MODEL', 'claude-opus-5-5'),
            'max_tokens' => (int) env('ANTHROPIC_TRANSLATION_MAX_TOKENS', 16000),
        ],
    ],

    'notifications' => [
        // Where complaint/feedback notifications go. Nothing is sent when empty.
        'complaint_email' => env('FITSPORT_COMPLAINT_EMAIL'),
        // Where contact form notifications go. Falls back to complaint_email.
        'contact_email' => env('FITSPORT_CONTACT_EMAIL'),
    ],

    'uploads' => [
        'disk' => 'public',
        'max_kb' => 8192,
        'mimes' => ['jpg', 'jpeg', 'png', 'webp'],
        'mime_types' => ['image/jpeg', 'image/png', 'image/webp'],
        // Decompression-bomb guard.
        'max_pixels' => 40_000_000,
        // Longest stored edge of the re-encoded original.
        'original_max_width' => 2400,
        'variants' => [
            'sm' => 480,
            'md' => 960,
            'lg' => 1600,
        ],
        'quality' => 82,
    ],

    // First admin account, created only by AdminUserSeeder when both values are set.
    // There is no default password and no public registration.
    'admin_seed' => [
        'name' => env('ADMIN_NAME', 'Administrator'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
        'min_password_length' => 12,
    ],

    // Public form throttle (contact + feedback), per IP.
    'rate_limits' => [
        'forms_per_minute' => (int) env('FITSPORT_FORMS_PER_MINUTE', 3),
        'forms_per_hour' => (int) env('FITSPORT_FORMS_PER_HOUR', 12),
    ],

];
