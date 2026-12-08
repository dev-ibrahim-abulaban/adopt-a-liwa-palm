@php
    use App\Enums\PalmStatus;
    $counts = $palms->countBy(fn ($p) => $p->status->value);
    $unreadTotal = $inbox->sum('unread');
@endphp
<x-dash.shell :user="$user" :title="$farm->tr('name')" :nav="[
    ['overview', __('site.dash.nav.overview'), null],
    ['palms', __('site.dash.nav.palms'), $palms->count()],
    ['requests', __('site.dash.nav.requests'), $pending->count()],
    [route('dashboard.messages'), __('site.dash.nav.messages'), $unreadTotal ?: null],
    ['on-map', __('site.dash.nav.on_map'), null],
]">
    <div id="overview" class="scroll-mt-24 flex flex-wrap items-end justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-bold sm:text-3xl">{{ $farm->tr('name') }}</h1>
                @if ($farm->is_sample) <x-sample-badge /> @endif
            </div>
            <p class="mt-1 text-muted">{{ __('site.dash.owner.lead') }}</p>
        </div>
        @include('dashboard._scan', ['farm' => $farm])
        @if ($farms->count() > 1)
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

    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-dash.kpi :label="__('site.dash.owner.palms')" :value="$palms->count()"
                    :sub="__('site.dash.owner.palms_sub', ['adopted' => ($counts['adopted'] ?? 0) + ($counts['harvest'] ?? 0), 'available' => $counts['available'] ?? 0])" />
        <x-dash.kpi :label="__('site.dash.owner.paid')" :value="'AED '.number_format($paidAed)" :sub="__('site.dash.owner.paid_sub', ['count' => $paidCount])" tone="adopted" />
        <x-dash.kpi :label="__('site.dash.owner.harvest')" :value="$counts['harvest'] ?? 0" :sub="__('site.dash.owner.harvest_sub')" tone="harvest" />
        <x-dash.kpi :label="__('site.dash.owner.messages')" :value="$unreadTotal" :sub="trans_choice('site.dash.owner.messages_sub', $inbox->count())" />
    </div>

    <div class="mt-6 grid items-start gap-6 xl:grid-cols-[1fr_420px] [&>*]:min-w-0">
        <x-dash.card id="palms" :title="__('site.dash.owner.table')">
            <p class="px-5 pb-3 text-xs text-muted">{{ __('site.dash.owner.change_hint') }}</p>
            <div class="max-h-[640px] overflow-auto">
                <table class="w-full min-w-[620px] text-sm">
                    <thead class="sticky top-0 z-10 bg-cream text-xs text-muted">
                        <tr>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.dash.owner.palm') }}</th>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.dash.owner.variety') }}</th>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.dash.owner.adopter') }}</th>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.dash.owner.status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($palms as $palm)
                            @php($options = $palm->allowedStatuses())
                            <tr>
                                <td class="px-5 py-2.5 font-semibold">
                                    <a href="{{ route('palms.show', $palm) }}" class="hover:text-adopted">{{ __('site.palm.palm') }} {{ $palm->number }}</a>
                                    @if ($palm->code) <span class="block font-mono text-[11px] font-normal text-muted" dir="ltr">{{ $palm->code }}</span> @endif
                                </td>
                                <td class="px-5 py-2.5">{{ $palm->tr('variety') }}</td>
                                <td class="px-5 py-2.5">
                                    @if ($adoption = $palm->activeAdoption)
                                        <span class="font-medium">{{ $adoption->adopter?->name ?? $adoption->visitor_name }}</span>
                                        @unless ($adoption->adopter)
                                            <span class="block text-xs text-muted">{{ __('site.dash.owner.visitor') }}</span>
                                        @endunless
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-2.5">
                                    @if (count($options) > 1)
                                        <form method="POST" action="{{ route('dashboard.palm-status', $palm) }}" class="relative inline-flex items-center">
                                            @csrf
                                            <span class="pointer-events-none absolute start-3 size-2 rounded-full" style="background: {{ $palm->status->hex() }}"></span>
                                            <label class="sr-only" for="status-{{ $palm->id }}">{{ __('site.dash.owner.status') }} · {{ $palm->label() }}</label>
                                            <select id="status-{{ $palm->id }}" name="status" data-autosubmit
                                                    class="cursor-pointer appearance-none rounded-full border border-line bg-white py-1.5 ps-7 pe-8 text-xs font-semibold hover:border-adopted focus:border-adopted focus:ring-2 focus:ring-adopted/20 focus:outline-none"
                                                    style="background-image: url('data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 12 12%22><path d=%22M3 4.5 6 7.5 9 4.5%22 stroke=%22%231F2A1E%22 stroke-width=%221.6%22 fill=%22none%22/></svg>'); background-repeat: no-repeat; background-size: 12px; background-position: {{ app()->getLocale() === 'ar' ? 'left 10px' : 'right 10px' }} center;">
                                                @foreach ($options as $option)
                                                    <option value="{{ $option->value }}" @selected($option === $palm->status)>{{ $option->getLabel() }}</option>
                                                @endforeach
                                            </select>
                                            <noscript><button type="submit" class="ms-2 text-xs font-semibold text-adopted">OK</button></noscript>
                                        </form>
                                    @else
                                        <x-status-badge :status="$palm->status" />
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-dash.card>

        <div class="grid content-start gap-6">
            <x-dash.card id="messages" :title="__('site.dash.chat.title')" :action="__('site.dash.chat.open')" :action-href="route('dashboard.messages')" class="overflow-hidden">
                @include('dashboard._inbox', ['inbox' => $inbox->take(5), 'open' => null])
            </x-dash.card>

            <x-dash.card id="requests" :title="__('site.dash.owner.requests')">
                <ul class="divide-y divide-line">
                    @forelse ($pending as $request)
                        <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
                            <div class="min-w-0">
                                <p class="font-semibold">{{ $request->visitor_name }} · {{ $request->palm->label() }}</p>
                                <p class="text-xs text-muted">{{ __('site.dash.owner.via', ['method' => $request->payment_method->getLabel(), 'amount' => number_format((float) $request->amount_aed)]) }} · {{ $request->created_at->diffForHumans() }}</p>
                            </div>
                            <div class="flex gap-2">
                                <form method="POST" action="{{ route('dashboard.cancel', $request) }}">
                                    @csrf
                                    <button class="rounded-full border border-line px-3 py-1.5 text-xs font-semibold hover:bg-cream">{{ __('site.dash.owner.cancel') }}</button>
                                </form>
                                <form method="POST" action="{{ route('dashboard.confirm', $request) }}">
                                    @csrf
                                    <button class="rounded-full bg-adopted px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#25653f]">{{ __('site.dash.owner.confirm') }}</button>
                                </form>
                            </div>
                        </li>
                    @empty
                        <li class="px-5 pb-5 text-sm text-muted">{{ __('site.dash.owner.requests_empty') }}</li>
                    @endforelse
                </ul>
            </x-dash.card>
        </div>
    </div>

    {{-- The owner checks the satellite dots: tap a dot to remove it, tap a palm to add it, then confirm. --}}
    <x-dash.card id="on-map" :title="__('site.dash.review.title')" class="mt-6">
        <div class="px-4 pb-4">
            <p class="text-sm text-muted">{{ $farm->awaitsPalmReview() ? __('site.dash.review.lead') : __('site.dash.review.lead_done') }}</p>
            <div class="mt-3 h-[28rem] overflow-hidden rounded-xl" data-map='@json($map)' data-mode="review"></div>
            <p class="mt-2 min-h-5 text-sm font-semibold text-adopted" data-review-status aria-live="polite"></p>
            <div class="mt-2 flex flex-wrap items-center gap-3">
                @if (! $farm->awaitsPalmReview())
                    @if ($farm->palms_reviewed_at)
                        <span class="text-sm text-muted">{{ __('site.dash.review.done', ['date' => $farm->palms_reviewed_at->diffForHumans()]) }}</span>
                    @endif
                @else
                    <form method="POST" action="{{ route('dashboard.review.confirm', $farm) }}">
                        @csrf
                        <button class="rounded-full bg-ink px-5 py-2.5 text-sm font-semibold text-white hover:bg-black">{{ __('site.dash.review.confirm') }}</button>
                    </form>
                    <span class="text-sm text-muted">{{ __('site.dash.review.pending') }}</span>
                @endif
            </div>
        </div>
    </x-dash.card>
</x-dash.shell>
