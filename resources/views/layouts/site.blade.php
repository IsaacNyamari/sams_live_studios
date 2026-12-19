@props([
    'title' => null,
    'description' => null,
    'image' => null,
])

@php
    $routeName = request()->route()?->getName();
    $seo = config('site.seo')[$routeName] ?? [];
    $siteName = config('site.name');
    $pageTitle = $title ?? ($seo['title'] ?? null);
    $fullTitle = $routeName === 'home' || blank($pageTitle) ? $siteName.' — '.($pageTitle ?? config('site.tagline')) : $pageTitle.' | '.$siteName;
    $metaDescription = $description ?? ($seo['description'] ?? config('site.description'));
    $ogImage = $image ?? asset('images/site/og-image.jpg');
    $canonical = url()->current();
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $fullTitle }}</title>
        <meta name="description" content="{{ $metaDescription }}">
        <link rel="canonical" href="{{ $canonical }}">
        <meta name="theme-color" content="#04060f">

        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ $siteName }}">
        <meta property="og:title" content="{{ $fullTitle }}">
        <meta property="og:description" content="{{ $metaDescription }}">
        <meta property="og:url" content="{{ $canonical }}">
        <meta property="og:image" content="{{ $ogImage }}">
        <meta property="og:locale" content="en_KE">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ $fullTitle }}">
        <meta name="twitter:description" content="{{ $metaDescription }}">
        <meta name="twitter:image" content="{{ $ogImage }}">

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @fonts(['poppins', 'figtree'])
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @if ($routeName === 'home')
            <script type="application/ld+json">{!! json_encode([
                '@context' => 'https://schema.org',
                '@type' => 'LocalBusiness',
                'name' => $siteName,
                'description' => config('site.description'),
                'url' => url('/'),
                'image' => $ogImage,
                'logo' => asset('images/site/logo.webp'),
                'telephone' => config('site.contact.phones')[0],
                'email' => config('site.contact.emails.general'),
                'address' => [
                    '@type' => 'PostalAddress',
                    'addressLocality' => config('site.contact.locality'),
                    'addressRegion' => config('site.contact.region'),
                    'addressCountry' => config('site.contact.country'),
                ],
                'sameAs' => array_values(array_column(config('site.social'), 'url')),
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
        @endif

        @stack('head')
    </head>
    <body class="site min-h-screen bg-night-950 font-body text-night-200 antialiased selection:bg-gold-500 selection:text-night-950">
        <a href="#main" class="sr-only z-[100] rounded-sm bg-gold-500 px-4 py-2 font-semibold text-night-950 focus:not-sr-only focus:fixed focus:left-4 focus:top-4">Skip to content</a>

        @persist('site-header')
            <x-site.header />
        @endpersist

        <main id="main">
            {{ $slot }}
        </main>

        <x-site.footer />

        @persist('toast')
            <flux:toast.group position="bottom end">
                <flux:toast />
            </flux:toast.group>
        @endpersist

        <x-confirm-dialog />
        @fluxScripts
    </body>
</html>
