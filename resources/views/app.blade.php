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
    <link rel="icon" type="image/png" sizes="any" href="{{ asset('img/logoes/08_FS_monogram_gradijent.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('img/logoes/08_FS_monogram_gradijent.png') }}">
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
        @endif
        <meta property="og:locale" content="{{ ($props['locale'] ?? 'sr') === 'en' ? 'en_US' : 'sr_RS' }}" data-inertia="og-locale">
        @foreach ($seo['jsonLd'] ?? [] as $index => $schema)
            <script type="application/ld+json" data-inertia="jsonld-{{ $index }}">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
        @endforeach
    @else
        <title data-inertia="">{{ config('app.name') }}</title>
        <meta name="robots" content="noindex, nofollow" data-inertia="robots">
    @endif
    {{-- Preload the two font files every page needs (Latin + Latin Extended for č ć š ž đ). --}}
    @foreach (['latin', 'latin-ext'] as $subset)
        <link rel="preload" as="font" type="font/woff2" crossorigin href="{{ Vite::asset("node_modules/@fontsource-variable/archivo/files/archivo-{$subset}-wdth-normal.woff2") }}">
    @endforeach
    <link rel="preload" as="font" type="font/woff2" crossorigin href="{{ Vite::asset('node_modules/@fontsource/michroma/files/michroma-latin-400-normal.woff2') }}">
    @vite(['resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
</head>
<body>
    @inertia
</body>
</html>
