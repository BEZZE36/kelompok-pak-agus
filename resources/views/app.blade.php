<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- SEO: Primary Meta Tags --}}
    <meta name="title" content="{{ config('app.name', 'TNLL Explore') }} - Taman Nasional Lore Lindu">
    <meta name="description"
        content="Jelajahi keindahan Taman Nasional Lore Lindu, rumah bagi keanekaragaman hayati yang luar biasa di Sulawesi Tengah. Temukan flora, fauna endemik, dan budaya megalitik.">
    <meta name="keywords"
        content="TNLL, Taman Nasional Lore Lindu, Sulawesi Tengah, ekowisata, flora, fauna, anoa, maleo, megalitik">
    <meta name="author" content="TNLL Explore">
    <meta name="robots" content="index, follow">
    <meta name="language" content="Indonesian">

    {{-- SEO: Open Graph / Facebook --}}
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ config('app.url') }}">
    <meta property="og:title" content="{{ config('app.name', 'TNLL Explore') }} - Taman Nasional Lore Lindu">
    <meta property="og:description" content="Jelajahi keindahan Taman Nasional Lore Lindu, rumah bagi keanekaragaman hayati yang luar biasa di Sulawesi Tengah.">
    <meta property="og:image" content="{{ asset('assets/og-image.webp') }}">
    <meta property="og:locale" content="id_ID">

    {{-- SEO: Twitter --}}
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="{{ config('app.url') }}">
    <meta property="twitter:title" content="{{ config('app.name', 'TNLL Explore') }}">
    <meta property="twitter:description" content="Jelajahi keindahan Taman Nasional Lore Lindu di Sulawesi Tengah.">
    <meta property="twitter:image" content="{{ asset('assets/og-image.webp') }}">

    {{-- Security Headers --}}
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta http-equiv="X-Content-Type-Options" content="nosniff">
    <meta name="referrer" content="strict-origin-when-cross-origin">

    {{-- Theme Color for PWA --}}
    <meta name="theme-color" content="#071b17">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">

    {{-- Performance: Preconnect for critical origins --}}
    <link rel="dns-prefetch" href="//ui-avatars.com">
    <link rel="dns-prefetch" href="//www.youtube.com">

    <title>{{ config('app.name', 'TNLL Explore') }} - Taman Nasional Lore Lindu</title>

    {{-- Favicon --}}
    <link rel="icon" href="{{ asset('images/icons/favicon-64.png') }}" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('images/icons/apple-touch-icon.png') }}">
    <link rel="preload" href="{{ asset('assets/tnll-logo.webp') }}" as="image" type="image/webp">

    {{-- PWA Manifest --}}
    @if(file_exists(public_path('build/manifest.webmanifest')))
        <link rel="manifest" href="/build/manifest.webmanifest">
    @endif

    {{-- Self-hosted font: Plus Jakarta Sans (latin subset, font-display swap) --}}
    <link rel="preload" href="{{ asset('fonts/plus-jakarta-sans-latin-400.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/plus-jakarta-sans-latin-700.woff2') }}" as="font" type="font/woff2" crossorigin>

    {{-- Critical CSS inline for above-the-fold content (optimized for LCP) --}}
    <style>
        body { font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, sans-serif; -webkit-font-smoothing: antialiased; -moz-osx-font-smoothing: grayscale; text-rendering: optimizeLegibility; background-color: #071b17; color: #f4fbf7; }
        #app { min-height: 100vh; opacity: 1; }
        img, video { max-width: 100%; }
        .hero-item { opacity: 1 !important; transform: none !important; }
        .initial-bar { position: fixed; top: 0; left: 0; right: 0; height: 3px; background: #1a7a5a; z-index: 99999; }
    </style>

    {{-- JSON-LD Schema - Static Organization & WebSite --}}
    <script type="application/ld+json">
    {!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Organization',
    'name' => 'TNLL Explore',
    'alternateName' => 'Taman Nasional Lore Lindu',
    'url' => config('app.url'),
    'logo' => asset('assets/tnll-logo.webp'),
    'description' => 'Portal resmi eksplorasi Taman Nasional Lore Lindu, Sulawesi Tengah',
    'address' => [
        '@type' => 'PostalAddress',
        'addressLocality' => 'Sulawesi Tengah',
        'addressCountry' => 'ID',
    ],
    'sameAs' => [],
], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
    </script>

    <script type="application/ld+json">
    {!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'WebSite',
    'name' => 'TNLL Explore',
    'url' => config('app.url'),
    'potentialAction' => [
        '@type' => 'SearchAction',
        'target' => config('app.url') . '/search?q={search_term_string}',
        'query-input' => 'required name=search_term_string',
    ],
], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="font-sans antialiased bg-[#071b17] text-[#f4fbf7]">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:top-4 focus:left-4 focus:z-[9999] focus:px-4 focus:py-2 focus:bg-emerald-600 focus:text-white focus:rounded-lg focus:outline-none">
        Langsung ke konten utama
    </a>
    <div id="app">
        <div class="initial-bar"></div>
    </div>
</body>

</html>
