@props(['title' => null])
@php
    $locale = app()->getLocale();
    $other = \App\Support\LocaleUrl::other();
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}{{ __('site.meta.title') }}</title>
    <meta name="description" content="{{ __('site.meta.description') }}">
    <link rel="alternate" hreflang="{{ $other }}" href="{{ \App\Support\LocaleUrl::switchTo($other) }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600|ibm-plex-sans-arabic:400,500,600" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen flex-col bg-[#faf7f0] text-stone-900 antialiased">
    <header class="h-16 shrink-0 border-b border-stone-200 bg-white print:hidden">
        <div class="mx-auto flex h-full max-w-6xl items-center justify-between gap-4 px-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2 font-semibold text-amber-900">
                <x-palm-icon class="h-6 w-6" />
                <span>{{ __('site.meta.title') }}</span>
            </a>
            <nav class="flex items-center gap-3 text-sm">
                <a href="{{ route('home') }}#palms" class="rounded-md px-2 py-1 text-stone-700 hover:bg-stone-100">{{ __('site.nav.palms') }}</a>
                <a href="{{ route('home') }}#harvest" class="hidden rounded-md px-2 py-1 text-stone-700 hover:bg-stone-100 sm:inline">{{ __('site.nav.harvest') }}</a>
                <a href="{{ \App\Support\LocaleUrl::switchTo($other) }}" hreflang="{{ $other }}" lang="{{ $other }}"
                   class="rounded-full border border-stone-300 px-3 py-1 text-stone-700 hover:bg-stone-100">{{ __('site.nav.switch_to') }}</a>
            </nav>
        </div>
    </header>

    <main class="flex-1">
        {{ $slot }}
    </main>

    <footer class="border-t border-stone-200 bg-white print:hidden">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2 px-4 py-6 text-sm text-stone-500">
            <span>{{ __('site.footer.team') }} · Tatweer Hackathon 2026</span>
            <a href="{{ url('/admin') }}" class="hover:text-stone-800">{{ __('site.footer.admin') }}</a>
        </div>
    </footer>
</body>
</html>
