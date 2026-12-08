@php
    use App\Models\FarmRequest;
    $counts = isset($palms) ? $palms->countBy(fn ($p) => $p->status->value) : collect();
    $unreadTotal = $inbox->sum('unread');
    $titles = [
        'overview' => $farm?->tr('name'),
        'farm' => __('site.dash.nav.farm'),
        'adoptions' => __('site.dash.owner.requests'),
        'claim' => __('site.claim.title'),
    ];
@endphp
<x-dash.shell :user="$user" :title="$titles[$section]" :nav="$nav">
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
        <x-dash.card :title="__('site.dash.nav.on_map')" class="mt-6">
            <div class="px-4 pb-4"><div class="h-96 overflow-hidden rounded-xl" data-map='@json(['focusBoundary' => true] + $map)' data-mode="mini"></div></div>
        </x-dash.card>

        <x-dash.card :title="__('site.dash.owner.table')" class="mt-6">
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
                            @php $options = $palm->allowedStatuses(); @endphp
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
    @endif

    @if ($section === 'adoptions')
        <x-dash.card :title="__('site.dash.owner.requests')" class="mt-6">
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
