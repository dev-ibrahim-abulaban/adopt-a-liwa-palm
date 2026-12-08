@php
    use App\Enums\PalmStatus;
    $taken = ($statusCounts['adopted'] ?? 0) + ($statusCounts['harvest'] ?? 0);
    $aed = fn ($n) => number_format((float) $n);
@endphp
<x-dash.shell :user="$user" :title="__('site.dash.admin.title')" :nav="[
    ['overview', __('site.dash.nav.overview'), null],
    ['farms', __('site.dash.nav.farms'), $farms->count()],
    ['map', __('site.dash.nav.map'), $palmCount],
    ['adoptions', __('site.dash.nav.adoptions'), $income->confirmed + $income->pending],
    ['people', __('site.dash.nav.people'), $people->count()],
]">
    <div id="overview" class="scroll-mt-24 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold sm:text-3xl">{{ __('site.dash.admin.title') }}</h1>
            <p class="mt-1 text-muted">{{ __('site.dash.admin.lead') }}</p>
        </div>
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <x-dash.kpi :label="__('site.dash.admin.farms')" :value="$farms->count()" :sub="__('site.dash.admin.farms_sub', ['count' => $farms->whereNotNull('owner_id')->count()])" />
        <x-dash.kpi :label="__('site.dash.admin.palms')" :value="$palmCount" :sub="__('site.dash.admin.palms_sub', ['adopted' => $taken, 'available' => $statusCounts['available'] ?? 0])" />
        <x-dash.kpi :label="__('site.dash.admin.adopters')" :value="$adopterCount" :sub="__('site.dash.admin.adopters_sub', ['pending' => $income->pending])" />
        <x-dash.kpi :label="__('site.dash.admin.paid')" :value="'AED '.$aed($income->receivedAed)" :sub="__('site.dash.admin.paid_sub')" tone="adopted" />
        <x-dash.kpi :label="__('site.dash.admin.vs_bulk')" :value="$income->multiple() ? number_format($income->multiple(), 1).'×' : '—'" :sub="__('site.dash.admin.vs_bulk_sub', ['amount' => $aed($income->bulkValueAed)])" tone="harvest" />
    </div>

    <div class="mt-6 grid gap-6 2xl:grid-cols-[1fr_440px]">
        <x-dash.card id="farms" :title="__('site.dash.admin.farms')">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-sm">
                    <thead class="bg-cream text-xs text-muted">
                        <tr>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.dash.admin.farm') }}</th>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.dash.admin.owner') }}</th>
                            <th class="px-5 py-2.5 text-end font-semibold">{{ __('site.dash.admin.palms') }}</th>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.dash.admin.adopted') }}</th>
                            <th class="px-5 py-2.5 text-end font-semibold">{{ __('site.dash.admin.harvest') }}</th>
                            <th class="px-5 py-2.5 text-end font-semibold">{{ __('site.dash.admin.paid') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($farms as $farm)
                            <tr>
                                <td class="px-5 py-3">
                                    <span class="font-semibold">{{ $farm->tr('name') }}</span>
                                    @if ($farm->is_sample) <x-sample-badge class="ms-1" /> @endif
                                </td>
                                <td class="px-5 py-3 text-muted">{{ $farm->owner?->name ?? __('site.dash.admin.no_owner') }}</td>
                                <td class="px-5 py-3 text-end tabular-nums">{{ $farm->palms_count }}</td>
                                <td class="px-5 py-3">
                                    @php($pct = $farm->palms_count ? round($farm->taken_count / $farm->palms_count * 100) : 0)
                                    <div class="flex items-center gap-2">
                                        <div class="h-2 w-24 overflow-hidden rounded-full bg-line"><div class="h-full rounded-full bg-adopted" style="width: {{ $pct }}%"></div></div>
                                        <span class="tabular-nums text-muted">{{ $farm->taken_count }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-end tabular-nums">{{ $farm->harvest_count }}</td>
                                <td class="px-5 py-3 text-end font-semibold tabular-nums">AED {{ $aed($farm->paid_aed) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-dash.card>

        <x-dash.card id="map" :title="__('site.dash.nav.map')" :action="__('site.dash.back_to_map')" :action-href="route('home')">
            <div class="px-4"><div class="h-72 overflow-hidden rounded-xl 2xl:h-80" data-map='@json($map)' data-mode="mini"></div></div>
            <div class="flex flex-wrap gap-x-4 gap-y-1 px-5 pt-3 text-xs">
                @foreach (PalmStatus::cases() as $status)
                    <span class="flex items-center gap-1.5"><span class="size-2 rounded-full" style="background: {{ $status->hex() }}"></span>{{ $status->getLabel() }} · {{ $statusCounts[$status->value] ?? 0 }}</span>
                @endforeach
            </div>
            <p class="px-5 pt-2 pb-5 text-sm text-muted">{{ __('site.dash.admin.map_note', ['count' => $statusCounts['harvest'] ?? 0]) }} {{ __('site.dash.admin.messages', ['count' => $messageCount]) }}.</p>
        </x-dash.card>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <x-dash.card id="adoptions" :title="__('site.dash.admin.latest')" :action="__('site.dash.see_all')" :action-href="url('/admin/adoptions')">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[520px] text-sm">
                    <thead class="bg-cream text-xs text-muted">
                        <tr>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.dash.admin.adopter') }}</th>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.dash.admin.palm') }}</th>
                            <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.dash.admin.payment') }}</th>
                            <th class="px-5 py-2.5 text-end font-semibold">{{ __('site.dash.admin.when') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($adoptions as $adoption)
                            <tr>
                                <td class="whitespace-nowrap px-5 py-3 font-semibold">{{ $adoption->adopter?->name ?? $adoption->visitor_name }}</td>
                                <td class="px-5 py-3">
                                    <span class="block">{{ $adoption->palm->label() }}</span>
                                    <span class="text-xs text-muted">{{ $adoption->palm->farm->tr('name') }}</span>
                                </td>
                                <td class="px-5 py-3">
                                    <x-status-badge :status="$adoption->payment_status === \App\Enums\PaymentStatus::Confirmed ? PalmStatus::Adopted : PalmStatus::Reserved"
                                                    :label="$adoption->payment_status->getLabel()" />
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-end text-muted">{{ $adoption->created_at->diffForHumans(short: true) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-dash.card>

        <x-dash.card id="people" :title="__('site.dash.admin.people')" :action="__('site.dash.manage')" :action-href="url('/admin')">
            <div class="max-h-[440px] overflow-auto">
                <table class="w-full min-w-[460px] text-sm">
                    <thead class="sticky top-0 bg-cream text-xs text-muted">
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
    </div>
</x-dash.shell>
