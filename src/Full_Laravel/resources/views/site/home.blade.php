<x-layout :footer="false">
    @php($total = array_sum($counts->all()))
    <section class="relative h-[calc(100svh-4rem)] min-h-[480px] overflow-hidden" aria-label="{{ __('site.map.title') }}">
        <div id="liwa-map" class="absolute inset-0 z-0" data-map='@json($map)' data-mode="home"></div>

        {{-- Search and status filters --}}
        <div class="pointer-events-none absolute inset-x-3 top-3 z-[500] flex flex-col gap-2 sm:inset-x-auto sm:start-5 sm:top-5 sm:w-[480px]">
            <div class="pointer-events-auto relative flex items-stretch rounded-2xl border border-line bg-white shadow-lg shadow-black/5">
                <label class="flex min-w-0 flex-1 items-center gap-2 ps-4 pe-2 py-3">
                    <svg class="size-4 shrink-0 text-muted" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="9" cy="9" r="6"/><path d="m14 14 4 4" stroke-linecap="round"/></svg>
                    <span class="sr-only">{{ __('site.map.search') }}</span>
                    <input type="search" data-map-search placeholder="{{ __('site.map.search') }}" class="w-full min-w-0 bg-transparent text-sm outline-none placeholder:text-muted">
                </label>
                <div class="flex shrink-0 items-center border-s border-line p-1.5" data-status-menu>
                    <button type="button" data-status-toggle aria-haspopup="listbox" aria-expanded="false" aria-label="{{ __('site.map.legend') }}"
                            class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold hover:bg-cream focus-visible:outline-2 focus-visible:outline-adopted">
                        <span data-status-dot class="size-2.5 rounded-full bg-ink"></span>
                        <span data-status-label class="whitespace-nowrap">{{ __('site.map.all') }} · {{ $total }}</span>
                        <svg class="size-3 text-muted" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m3 4.5 3 3 3-3" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                    <ul data-status-list role="listbox" hidden aria-label="{{ __('site.map.legend') }}"
                        class="absolute end-0 top-full z-10 mt-2 w-60 rounded-2xl border border-line bg-white p-1.5 shadow-xl shadow-black/10">
                        <li role="option" tabindex="-1" aria-selected="true" data-filter="all" data-color="#1F2A1D"
                            class="flex cursor-pointer items-center justify-between gap-3 rounded-xl px-3 py-2.5 text-sm hover:bg-cream focus:bg-cream focus:outline-none aria-selected:font-semibold">
                            <span class="flex items-center gap-2.5"><span class="size-2.5 rounded-full bg-ink"></span><span data-option-label>{{ __('site.map.all') }}</span></span>
                            <span class="tabular-nums text-muted" data-option-count>{{ $total }}</span>
                        </li>
                        @foreach (\App\Enums\PalmStatus::cases() as $status)
                            <li role="option" tabindex="-1" aria-selected="false" data-filter="{{ $status->value }}" data-color="{{ $status->hex() }}"
                                class="flex cursor-pointer items-center justify-between gap-3 rounded-xl px-3 py-2.5 text-sm hover:bg-cream focus:bg-cream focus:outline-none aria-selected:font-semibold">
                                <span class="flex items-center gap-2.5"><span class="size-2.5 rounded-full" style="background: {{ $status->hex() }}"></span><span data-option-label>{{ $status->getLabel() }}</span></span>
                                <span class="tabular-nums text-muted" data-option-count>{{ $counts[$status->value] ?? 0 }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <p data-map-empty hidden class="pointer-events-auto rounded-xl bg-white px-4 py-2 text-sm text-muted shadow">{{ __('site.map.no_results') }}</p>
        </div>

        {{-- Legend --}}
        <div class="absolute bottom-5 start-5 z-[500] hidden w-56 rounded-2xl border border-line bg-white p-4 shadow-lg shadow-black/5 sm:block">
            <p class="text-sm font-bold">{{ __('site.map.legend') }}</p>
            <ul class="mt-3 space-y-2 text-sm">
                @foreach (\App\Enums\PalmStatus::cases() as $status)
                    <li class="flex items-center justify-between">
                        <span class="flex items-center gap-2"><span class="size-2.5 rounded-full" style="background: {{ $status->hex() }}"></span>{{ $status->getLabel() }}</span>
                        <span class="font-semibold tabular-nums">{{ $counts[$status->value] ?? 0 }}</span>
                    </li>
                @endforeach
            </ul>
            @if ($farms->contains('is_sample', true))
                <p class="mt-3 border-t border-line pt-3 text-xs text-muted">{{ __('site.map.sample_note') }}</p>
            @endif
        </div>

        {{-- The palm the visitor tapped, filled in by the map script --}}
        <aside data-palm-card hidden
               class="absolute inset-x-3 bottom-3 z-[600] rounded-3xl border border-line bg-white p-5 shadow-2xl shadow-black/10 sm:inset-x-auto sm:end-5 sm:top-5 sm:bottom-auto sm:w-[340px]">
            <button type="button" data-card-close class="absolute end-4 top-4 grid size-8 place-items-center rounded-full text-muted hover:bg-cream" aria-label="{{ __('site.map.close') }}">
                <svg viewBox="0 0 16 16" class="size-4" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m4 4 8 8M12 4l-8 8" stroke-linecap="round"/></svg>
            </button>
            <div class="grid h-36 place-items-center rounded-2xl bg-gradient-to-b from-sand to-dune text-adopted">
                <x-palm-icon class="size-20" />
            </div>
            <div class="mt-4 flex items-center gap-2">
                <h2 class="text-xl font-bold" data-card-title></h2>
                <x-sample-badge data-card-sample />
            </div>
            <p class="font-mono text-xs text-muted" dir="ltr" data-card-code></p>
            <div class="mt-2" data-card-badge></div>
            <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                <div><dt class="text-muted">{{ __('site.map.farm') }}</dt><dd class="font-semibold" data-card-farm></dd></div>
                <div><dt class="text-muted">{{ __('site.palm.variety') }}</dt><dd class="font-semibold" data-card-variety></dd></div>
            </dl>
            <p data-card-note hidden class="mt-4 rounded-xl bg-cream px-3 py-2 text-sm text-muted ring-1 ring-line"></p>
            <div class="mt-5 grid gap-2">
                <a data-card-adopt href="#" class="rounded-full bg-ink px-4 py-2.5 text-center text-sm font-semibold text-white hover:bg-black">{{ __('site.map.adopt') }}</a>
                <a data-card-link href="#" class="rounded-full border border-line px-4 py-2.5 text-center text-sm font-semibold hover:bg-cream">{{ __('site.map.open_palm') }}</a>
            </div>
        </aside>
    </section>

</x-layout>
