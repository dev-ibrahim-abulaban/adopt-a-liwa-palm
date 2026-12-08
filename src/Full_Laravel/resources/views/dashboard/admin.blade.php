@php
    use App\Enums\PalmStatus;
    use App\Enums\PaymentStatus;
    $taken = ($statusCounts['adopted'] ?? 0) + ($statusCounts['harvest'] ?? 0);
    $aed = fn ($n) => number_format((float) $n);
    $titles = [
        'overview' => __('site.dash.admin.title'),
        'farms' => __('site.dash.admin.farms'),
        'map' => __('site.dash.nav.map'),
        'adoptions' => __('site.dash.admin.latest'),
        'people' => __('site.dash.admin.people'),
        'requests' => __('site.dash.requests.title'),
    ];
@endphp
<x-dash.shell :user="$user" :title="$titles[$section]" :nav="$nav">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold sm:text-3xl">{{ $titles[$section] }}</h1>
            @if ($section === 'overview')
                <p class="mt-1 text-muted">{{ __('site.dash.admin.lead') }}</p>
            @elseif ($section === 'requests')
                <p class="mt-1 max-w-3xl text-muted">{{ __('site.dash.requests.lead') }}</p>
            @endif
        </div>
    </div>

    @if ($section === 'overview')
        <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <x-dash.kpi :label="__('site.dash.admin.farms')" :value="$farmCount" :sub="__('site.dash.admin.farms_sub', ['count' => $ownedCount])" />
            <x-dash.kpi :label="__('site.dash.admin.palms')" :value="$palmCount" :sub="__('site.dash.admin.palms_sub', ['adopted' => $taken, 'available' => $statusCounts['available'] ?? 0])" />
            <x-dash.kpi :label="__('site.dash.admin.adopters')" :value="$adopterCount" :sub="__('site.dash.admin.adopters_sub', ['pending' => $income->pending])" />
            <x-dash.kpi :label="__('site.dash.admin.paid')" :value="'AED '.$aed($income->receivedAed)" :sub="__('site.dash.admin.paid_sub')" tone="adopted" />
            <x-dash.kpi :label="__('site.dash.admin.vs_bulk')" :value="$income->multiple() ? number_format($income->multiple(), 1).'×' : '—'" :sub="__('site.dash.admin.vs_bulk_sub', ['amount' => $aed($income->bulkValueAed)])" tone="harvest" />
        </div>

        @if ($pendingCount)
            <a href="{{ route('dashboard', ['section' => 'requests']) }}" class="mt-6 flex items-center justify-between gap-3 rounded-2xl border border-harvest/30 bg-harvest-soft px-5 py-4 font-semibold text-harvest hover:bg-harvest-soft/70">
                <span>{{ trans_choice('site.dash.admin.pending_callout', $pendingCount) }}</span>
                <span aria-hidden="true">{{ app()->getLocale() === 'ar' ? '←' : '→' }}</span>
            </a>
        @endif

        <x-dash.card :title="__('site.dash.admin.latest')" :action="__('site.dash.see_all')" :action-href="route('dashboard', ['section' => 'adoptions'])" class="mt-6">
            @include('dashboard._admin_adoptions', ['adoptions' => $adoptions])
        </x-dash.card>
    @endif

    @if ($section === 'farms')
        <x-dash.card :title="__('site.dash.admin.farms')" class="mt-6">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-sm">
                    <thead class="bg-cream text-xs text-muted">
                        <tr>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.dash.admin.farm') }}</th>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.dash.admin.owner') }}</th>
                            <th class="px-5 py-2.5 text-end font-semibold">{{ __('site.dash.admin.palms') }}</th>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.dash.admin.adopted') }}</th>
                            <th class="px-5 py-2.5 text-end font-semibold">{{ __('site.dash.admin.harvest') }}</th>
                            <th class="px-5 py-2.5 text-end font-semibold">{{ __('site.dash.admin.paid') }}</th>
                            <th class="px-5 py-2.5 text-end font-semibold">{{ __('site.dash.scan.title') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($farms as $farm)
                            <tr>
                                <td class="px-5 py-3">
                                    <span class="font-semibold">{{ $farm->tr('name') }}</span>
                                    @if ($farm->is_sample) <x-sample-badge class="ms-1" /> @endif
                                    @if ($farm->plot_number) <span class="block text-xs text-muted">{{ __('site.plots.name', ['number' => $farm->plot_number]) }}</span> @endif
                                </td>
                                <td class="px-5 py-3 text-muted">{{ $farm->owner?->name ?? __('site.dash.admin.no_owner') }}</td>
                                <td class="px-5 py-3 text-end tabular-nums">{{ $farm->palms_count }}</td>
                                <td class="px-5 py-3">
                                    @php $pct = $farm->palms_count ? round($farm->taken_count / $farm->palms_count * 100) : 0; @endphp
                                    <div class="flex items-center gap-2">
                                        <div class="h-2 w-24 overflow-hidden rounded-full bg-line"><div class="h-full rounded-full bg-adopted" style="width: {{ $pct }}%"></div></div>
                                        <span class="tabular-nums text-muted">{{ $farm->taken_count }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-end tabular-nums">{{ $farm->harvest_count }}</td>
                                <td class="px-5 py-3 text-end font-semibold tabular-nums">AED {{ $aed($farm->paid_aed) }}</td>
                                <td class="px-5 py-3 text-end">
                                    <div class="flex items-center justify-end gap-2">
                                        @if ($farm->scanned_at && is_file(storage_path("app/scans/farm-{$farm->id}.png")))
                                            <a href="{{ route('dashboard.scan.preview', $farm) }}" target="_blank" class="text-xs font-semibold text-adopted hover:underline" title="{{ $farm->scan_source }}">{{ $farm->scanned_at->diffForHumans(short: true) }}</a>
                                        @endif
                                        <form method="POST" action="{{ route('dashboard.scan', $farm) }}">
                                            @csrf
                                            <button class="whitespace-nowrap rounded-full border border-line px-2.5 py-1 text-xs font-semibold hover:bg-cream">{{ __('site.dash.scan.run') }}</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-dash.card>
    @endif

    @if ($section === 'map')
        <x-dash.card :title="__('site.dash.nav.map')" :action="__('site.dash.back_to_map')" :action-href="route('home')" class="mt-6">
            <div class="px-4"><div class="h-[60vh] min-h-[420px] overflow-hidden rounded-xl" data-map='@json($map)' data-mode="mini"></div></div>
            <div class="flex flex-wrap gap-x-4 gap-y-1 px-5 pt-3 text-xs">
                @foreach (PalmStatus::cases() as $status)
                    <span class="flex items-center gap-1.5"><span class="size-2 rounded-full" style="background: {{ $status->hex() }}"></span>{{ $status->getLabel() }} · {{ $statusCounts[$status->value] ?? 0 }}</span>
                @endforeach
            </div>
            <p class="px-5 pt-2 pb-5 text-sm text-muted">{{ __('site.dash.admin.map_note', ['count' => $statusCounts['harvest'] ?? 0]) }} {{ __('site.dash.admin.messages', ['count' => $messageCount]) }}.</p>
        </x-dash.card>
    @endif

    @if ($section === 'adoptions')
        <x-dash.card :title="__('site.dash.admin.latest')" :action="__('site.dash.see_all')" :action-href="url('/admin/adoptions')" class="mt-6">
            @include('dashboard._admin_adoptions', ['adoptions' => $adoptions])
        </x-dash.card>
    @endif

    @if ($section === 'people')
        <x-dash.card :title="__('site.dash.admin.people')" :action="__('site.dash.manage')" :action-href="url('/admin')" class="mt-6">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[460px] text-sm">
                    <thead class="bg-cream text-xs text-muted">
                        <tr>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.dash.admin.name') }}</th>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.dash.admin.role') }}</th>
                            <th class="px-5 py-2.5 text-end font-semibold">{{ __('site.dash.admin.detail') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($people as $person)
                            <tr>
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-2.5">
                                        <span class="grid size-8 shrink-0 place-items-center rounded-full bg-[#D8CBB0] text-xs font-bold">{{ $person->initials() }}</span>
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold">{{ $person->name }}</p>
                                            <p class="truncate text-xs text-muted" dir="ltr">{{ $person->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-muted">{{ $person->role->getLabel() }}</td>
                                <td class="px-5 py-3 text-end text-muted">
                                    @if ($person->farms_count) {{ trans_choice('site.dash.admin.owns', $person->farms_count) }} @endif
                                    @if ($person->adoptions_count) {{ trans_choice('site.dash.admin.adopted_palms', $person->adoptions_count) }} @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-dash.card>
    @endif

    @if ($section === 'requests')
        <div class="mt-6 grid gap-6">
            @forelse ($farmRequests as $fr)
                @php
                    [$clat, $clng] = $fr->centre();
                    $requestMap = \App\Support\MapData::forPalms(collect(), collect([new \App\Models\Farm([
                        'name_en' => $fr->plot ? __('site.plots.name', ['number' => $fr->plot->plot_number]) : $fr->farm_name,
                        'lat' => $clat, 'lng' => $clng, 'boundary' => $fr->boundary,
                    ])]));
                    $requestMap['focusBoundary'] = true;
                @endphp
                <article class="grid gap-5 rounded-2xl border border-line bg-white p-5 lg:grid-cols-[1fr_380px]">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg font-bold">{{ $fr->farm_name }}</h2>
                            @if ($fr->plot)
                                <span class="rounded-full bg-cream px-2.5 py-1 text-xs font-semibold ring-1 ring-line">{{ __('site.plots.name', ['number' => $fr->plot->plot_number]) }}</span>
                            @endif
                            <span class="rounded-full bg-harvest-soft px-2.5 py-1 text-xs font-semibold text-harvest">{{ __('site.dash.requests.pending_label') }}</span>
                        </div>
                        <p class="text-sm text-muted">{{ $fr->area ?: '—' }} · {{ number_format($fr->areaM2() / 10000, 2) }} ha · {{ $fr->created_at->diffForHumans() }}</p>
                        <dl class="mt-3 grid gap-1 text-sm">
                            <div><dt class="inline text-muted">{{ __('site.dash.requests.owner') }}:</dt> <dd class="inline font-medium">{{ $fr->name }}</dd></div>
                            <div><dt class="inline text-muted">{{ __('site.auth.email') }}:</dt> <dd class="inline break-all font-medium" dir="ltr">{{ $fr->email }}</dd></div>
                            <div><dt class="inline text-muted">{{ __('site.adopt.phone') }}:</dt> <dd class="inline font-medium" dir="ltr">{{ $fr->phone }}</dd></div>
                        </dl>
                        @if ($fr->note) <p class="mt-3 rounded-xl bg-cream px-3 py-2 text-sm">{{ $fr->note }}</p> @endif

                        <p class="mt-4 text-sm font-semibold">{{ __('site.dash.requests.proof') }}</p>
                        @if ($fr->proof_path)
                            <a href="{{ route('dashboard.requests.proof', $fr) }}" target="_blank" rel="noopener" class="mt-1 inline-flex items-center gap-2 rounded-full border border-line px-3.5 py-1.5 text-sm font-semibold text-adopted hover:bg-cream">
                                {{ __('site.dash.requests.open_proof') }} <span class="max-w-[16rem] truncate font-normal text-muted" dir="ltr">{{ $fr->proof_name }}</span>
                            </a>
                        @else
                            <p class="mt-1 text-sm text-muted">{{ __('site.dash.requests.no_proof') }}</p>
                        @endif

                        <div class="mt-5 grid gap-3 border-t border-line pt-4 sm:grid-cols-[auto_1fr] sm:items-start">
                            <form method="POST" action="{{ route('dashboard.requests.approve', $fr) }}">
                                @csrf
                                <button class="w-full rounded-full bg-adopted px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#25653f]">{{ __('site.dash.requests.approve') }}</button>
                            </form>
                            <form method="POST" action="{{ route('dashboard.requests.reject', $fr) }}" class="grid gap-2">
                                @csrf
                                <label for="reason-{{ $fr->id }}" class="sr-only">{{ __('site.dash.requests.reason') }}</label>
                                <textarea id="reason-{{ $fr->id }}" name="reason" rows="2" required maxlength="1000" placeholder="{{ __('site.dash.requests.reason') }}"
                                          class="w-full rounded-xl border border-line px-3 py-2 text-sm focus:border-harvest focus:outline-none"></textarea>
                                <div class="flex flex-wrap items-center gap-3">
                                    <button class="rounded-full border border-line px-4 py-2 text-sm font-semibold hover:bg-cream">{{ __('site.dash.requests.reject') }}</button>
                                    <span class="text-xs text-muted">{{ __('site.dash.requests.reason_hint') }}</span>
                                </div>
                            </form>
                        </div>
                        <p class="mt-3 text-xs text-muted">{{ __('site.dash.requests.approve_hint') }}</p>
                    </div>
                    <div class="h-72 overflow-hidden rounded-xl ring-1 ring-line lg:h-auto lg:min-h-72" data-mode="mini" data-map='@json($requestMap)'></div>
                </article>
            @empty
                <p class="rounded-2xl border border-dashed border-line bg-white px-5 py-8 text-center text-sm text-muted">{{ __('site.dash.requests.empty') }}</p>
            @endforelse

            @if ($reviewed->isNotEmpty())
                <x-dash.card :title="__('site.dash.requests.history')">
                    <ul class="divide-y divide-line">
                        @foreach ($reviewed as $fr)
                            <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-sm">
                                <div class="min-w-0">
                                    <p class="font-semibold">{{ $fr->farm_name }} @if ($fr->plot) · {{ __('site.plots.name', ['number' => $fr->plot->plot_number]) }} @endif</p>
                                    <p class="text-xs text-muted">{{ $fr->name }} · {{ $fr->reviewed_at?->diffForHumans() }}@if ($fr->reject_reason) · {{ $fr->reject_reason }}@endif</p>
                                </div>
                                <span @class(['rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-adopted-soft text-adopted' => $fr->status === \App\Models\FarmRequest::APPROVED,
                                    'bg-cream text-muted ring-1 ring-line' => $fr->status !== \App\Models\FarmRequest::APPROVED])>
                                    {{ $fr->status === \App\Models\FarmRequest::APPROVED ? __('site.dash.requests.approved_label') : __('site.dash.requests.rejected_label') }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </x-dash.card>
            @endif
        </div>
    @endif
</x-dash.shell>
