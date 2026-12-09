<x-layout :title="__('site.certificate.title')">
    <div class="mx-auto max-w-3xl px-4 py-12 print:py-0">
        <article class="rounded-3xl border-4 border-double border-amber-700 bg-white p-8 text-center sm:p-14">
            <x-palm-icon class="mx-auto h-14 w-14 text-amber-800" />
            <p class="mt-4 text-sm font-medium text-amber-800">{{ __('site.meta.title') }}</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight sm:text-4xl">{{ __('site.certificate.title') }}</h1>
            <p class="mx-auto mt-8 max-w-lg text-xl leading-relaxed text-stone-800">
                {{ __('site.certificate.body', ['name' => $adoption->displayName(), 'palm' => $palm->label(), 'farm' => $farm->tr('name')]) }}
            </p>
            <p class="mt-6 text-stone-600">{{ __('site.certificate.season', ['year' => $adoption->season()]) }}</p>
            <p class="mt-1 text-sm text-stone-500">{{ $adoption->confirmed_at->locale(app()->getLocale())->translatedFormat('j F Y') }}</p>
            @if ($farm->is_sample)
                <p class="mt-8 text-xs text-stone-500">{{ __('site.certificate.sample_note') }}</p>
            @endif
        </article>

        <div class="mt-6 text-center print:hidden">
            <button onclick="window.print()" class="rounded-lg border border-stone-300 bg-white px-5 py-2.5 font-medium hover:bg-stone-100">{{ __('site.certificate.print') }}</button>
        </div>

        <div class="mt-10 print:hidden">
            @include('site._harvest', ['adoption' => $adoption])
        </div>
    </div>
</x-layout>
