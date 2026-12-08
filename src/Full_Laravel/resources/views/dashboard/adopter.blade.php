@php
    use App\Enums\PalmStatus;
    use App\Enums\PaymentStatus;
    $steps = __('site.dash.adopter.steps');
    $season = $adoptions->first()?->season() ?? now()->year + 1;
@endphp
<x-dash.shell :user="$user" :title="__('site.dash.adopter.title')" :nav="[
    ['overview', __('site.dash.nav.palms'), $adoptions->count()],
    ['on-map', __('site.dash.nav.on_map'), null],
    ['messages', __('site.dash.nav.messages'), $unread->sum() ?: null],
]">
    <div id="overview" class="scroll-mt-24 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold sm:text-3xl">{{ __('site.dash.adopter.title') }}</h1>
            <p class="mt-1 text-muted">{{ __('site.dash.adopter.lead') }}</p>
        </div>
        <a href="{{ route('home') }}" class="rounded-full border border-line bg-white px-4 py-2 text-sm font-semibold hover:bg-cream">{{ __('site.dash.adopter.adopt_more') }}</a>
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-dash.kpi :label="__('site.dash.adopter.count')" :value="$adoptions->count()" :sub="$adoptions->map(fn ($a) => $a->palm->label())->implode(', ')" />
        <x-dash.kpi :label="__('site.dash.adopter.farms')" :value="$farms->count()" :sub="$farms->map->tr('name')->implode(', ')" />
        <x-dash.kpi :label="__('site.dash.adopter.dates')" :value="__('site.dash.adopter.dates_value', ['kg' => rtrim(rtrim(number_format($datesKg, 1), '0'), '.')])" :sub="__('site.dash.adopter.dates_sub')" tone="adopted" />
        <x-dash.kpi :label="__('site.dash.adopter.visit')" :value="__('site.dash.adopter.visit_value', ['year' => $season])" :sub="__('site.dash.adopter.visit_sub')" tone="harvest" />
    </div>

    @if ($adoptions->isEmpty())
        <div class="mt-6 rounded-2xl border border-dashed border-line bg-white p-10 text-center">
            <x-palm-icon class="mx-auto size-14 text-adopted" />
            <h2 class="mt-4 text-lg font-bold">{{ __('site.dash.adopter.empty_title') }}</h2>
            <p class="mx-auto mt-2 max-w-md text-muted">{{ __('site.dash.adopter.empty') }}</p>
            <a href="{{ route('home') }}" class="mt-6 inline-block rounded-full bg-ink px-5 py-2.5 text-sm font-semibold text-white">{{ __('site.dash.back_to_map') }}</a>
        </div>
    @else
        <div class="mt-6 grid gap-6 xl:grid-cols-[1fr_440px]">
            <div class="grid content-start gap-5">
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
                            <a href="{{ request()->fullUrlWithQuery(['farm' => $palm->farm_id]) }}#messages" class="ms-auto hover:underline">{{ __('site.dash.adopter.message_farm') }} {{ app()->getLocale() === 'ar' ? '←' : '→' }}</a>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="grid content-start gap-6">
                <x-dash.card id="on-map" :title="__('site.dash.adopter.where')" :action="__('site.dash.back_to_map')" :action-href="route('home')">
                    <div class="px-4 pb-4"><div class="h-72 overflow-hidden rounded-xl" data-map='@json($map)' data-mode="mini"></div></div>
                </x-dash.card>

                @if ($chat)
                    <x-dash.card id="messages" :title="__('site.dash.chat.title')" class="overflow-hidden">
                        @if ($farms->count() > 1)
                            <div class="flex gap-2 overflow-x-auto px-5 pb-3">
                                @foreach ($farms as $f)
                                    <a href="{{ request()->fullUrlWithQuery(['farm' => $f->id]) }}#messages"
                                       @class(['flex shrink-0 items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-semibold', 'border-ink bg-ink text-white' => $f->is($farm), 'border-line hover:bg-cream' => ! $f->is($farm)])>
                                        {{ $f->tr('name') }}
                                        @if ($unread[$f->id] ?? 0)
                                            <span class="rounded-full bg-harvest px-1.5 text-[10px] text-white">{{ $unread[$f->id] }}</span>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        @endif
                        <div class="border-t border-line">
                            @include('dashboard._chat', [
                                'chat' => $chat,
                                'with' => $farm->owner,
                                'subtitle' => __('site.dash.chat.owner_of', ['farm' => $farm->tr('name')]),
                            ])
                        </div>
                    </x-dash.card>
                @endif
            </div>
        </div>
    @endif
</x-dash.shell>
