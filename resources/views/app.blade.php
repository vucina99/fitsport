@php
    $props = $page['props'] ?? [];
    $seo = $props['seo'] ?? null;
@endphp
<!DOCTYPE html>
<html lang="{{ $props['htmlLang'] ?? 'sr-Latn-RS' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#183642">
    @if ($siteVerification = config('seo.google_site_verification'))
        <meta name="google-site-verification" content="{{ $siteVerification }}">
    @endif
    {{-- Google Tag Manager: the one place it is printed; never on admin pages. --}}
    @if (($gtmId = config('services.google_tag_manager.id')) && ! request()->is('admin', 'admin/*'))
        @include('partials.google-tag-manager', ['gtmId' => $gtmId])
    @endif
    {{-- Favicon: brand monogram only, square sizes in multiples of 48px (Google favicon guidelines) --}}
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('img/icons/icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    {{-- SEO head is rendered here on the server so crawlers get it in the raw HTML.
         Keys match the Vue SeoHead component, which takes over on client navigation. --}}
    @if ($seo)
        <title data-inertia="">{{ $seo['title'] }}</title>
        <meta name="description" content="{{ $seo['description'] }}" data-inertia="description">
        <meta name="robots" content="{{ $seo['robots'] }}" data-inertia="robots">
        @if (! empty($seo['canonical']))
            <link rel="canonical" href="{{ $seo['canonical'] }}" data-inertia="canonical">
        @endif
        @foreach ($seo['alternates'] ?? [] as $alternate)
            <link rel="alternate" hreflang="{{ $alternate['hreflang'] }}" href="{{ $alternate['href'] }}" data-inertia="alt-{{ $alternate['hreflang'] }}">
        @endforeach
        <meta property="og:type" content="{{ $seo['ogType'] ?? 'website' }}" data-inertia="og-type">
        <meta property="og:title" content="{{ $seo['title'] }}" data-inertia="og-title">
        <meta property="og:description" content="{{ $seo['description'] }}" data-inertia="og-description">
        @if (! empty($seo['canonical']))
            <meta property="og:url" content="{{ $seo['canonical'] }}" data-inertia="og-url">
        @endif
        @if (! empty($seo['ogImage']))
            <meta property="og:image" content="{{ $seo['ogImage'] }}" data-inertia="og-image">
            <meta name="twitter:card" content="summary_large_image" data-inertia="twitter-card">
        @endif
        <meta property="og:site_name" content="{{ $seo['siteName'] ?? config('seo.site_name') }}" data-inertia="og-site-name">
        <meta property="og:locale" content="{{ ($props['locale'] ?? 'sr') === 'en' ? 'en_US' : 'sr_RS' }}" data-inertia="og-locale">
        @if (! empty($seo['alternates']))
            <meta property="og:locale:alternate" content="{{ ($props['locale'] ?? 'sr') === 'en' ? 'sr_RS' : 'en_US' }}" data-inertia="og-locale-alternate">
        @endif
        @foreach ($seo['jsonLd'] ?? [] as $index => $schema)
            <script type="application/ld+json" data-inertia="jsonld-{{ $index }}">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
        @endforeach
    @else
        <title data-inertia="">{{ config('app.name') }}</title>
        <meta name="robots" content="noindex, nofollow" data-inertia="robots">
    @endif
    {{-- Preload the font files every page needs; unresolvable files are skipped (never an empty href). --}}
    @foreach (app(\App\Support\FontPreloads::class)->urls() as $fontUrl)
        <link rel="preload" as="font" type="font/woff2" crossorigin href="{{ $fontUrl }}">
    @endforeach
    @vite(['resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
</head>
<body>
    @inertia
</body>
</html>
