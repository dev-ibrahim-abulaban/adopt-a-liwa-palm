@props(['title' => null, 'footer' => true])
@php
    $locale = app()->getLocale();
    $other = \App\Support\LocaleUrl::other();
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ __('site.meta.title') }}</title>
    <meta name="description" content="{{ __('site.meta.description') }}">
    <link rel="alternate" hreflang="{{ $other }}" href="{{ \App\Support\LocaleUrl::switchTo($other) }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=ibm-plex-sans-arabic:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-cream text-ink antialiased">
    <header class="sticky top-0 z-[1000] h-16 shrink-0 border-b border-line bg-white/95 backdrop-blur print:hidden">
        <div class="flex h-full items-center justify-between gap-4 px-4 sm:px-6">
            <x-logo />
            <nav class="flex items-center gap-2 sm:gap-3">
                <a href="{{ route('about') }}" @if (request()->routeIs('about')) aria-current="page" @endif class="whitespace-nowrap rounded-full px-3 py-1.5 text-sm font-medium text-muted hover:bg-cream hover:text-ink aria-[current=page]:bg-cream aria-[current=page]:text-ink">{{ __('site.map.more') }}</a>
                <a href="{{ route('about') }}#harvest" class="hidden rounded-full px-3 py-1.5 text-sm font-medium text-muted hover:bg-cream hover:text-ink md:inline">{{ __('site.nav.harvest') }}</a>
                <x-lang-switch />
                <x-dashboard-button />
            </nav>
        </div>
    </header>

    <main class="flex-1">
        {{ $slot }}
    </main>

    @if ($footer)
        <footer class="border-t border-line bg-white print:hidden">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2 px-4 py-6 text-sm text-muted">
                <span>{{ __('site.footer.team') }} · Tatweer Hackathon 2026</span>
                <a href="{{ route('login') }}" class="hover:text-ink">{{ __('site.footer.admin') }}</a>
            </div>
        </footer>
    @endif
</body>
</html>
