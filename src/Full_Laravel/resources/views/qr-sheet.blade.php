<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Palm QR codes</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-white p-6 text-stone-900">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4 print:hidden">
        <h1 class="text-xl font-semibold">Palm QR codes ({{ $locale === 'ar' ? 'Arabic' : 'English' }} links)</h1>
        <div class="flex gap-3 text-sm">
            <a class="underline" href="?lang={{ $locale === 'ar' ? 'en' : 'ar' }}">Switch to {{ $locale === 'ar' ? 'English' : 'Arabic' }} links</a>
            <button onclick="window.print()" class="rounded bg-amber-800 px-3 py-1 text-white">Print</button>
        </div>
    </div>
    <div class="grid grid-cols-2 gap-6 sm:grid-cols-3">
        @foreach ($palms as $item)
            <figure class="break-inside-avoid rounded-xl border-2 border-amber-800 p-4 text-center">
                <img src="{{ $item['svg'] }}" alt="QR code for {{ $item['url'] }}" class="mx-auto w-full max-w-48">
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
