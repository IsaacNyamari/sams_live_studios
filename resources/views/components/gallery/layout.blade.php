@props(['title' => null, 'description' => null, 'ogImage' => null])
{{--
    Uses the public site layout (layouts/site.blade.php, built separately)
    when present so the gallery shares the site's header and footer;
    falls back to a minimal standalone page otherwise.
--}}
@if (view()->exists('layouts.site'))
    <x-dynamic-component component="layouts::site" :title="$title" :description="$description" :image="$ogImage">
        {{ $slot }}
    </x-dynamic-component>
@else
    <!DOCTYPE html>
    <html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
            @if ($description)<meta name="description" content="{{ $description }}">@endif
            @if ($ogImage)<meta property="og:image" content="{{ $ogImage }}">@endif
            <link rel="icon" href="/favicon.ico" sizes="any">
            @vite(['resources/css/app.css'])
        </head>
        <body class="min-h-screen bg-white text-zinc-900 antialiased">
            <header class="border-b border-zinc-200">
                <nav class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 sm:px-6" aria-label="{{ __('Main') }}">
                    <a href="{{ route('home') }}" class="font-semibold">{{ config('app.name') }}</a>
                    <a href="{{ route('gallery.index') }}" class="text-sm font-medium hover:underline">{{ __('Gallery') }}</a>
                </nav>
            </header>
            <main>{{ $slot }}</main>
        </body>
    </html>
@endif
