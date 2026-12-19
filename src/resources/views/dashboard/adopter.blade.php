@php
    use App\Enums\PalmStatus;
    use App\Enums\PaymentStatus;
    $steps = __('site.dash.adopter.steps');
    $season = $adoptions->first()?->season() ?? now()->year + 1;
@endphp
<x-dash.shell :user="$user" :title="match ($section) { 'map' => __('site.dash.adopter.where'), 'stats' => __('site.dash.adopter.stats_title'), default => __('site.dash.adopter.title') }" :nav="$nav">
    @if ($section === 'map')
        {{-- One header row: the title, the palms switch in the middle, and the way back. --}}
        <section class="flex flex-col rounded-2xl border border-line bg-white lg:min-h-0 lg:flex-1">
            <header class="grid shrink-0 grid-cols-[1fr_auto_1fr] items-center gap-3 px-5 pt-5 pb-3 max-sm:grid-cols-2">
                <h1 class="text-xl font-bold sm:text-2xl">{{ __('site.dash.adopter.where') }}</h1>
                <div data-mine-toggle hidden role="group" aria-label="{{ __('site.dash.adopter.show') }}" class="flex justify-self-center rounded-full border border-line bg-cream p-0.5 text-sm font-semibold max-sm:order-last max-sm:col-span-2">
                    <button type="button" data-mine-only="1" aria-pressed="true" class="rounded-full px-3.5 py-1.5 text-muted aria-pressed:bg-ink aria-pressed:text-white">{{ __('site.dash.adopter.mine_only') }}</button>
                    <button type="button" data-mine-only="0" aria-pressed="false" class="rounded-full px-3.5 py-1.5 text-muted aria-pressed:bg-ink aria-pressed:text-white">{{ __('site.dash.adopter.all_palms') }}</button>
                </div>
                <a href="{{ route('home') }}" class="justify-self-end text-sm font-semibold text-adopted hover:underline">{{ __('site.dash.back_to_map') }}</a>
            </header>
            <div class="flex flex-col px-4 pb-4 lg:min-h-0 lg:flex-1"><div class="h-[calc(100dvh-21.5rem)] min-h-[320px] sm:h-[calc(100dvh-17rem)] overflow-hidden rounded-xl lg:h-auto lg:min-h-0 lg:flex-1" data-map='@json($map)' data-mode="mini"></div></div>
        </section>
    @elseif ($section === 'stats')
        <x-dash.heading :title="__('site.dash.adopter.stats_title')" :lead="__('site.dash.adopter.stats_lead')" />

        <div class="mt-6 grid shrink-0 gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-5">
            <x-dash.kpi :label="__('site.dash.adopter.count')" :value="$adoptions->count()" :sub="$adoptions->map(fn ($a) => $a->palm->label())->implode(', ')" />
            <x-dash.kpi :label="__('site.dash.adopter.farms')" :value="$farms->count()" :sub="$farms->map->tr('name')->implode(', ')" />
            <x-dash.kpi :label="__('site.dash.adopter.paid_total')" :value="'AED '.number_format($paidAed)" :sub="__('site.dash.owner.paid_sub', ['count' => $paidCount])" tone="adopted" />
            <x-dash.kpi :label="__('site.dash.adopter.dates')" :value="__('site.dash.adopter.dates_value', ['kg' => rtrim(rtrim(number_format($datesKg, 1), '0'), '.')])" :sub="__('site.dash.adopter.dates_sub')" tone="adopted" />
            <x-dash.kpi :label="__('site.dash.adopter.visit')" :value="__('site.dash.adopter.visit_value', ['year' => $season])" :sub="__('site.dash.adopter.visit_sub')" tone="harvest" />
        </div>

        @if ($adoptions->isNotEmpty())
            <section class="mt-6 flex flex-col rounded-2xl border border-line bg-white pt-5 lg:min-h-0 lg:flex-1">
                <h2 class="px-5 pb-3 text-base font-bold">{{ __('site.dash.adopter.per_palm') }}</h2>
                <div class="overflow-x-auto lg:min-h-0 lg:flex-1 lg:overflow-y-auto">
                    <table class="w-full min-w-[40rem] text-sm">
                        <thead class="sticky top-0 z-10 bg-cream text-start text-xs text-muted">
                            <tr>
                                @foreach (['palm', 'farm', 'plan', 'amount', 'status', 'since'] as $col)
                                    <th class="px-5 py-3 text-start font-semibold">{{ __('site.dash.adopter.col_'.$col) }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($adoptions as $adoption)
                                <tr>
                                    <td class="px-5 py-3 font-semibold"><a href="{{ route('palms.show', $adoption->palm) }}" class="hover:underline">{{ $adoption->palm->label() }}</a></td>
                                    <td class="px-5 py-3">{{ $adoption->palm->farm->tr('name') }}</td>
                                    <td class="px-5 py-3">{{ $adoption->plan?->tr('name') }}</td>
                                    <td class="px-5 py-3" dir="ltr">AED {{ number_format((float) $adoption->amount_aed) }}</td>
                                    <td class="px-5 py-3">{{ $adoption->payment_status->getLabel() }}</td>
                                    <td class="px-5 py-3 text-muted">{{ $adoption->created_at->translatedFormat('j M Y') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    @else
    <div class="flex shrink-0 flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold sm:text-3xl">{{ __('site.dash.adopter.title') }}</h1>
            <p class="mt-1 text-muted">{{ __('site.dash.adopter.lead') }}</p>
        </div>
        <a href="{{ route('home') }}" class="rounded-full border border-line bg-white px-4 py-2 text-sm font-semibold hover:bg-cream">{{ __('site.dash.adopter.adopt_more') }}</a>
    </div>

    @if ($adoptions->isEmpty())
        <div class="mt-6 rounded-2xl border border-dashed border-line bg-white p-10 text-center">
            <x-palm-icon class="mx-auto size-14 text-adopted" />
            <h2 class="mt-4 text-lg font-bold">{{ __('site.dash.adopter.empty_title') }}</h2>
            <p class="mx-auto mt-2 max-w-md text-muted">{{ __('site.dash.adopter.empty') }}</p>
            <a href="{{ route('home') }}" class="mt-6 inline-block rounded-full bg-ink px-5 py-2.5 text-sm font-semibold text-white">{{ __('site.dash.back_to_map') }}</a>
        </div>
    @else
        <div class="mt-6 grid content-start gap-5 2xl:grid-cols-2">
                @foreach ($adoptions as $adoption)
                    @php
                        $palm = $adoption->palm;
                        $paid = $adoption->payment_status === PaymentStatus::Confirmed;
                        $current = ! $paid ? 0 : ($palm->status === PalmStatus::Harvest ? 3 : 2);
                        $update = $palm->updates->first();
                    @endphp
                    <article class="rounded-2xl border border-line bg-white p-5">
                        <div class="flex flex-col gap-5 sm:flex-row">
                            <div class="grid size-36 shrink-0 place-items-center rounded-2xl bg-gradient-to-b from-sand to-dune text-adopted">
                                <x-palm-icon class="size-20" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-xl font-bold">{{ __('site.palm.palm') }} {{ $palm->number }}</h2>
                                    @if ($palm->farm->is_sample) <x-sample-badge /> @endif
                                </div>
                                <p class="text-sm text-muted">{{ $palm->tr('variety') }} · {{ $palm->farm->tr('name') }}</p>
                                @if ($palm->code) <p class="font-mono text-xs text-muted" dir="ltr">{{ $palm->code }}</p> @endif
                                <x-status-badge :status="$paid ? $palm->status : PalmStatus::Reserved" :label="$paid ? null : $adoption->payment_status->getLabel()" class="mt-2" />
                                <p class="mt-4 text-xs font-semibold text-muted">{{ __('site.dash.adopter.latest') }}@if ($update) · {{ $update->created_at->diffForHumans() }}@endif</p>
                                <p class="mt-1 text-sm">{{ $update ? $update->tr('text') : __('site.dash.adopter.no_update') }}</p>
                            </div>
                        </div>

                        <ol class="mt-6 grid grid-cols-5" aria-label="{{ __('site.dash.adopter.title') }}">
                            @foreach (array_values($steps) as $i => $label)
                                <li class="relative flex flex-col items-center text-center">
                                    @if ($i > 0)
                                        <span @class(['absolute top-[9px] h-1 w-full -translate-x-1/2 rtl:translate-x-1/2', 'bg-adopted' => $i <= $current, 'bg-line' => $i > $current]) aria-hidden="true"></span>
                                    @endif
                                    <span @class([
                                        'relative z-10 rounded-full ring-4 ring-white',
                                        'size-5' => $i === $current, 'size-3.5 mt-[3px]' => $i !== $current,
                                        'bg-harvest' => $i === $current && $current === 3,
                                        'bg-adopted' => $i <= $current && ! ($i === $current && $current === 3),
                                        'bg-white border-2 border-line' => $i > $current,
                                    ]) @if ($i === $current) aria-current="step" @endif></span>
                                    <span @class(['mt-2 text-[11px] sm:text-xs', 'font-bold text-ink' => $i === $current, 'text-ink' => $i < $current, 'text-muted' => $i > $current])>{{ $label }}</span>
                                </li>
                            @endforeach
                        </ol>

                        <div class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2 border-t border-line pt-4 text-sm font-semibold">
                            <a href="{{ route('palms.show', $palm) }}" class="text-adopted hover:underline">{{ __('site.dash.adopter.palm_page') }}</a>
                            @if ($paid)
                                <a href="{{ route('adoptions.show', $adoption) }}" class="text-adopted hover:underline">{{ __('site.dash.adopter.certificate') }}</a>
                            @endif
                            <a href="{{ route('dashboard.messages', ['farm' => $palm->farm_id, 'adopter' => $user->id]) }}" class="ms-auto hover:underline">{{ __('site.dash.adopter.message_farm') }} {{ app()->getLocale() === 'ar' ? '←' : '→' }}</a>
                        </div>
                    </article>
                @endforeach
        </div>
    @endif
    @endif
</x-dash.shell>
