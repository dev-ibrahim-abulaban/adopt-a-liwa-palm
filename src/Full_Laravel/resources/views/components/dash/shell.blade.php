@props(['user', 'nav' => null, 'title' => null, 'full' => false])
@php
    $nav ??= \App\Support\DashNav::items($user, \App\Support\DashNav::counts($user));
    $locale = app()->getLocale();
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>{{ $title ? $title.' · ' : '' }}{{ __('site.dash.dashboard') }} · {{ __('site.meta.title') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=ibm-plex-sans-arabic:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-cream text-ink antialiased">
    <header class="sticky top-0 z-[1000] h-16 border-b border-line bg-white">
        <div class="flex h-full items-center justify-between gap-3 px-4 sm:px-6">
            <x-logo />
            <div class="flex items-center gap-2 sm:gap-3">
                <a href="{{ route('home') }}" class="hidden items-center gap-1.5 rounded-full border border-line px-3.5 py-1.5 text-sm font-semibold hover:bg-cream sm:inline-flex">
                    <span aria-hidden="true">{{ $locale === 'ar' ? '→' : '←' }}</span> {{ __('site.dash.back_to_map') }}
                </a>
                <x-lang-switch />
                <div class="flex items-center gap-2.5 border-s border-line ps-3">
                    <span class="grid size-9 place-items-center rounded-full bg-[#D8CBB0] text-sm font-bold" aria-hidden="true">{{ $user->initials() }}</span>
                    <div class="hidden leading-tight md:block">
                        <p class="text-sm font-semibold">{{ $user->name }}</p>
                        <p class="text-xs text-muted">{{ $user->role->getLabel() }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-full px-2.5 py-1.5 text-sm font-medium text-muted hover:bg-cream hover:text-ink">{{ __('site.auth.logout') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    <div class="lg:grid lg:grid-cols-[248px_1fr]">
        <nav class="sticky top-16 z-[900] border-b border-line bg-white lg:h-[calc(100vh-4rem)] lg:border-e lg:border-b-0" aria-label="{{ __('site.dash.dashboard') }}">
            <p class="hidden px-6 pt-6 text-xs font-bold uppercase tracking-wide text-muted lg:block">{{ $user->role->getLabel() }}</p>
            <ul class="flex gap-1 overflow-x-auto p-2 lg:flex-col lg:p-4">
                @php($active = request()->routeIs('dashboard') ? (request()->route('section') ?? ($nav[0][0] ?? null)) : null)
                @foreach ($nav as [$id, $label, $count])
                    @php($isUrl = str_starts_with($id, 'http') || str_starts_with($id, '/'))
                    @php($current = $isUrl ? (url()->current() === $id || str_starts_with(url()->current(), $id.'/')) : $active === $id)
                    <li class="shrink-0">
                        <a href="{{ $isUrl ? $id : route('dashboard', ['section' => $id]) }}"
                           class="flex items-center justify-between gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-muted hover:bg-cream hover:text-ink aria-[current=true]:bg-ink aria-[current=true]:text-white"
                           @if ($current) aria-current="true" @endif>
                            <span>{{ $label }}</span>
                            @if ($count !== null)
                                <span class="rounded-full bg-cream px-2 py-0.5 text-xs font-semibold text-ink">{{ $count }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        {{-- On wide screens every page fits the window: long lists scroll inside their card (x-dash.list).
             A full page (the "My farm" map) fills the space under the header and beside the menu. --}}
        <main @class(['min-w-0', 'px-4 py-8 sm:px-8 lg:flex lg:h-[calc(100dvh-4rem)] lg:flex-col lg:overflow-y-auto lg:py-6' => ! $full, 'relative h-[calc(100dvh-4rem-57px)] lg:h-[calc(100dvh-4rem)]' => $full])>
            @if (session('status'))
                <p @class(['rounded-xl bg-adopted-soft px-4 py-3 text-sm font-medium text-adopted ring-1 ring-adopted/20', 'mb-6' => ! $full, 'absolute inset-x-4 top-4 z-20 shadow-lg lg:start-auto lg:end-4 lg:w-96' => $full]) role="status">{{ session('status') }}</p>
            @endif
            @if ($errors->any())
                <p @class(['rounded-xl bg-harvest-soft px-4 py-3 text-sm font-medium text-harvest ring-1 ring-harvest/20', 'mb-6' => ! $full, 'absolute inset-x-4 top-4 z-20 shadow-lg lg:start-auto lg:end-4 lg:w-96' => $full]) role="alert">{{ $errors->first() }}</p>
            @endif
            {{ $slot }}
        </main>
    </div>
</body>
</html>
