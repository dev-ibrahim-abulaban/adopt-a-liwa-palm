<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('site.manage.nav.qr') }} · {{ $farm->tr('name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-white p-6 text-stone-900">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4 print:hidden">
        <div>
            <a href="{{ route('dashboard.palms.index', ['farm' => $farm->id]) }}" class="text-sm underline">{{ __('site.manage.back') }}</a>
            <h1 class="text-xl font-semibold">{{ __('site.manage.nav.qr') }} · {{ $farm->tr('name') }}</h1>
        </div>
        <form method="GET" class="flex flex-wrap items-center gap-3 text-sm">
            @if ($farms->count() > 1)
                <label class="sr-only" for="qr-farm">{{ __('site.manage.farm') }}</label>
                <select id="qr-farm" name="farm" class="rounded border px-2 py-1" onchange="this.form.submit()">
                    @foreach ($farms as $f)
                        <option value="{{ $f->id }}" @selected($f->is($farm))>{{ $f->tr('name') }}</option>
                    @endforeach
                </select>
            @endif
            <label class="sr-only" for="qr-lang">{{ __('site.manage.qr_links') }}</label>
            <select id="qr-lang" name="lang" class="rounded border px-2 py-1" onchange="this.form.submit()">
                <option value="ar" @selected($locale === 'ar')>{{ __('site.manage.qr_links_ar') }}</option>
                <option value="en" @selected($locale === 'en')>{{ __('site.manage.qr_links_en') }}</option>
            </select>
            <button type="button" onclick="window.print()" class="rounded bg-amber-800 px-3 py-1 text-white">{{ __('site.manage.print') }}</button>
        </form>
    </div>
    <div class="grid grid-cols-2 gap-6 sm:grid-cols-3">
        @foreach ($palms as $item)
            <figure class="break-inside-avoid rounded-xl border-2 border-amber-800 p-4 text-center">
                <img src="{{ $item['svg'] }}" alt="QR {{ $item['url'] }}" class="mx-auto w-full max-w-48">
                <figcaption class="mt-2">
                    <span class="block text-lg font-semibold">{{ $item['palm']->number }} · {{ $item['palm']->variety_en }}</span>
                    <span class="block text-lg" lang="ar" dir="rtl">{{ $item['palm']->variety_ar }}</span>
                    <span class="block text-sm text-stone-500">{{ $item['palm']->farm->name_en }}</span>
                    <span class="mt-1 block break-all text-xs text-stone-500">{{ $item['url'] }}</span>
                </figcaption>
            </figure>
        @endforeach
    </div>
</body>
</html>
