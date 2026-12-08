<x-layout>
    @php($total = array_sum($counts->all()))
    <section class="relative h-[calc(100svh-4rem)] min-h-[560px] overflow-hidden" aria-label="{{ __('site.map.title') }}">
        <div id="liwa-map" class="absolute inset-0 z-0" data-map='@json($map)' data-mode="home"></div>

        {{-- Search and status filters --}}
        <div class="pointer-events-none absolute inset-x-3 top-3 z-[500] flex flex-col gap-2 sm:inset-x-auto sm:start-5 sm:top-5 sm:w-[420px]">
            <label class="pointer-events-auto flex items-center gap-2 rounded-2xl border border-line bg-white px-4 py-3 shadow-lg shadow-black/5">
                <svg class="size-4 shrink-0 text-muted" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="9" cy="9" r="6"/><path d="m14 14 4 4" stroke-linecap="round"/></svg>
                <span class="sr-only">{{ __('site.map.search') }}</span>
                <input type="search" data-map-search placeholder="{{ __('site.map.search') }}" class="w-full bg-transparent text-sm outline-none placeholder:text-muted">
            </label>
            <div class="pointer-events-auto flex gap-1.5 overflow-x-auto pb-1" role="group" aria-label="{{ __('site.map.legend') }}">
                <button type="button" data-filter="all" aria-pressed="true"
                        class="shrink-0 rounded-full border border-line bg-white px-3 py-1.5 text-xs font-semibold shadow-sm aria-pressed:border-ink aria-pressed:bg-ink aria-pressed:text-white">
                    {{ __('site.map.all') }} · {{ $total }}
                </button>
                @foreach (\App\Enums\PalmStatus::cases() as $status)
                    <button type="button" data-filter="{{ $status->value }}" aria-pressed="false"
                            class="flex shrink-0 items-center gap-1.5 rounded-full border border-line bg-white px-3 py-1.5 text-xs font-semibold shadow-sm aria-pressed:border-ink aria-pressed:bg-ink aria-pressed:text-white">
                        <span class="size-2 rounded-full" style="background: {{ $status->hex() }}"></span>
                        {{ $status->getLabel() }} · {{ $counts[$status->value] ?? 0 }}
                    </button>
                @endforeach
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
            <div class="mt-2" data-card-badge></div>
            <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                <div><dt class="text-muted">{{ __('site.map.farm') }}</dt><dd class="font-semibold" data-card-farm></dd></div>
                <div><dt class="text-muted">{{ __('site.palm.variety') }}</dt><dd class="font-semibold" data-card-variety></dd></div>
            </dl>
            <div class="mt-5 grid gap-2">
                <a data-card-adopt href="#" class="rounded-full bg-ink px-4 py-2.5 text-center text-sm font-semibold text-white hover:bg-black">{{ __('site.map.adopt') }}</a>
                <a data-card-link href="#" class="rounded-full border border-line px-4 py-2.5 text-center text-sm font-semibold hover:bg-cream">{{ __('site.map.open_palm') }}</a>
            </div>
        </aside>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-16 sm:py-20">
        <p class="text-sm font-medium text-adopted">{{ __('site.home.eyebrow') }}</p>
        <h1 class="mt-3 text-4xl font-bold tracking-tight sm:text-5xl">{{ __('site.home.title') }}</h1>
        <p class="mt-4 max-w-2xl text-xl text-muted">{{ __('site.home.lead') }}</p>
        @if ($farm?->is_sample)
            <p class="mt-6 inline-block rounded-lg bg-available-soft px-4 py-2 text-sm text-[#8a6210] ring-1 ring-available/30">{{ __('site.home.sample') }}</p>
        @endif
    </section>

    <section id="how" class="scroll-mt-16 border-y border-line bg-white">
        <div class="mx-auto max-w-6xl px-4 py-14">
            <h2 class="text-2xl font-semibold">{{ __('site.home.steps_title') }}</h2>
            <ol class="mt-8 grid gap-6 sm:grid-cols-3">
                @foreach (__('site.home.steps') as $step)
                    <li class="rounded-xl border border-stone-200 p-5">
                        <span class="text-sm font-semibold text-amber-700">{{ $loop->iteration }}</span>
                        <h3 class="mt-2 font-semibold">{{ $step['title'] }}</h3>
                        <p class="mt-2 text-sm text-stone-600">{{ $step['body'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    <section id="palms" class="mx-auto max-w-6xl scroll-mt-20 px-4 py-14">
        <h2 class="text-2xl font-semibold">{{ __('site.home.palms_title') }}</h2>
        <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($palms as $palm)
                <a href="{{ route('palms.show', $palm) }}" class="group overflow-hidden rounded-xl border border-stone-200 bg-white transition-shadow hover:shadow-md">
                    <x-palm-picture :palm="$palm" class="aspect-[4/3] w-full" />
                    <div class="flex flex-col gap-1 p-4">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="font-semibold group-hover:text-amber-900">{{ $palm->tr('variety') }} · {{ __('site.palm.palm') }} {{ $palm->number }}</h3>
                            @if ($palm->farm->is_sample)
                                <x-sample-badge />
                            @endif
                        </div>
                        <p class="text-sm text-stone-600">{{ $palm->tr('story') }}</p>
                        @unless ($palm->isAvailable())
                            <p class="mt-1 text-xs font-medium text-stone-500">{{ $palm->status->getLabel() }}</p>
                        @endunless
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    @if ($updates->isNotEmpty())
        <section class="border-t border-stone-200 bg-white">
            <div class="mx-auto max-w-6xl px-4 py-14">
                <h2 class="text-2xl font-semibold">{{ __('site.home.updates_title') }}</h2>
                <div class="mt-6 grid gap-6 sm:grid-cols-3">
                    @foreach ($updates as $update)
                        @include('site._update', ['update' => $update])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <div class="mx-auto max-w-6xl px-4 py-14">
        @include('site._harvest')
    </div>
</x-layout>
