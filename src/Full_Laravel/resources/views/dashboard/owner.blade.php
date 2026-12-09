@php
    use App\Models\FarmRequest;
    $counts = isset($palms) ? $palms->countBy(fn ($p) => $p->status->value) : collect();
    $unreadTotal = $inbox->sum('unread');
    $titles = [
        'overview' => $farm?->tr('name'),
        'farm' => __('site.dash.nav.farm'),
        'claim' => __('site.claim.title'),
    ];
@endphp
<x-dash.shell :user="$user" :title="$titles[$section]" :nav="$nav" :full="$section === 'farm'">
    @if ($section !== 'farm')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-bold sm:text-3xl">{{ $titles[$section] }}</h1>
                @if ($section === 'overview' && $farm->is_sample) <x-sample-badge /> @endif
            </div>
            @if ($section === 'overview')
                <p class="mt-1 text-muted">{{ __('site.dash.owner.lead') }}</p>
            @elseif ($section === 'claim')
                <p class="mt-1 max-w-3xl text-muted">{{ __('site.claim.lead') }}</p>
            @endif
        </div>
        @if ($section !== 'claim' && $farms->count() > 1)
            <form method="GET" class="flex items-center gap-2 text-sm">
                <label for="farm-switch" class="text-muted">{{ __('site.dash.owner.farm_switch') }}</label>
                <select id="farm-switch" name="farm" data-autosubmit class="rounded-full border border-line bg-white px-3 py-2">
                    @foreach ($farms as $f)
                        <option value="{{ $f->id }}" @selected($f->is($farm))>{{ $f->tr('name') }}</option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>
    @endif

    @if ($section === 'overview')
        <div class="mt-6">@include('dashboard._scan', ['farm' => $farm])</div>
        <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-dash.kpi :label="__('site.dash.owner.palms')" :value="$palms->count()"
                        :sub="__('site.dash.owner.palms_sub', ['adopted' => ($counts['adopted'] ?? 0) + ($counts['harvest'] ?? 0), 'available' => $counts['available'] ?? 0])" />
            <x-dash.kpi :label="__('site.dash.owner.paid')" :value="'AED '.number_format($paidAed)" :sub="__('site.dash.owner.paid_sub', ['count' => $paidCount])" tone="adopted" />
            <x-dash.kpi :label="__('site.dash.owner.harvest')" :value="$counts['harvest'] ?? 0" :sub="__('site.dash.owner.harvest_sub')" tone="harvest" />
            <x-dash.kpi :label="__('site.dash.owner.messages')" :value="$unreadTotal" :sub="trans_choice('site.dash.owner.messages_sub', $inbox->count())" />
        </div>
        <x-dash.card :title="__('site.dash.chat.title')" :action="__('site.dash.chat.open')" :action-href="route('dashboard.messages')" class="mt-6 overflow-hidden">
            @include('dashboard._inbox', ['inbox' => $inbox->take(5), 'open' => null])
        </x-dash.card>
    @endif

    @if ($section === 'farm')
        @php
            $statuses = \App\Enums\PalmStatus::cases();
            $sorted = $palms->sortBy('number');
        @endphp
        <div class="absolute inset-0" data-farm-map
             data-text='@json(['shown' => __('site.farm_map.shown'), 'loading' => __('site.farm_map.loading'), 'error' => __('site.farm_map.error')])'
             data-colors='@json(collect($statuses)->mapWithKeys(fn ($s) => [$s->value => $s->hex()]))'>
            <div class="absolute inset-0 isolate z-0" data-map='@json(['focusBoundary' => true] + $map)' data-mode="farm"
                 role="region" aria-label="{{ __('site.dash.nav.on_map') }}"></div>

            <aside data-farm-panel data-open="false" aria-label="{{ __('site.farm_map.list') }}"
                   class="absolute inset-x-0 bottom-0 z-10 flex max-h-[45%] flex-col rounded-t-3xl bg-white shadow-2xl ring-1 ring-line transition-[max-height] data-[open=true]:max-h-[80%]
                          lg:inset-x-auto lg:start-3 lg:top-3 lg:bottom-3 lg:max-h-none lg:w-[400px] lg:rounded-3xl lg:data-[open=true]:max-h-none">
                <button type="button" data-sheet-toggle class="mx-auto flex h-5 w-16 shrink-0 items-center justify-center lg:hidden" aria-label="{{ __('site.farm_map.resize') }}">
                    <span class="h-1.5 w-10 rounded-full bg-line"></span>
                </button>
                <div class="shrink-0 border-b border-line p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h1 class="truncate text-lg font-bold">{{ $farm->tr('name') }}</h1>
                            <p class="text-xs text-muted" data-palm-count aria-live="polite"></p>
                        </div>
                        <a href="{{ route('dashboard.farms.edit', $farm) }}" class="shrink-0 rounded-full border border-line px-3 py-1.5 text-xs font-semibold hover:bg-cream">{{ __('site.manage.farms.edit') }}</a>
                    </div>
                    @if ($farms->count() > 1)
                        <form method="GET" class="mt-3">
                            <label for="farm-switch" class="sr-only">{{ __('site.dash.owner.farm_switch') }}</label>
                            <select id="farm-switch" name="farm" data-autosubmit class="w-full rounded-full border border-line bg-white px-3 py-2 text-sm">
                                @foreach ($farms as $f)
                                    <option value="{{ $f->id }}" @selected($f->is($farm))>{{ $f->tr('name') }}</option>
                                @endforeach
                            </select>
                        </form>
                    @endif
                    <div class="mt-3 flex gap-2">
                        <label for="palm-search" class="sr-only">{{ __('site.manage.search') }}</label>
                        <input id="palm-search" type="search" data-palm-search placeholder="{{ __('site.farm_map.search') }}"
                               class="min-w-0 flex-1 rounded-full border border-line bg-white px-3.5 py-2 text-sm">
                        <label for="palm-filter" class="sr-only">{{ __('site.dash.owner.status') }}</label>
                        <select id="palm-filter" data-palm-filter class="rounded-full border border-line bg-white px-3 py-2 text-sm">
                            <option value="">{{ __('site.farm_map.all') }}</option>
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" data-label="{{ $status->getLabel() }}">{{ $status->getLabel() }} · {{ $counts[$status->value] ?? 0 }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain" data-panel-scroll>
                    <section data-card hidden class="border-b border-line bg-cream/60 p-4" aria-live="polite">
                        <button type="button" data-card-back class="mb-3 inline-flex items-center gap-1.5 rounded-full border border-line bg-white px-3 py-1.5 text-xs font-semibold hover:bg-cream">
                            <span aria-hidden="true">{{ app()->getLocale() === 'ar' ? '→' : '←' }}</span> {{ __('site.farm_map.back') }}
                        </button>
                        <p data-card-flash hidden role="status"></p>
                        <div data-card-slot></div>
                    </section>
                    <p data-card-hint class="px-4 pt-3 text-xs text-muted">{{ __('site.farm_map.hint') }}</p>
                    <ul class="divide-y divide-line" data-palm-list>
                        @foreach ($sorted as $palm)
                            @php
                                $adoption = $palm->activeAdoption;
                                $who = $adoption ? ($adoption->adopter?->name ?? $adoption->visitor_name) : '';
                                $base = trim(__('site.palm.palm').' '.$palm->number.' '.$palm->code.' '.$palm->variety_en.' '.$palm->variety_ar);
                            @endphp
                            <li>
                                <button type="button" data-palm-row data-id="{{ $palm->id }}" data-n="{{ $palm->number }}" data-s="{{ $palm->status->value }}"
                                        data-url="{{ route('dashboard.farm.palm', $palm) }}" data-base="{{ $base }}" data-q="{{ mb_strtolower($base.' '.$who) }}"
                                        class="flex w-full items-center gap-3 px-4 py-2.5 text-start text-sm hover:bg-cream aria-[current=true]:bg-adopted-soft">
                                    <span data-row-dot class="size-3 shrink-0 rounded-full ring-2 ring-white" style="background: {{ $palm->status->hex() }}"></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block font-semibold">{{ __('site.palm.palm') }} {{ $palm->number }} · <span class="font-normal">{{ $palm->tr('variety') }}</span></span>
                                        @if ($palm->code) <span class="block font-mono text-[11px] text-muted" dir="ltr">{{ $palm->code }}</span> @endif
                                    </span>
                                    <span data-row-adopter class="max-w-[8rem] truncate text-xs text-muted">{{ $who ?: '—' }}</span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                    <p data-list-empty hidden class="px-4 py-8 text-center text-sm text-muted">{{ __('site.farm_map.none') }}</p>
                </div>
            </aside>
        </div>
    @endif

    @if ($section === 'claim')
        @php
            $waiting = $claims->firstWhere('status', FarmRequest::PENDING);
            $last = $claims->first();
        @endphp
        @if ($farms->isEmpty() && ! $waiting)
            <p class="mt-4 text-sm font-semibold text-muted">{{ __('site.dash.no_farm') }}</p>
        @endif

        @foreach ($claims->take(3) as $claim)
            @if ($claim->status === FarmRequest::PENDING)
                <div class="mt-6 rounded-2xl border border-harvest/30 bg-harvest-soft p-5" role="status">
                    <p class="font-bold text-harvest">{{ __('site.claim.pending_title') }}</p>
                    <p class="mt-1 text-sm">{{ __('site.claim.pending_body', ['number' => $claim->plot?->plot_number, 'farm' => $claim->farm_name, 'date' => $claim->created_at->diffForHumans()]) }}</p>
                    @if ($claim->proof_path)
                        <a href="{{ route('dashboard.requests.proof', $claim) }}" target="_blank" rel="noopener" class="mt-2 inline-block text-sm font-semibold text-adopted hover:underline" dir="ltr">{{ $claim->proof_name }}</a>
                    @endif
                </div>
            @elseif ($claim->status === FarmRequest::APPROVED)
                <div class="mt-6 rounded-2xl border border-adopted/30 bg-adopted-soft p-5">
                    <p class="font-bold text-adopted">{{ __('site.claim.approved_title') }}</p>
                    <p class="mt-1 text-sm">{{ __('site.claim.approved_body', ['number' => $claim->plot?->plot_number]) }}</p>
                </div>
            @elseif ($claim->is($last))
                <div class="mt-6 rounded-2xl border border-line bg-white p-5">
                    <p class="font-bold">{{ __('site.claim.rejected_title') }}</p>
                    <p class="mt-1 text-sm">{{ __('site.claim.rejected_reason', ['reason' => $claim->reject_reason]) }}</p>
                    <p class="mt-1 text-sm text-muted">{{ __('site.claim.try_again') }}</p>
                </div>
            @endif
        @endforeach

        @unless ($waiting)
            <form method="POST" action="{{ route('dashboard.claim') }}" enctype="multipart/form-data" class="mt-6 grid gap-6 rounded-3xl border border-line bg-white p-5 sm:p-6 lg:grid-cols-[1fr_1.3fr]">
                @csrf
                <div class="grid content-start gap-5">
                    <div class="flex flex-wrap items-end gap-3">
                        <div class="w-40">
                            <x-field name="plot_number" type="number" min="1" inputmode="numeric" :label="__('site.plots.number')" required data-plot-input />
                        </div>
                        <p class="pb-2 text-sm font-semibold text-adopted" data-plot-status data-template="{{ __('site.plots.picked') }}" aria-live="polite"></p>
                    </div>
                    <x-field name="farm_name" :label="__('site.claim.farm_name')" required />
                    <x-field name="area" :label="__('site.claim.area')" />
                    <div>
                        <label for="proof" class="block text-sm font-medium text-stone-800">{{ __('site.claim.proof') }}</label>
                        <input id="proof" name="proof" type="file" required accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/*"
                               class="mt-1 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm file:me-3 file:rounded-full file:border-0 file:bg-cream file:px-3 file:py-1.5 file:text-sm file:font-semibold"
                               @error('proof') aria-invalid="true" @enderror>
                        <p class="mt-1 text-xs text-stone-500">{{ __('site.claim.proof_hint') }}</p>
                        @error('proof') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="note" class="block text-sm font-medium">{{ __('site.claim.note') }}</label>
                        <textarea id="note" name="note" rows="3" maxlength="1000" class="mt-1 block w-full rounded-lg border border-stone-300 px-3 py-2">{{ old('note') }}</textarea>
                    </div>
                    <div>
                        <button type="submit" class="rounded-full bg-ink px-6 py-3 font-semibold text-white hover:bg-black">{{ __('site.claim.submit') }}</button>
                    </div>
                </div>
                <div>
                    <div class="h-[460px] overflow-hidden rounded-2xl ring-1 ring-line" data-draw data-plot-input-for="#plot_number"
                         data-imagery='@json($imagery)' data-plots='@json($plots)'></div>
                    <p class="mt-2 text-xs text-muted">{{ __('site.claim.map_hint') }}</p>
                </div>
            </form>
        @endunless
    @endif
</x-dash.shell>
