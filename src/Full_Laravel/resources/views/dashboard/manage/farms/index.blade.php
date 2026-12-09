@php $aed = fn ($n) => number_format((float) $n); @endphp
<x-dash.shell :user="$user" :title="__('site.manage.farms.title')">
    <x-dash.heading :title="__('site.manage.farms.title')" :lead="__('site.manage.farms.lead')"
                    :action="$user->isTeam() ? __('site.manage.farms.new') : null" :action-href="route('dashboard.farms.create')" />

    <section class="mt-6 flex flex-col rounded-2xl border border-line bg-white pt-5 lg:min-h-0 lg:flex-1">
        <x-dash.search :placeholder="__('site.manage.farms.search')">
            @if ($user->isTeam())
                <x-dash.filter name="sample" :label="__('site.manage.farms.is_sample')" :options="['1' => __('site.manage.yes'), '0' => __('site.manage.no')]" />
            @endif
        </x-dash.search>
        <div class="overflow-x-auto lg:min-h-0 lg:flex-1 lg:overflow-y-auto">
            <table class="w-full min-w-[860px] text-sm">
                <thead class="sticky top-0 z-10 bg-cream text-xs text-muted">
                    <tr>
                        <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.dash.admin.farm') }}</th>
                        <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.dash.admin.owner') }}</th>
                        <th class="px-5 py-2.5 text-end font-semibold">{{ __('site.dash.admin.palms') }}</th>
                        <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.dash.admin.adopted') }}</th>
                        <th class="px-5 py-2.5 text-end font-semibold">{{ __('site.dash.admin.paid') }}</th>
                        <th class="px-5 py-2.5 text-center font-semibold">{{ __('site.manage.farms.has_link') }}</th>
                        <th class="px-5 py-2.5 text-end font-semibold"><span class="sr-only">{{ __('site.manage.edit') }}</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($farms as $farm)
                        <tr>
                            <td class="px-5 py-3">
                                <span class="font-semibold">{{ $farm->tr('name') }}</span>
                                @if ($farm->is_sample) <x-sample-badge class="ms-1" /> @endif
                                <span class="block text-xs text-muted">{{ $farm->location }}@if ($farm->plot_number) · {{ __('site.plots.name', ['number' => $farm->plot_number]) }}@endif</span>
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
                            <td class="px-5 py-3 text-end font-semibold tabular-nums">AED {{ $aed($farm->paid_aed) }}</td>
                            <td class="px-5 py-3 text-center">{{ $farm->payment_link ? '✓' : '—' }}</td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    @if ($farm->scanned_at && is_file(storage_path("app/scans/farm-{$farm->id}.png")))
                                        <a href="{{ route('dashboard.scan.preview', $farm) }}" target="_blank" class="text-xs font-semibold text-adopted hover:underline" title="{{ $farm->scan_source }}">{{ $farm->scanned_at->diffForHumans(short: true) }}</a>
                                    @endif
                                    <form method="POST" action="{{ route('dashboard.scan', $farm) }}">
                                        @csrf
                                        <button class="whitespace-nowrap rounded-full border border-line px-2.5 py-1 text-xs font-semibold hover:bg-cream">{{ __('site.dash.scan.run') }}</button>
                                    </form>
                                    <a href="{{ route('dashboard.palms.index', ['farm' => $farm->id]) }}" class="whitespace-nowrap rounded-full border border-line px-2.5 py-1 text-xs font-semibold hover:bg-cream">{{ __('site.manage.nav.palms') }}</a>
                                    <a href="{{ route('dashboard', ['section' => 'farm', 'farm' => $farm->id]) }}" class="whitespace-nowrap rounded-full border border-line px-3 py-1 text-xs font-semibold hover:bg-cream">{{ __('site.manage.farms.open_map') }}</a>
                                    <a href="{{ route('dashboard.farms.edit', $farm) }}" class="whitespace-nowrap rounded-full bg-ink px-3 py-1 text-xs font-semibold text-white hover:bg-black">{{ __('site.manage.edit') }}</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-8 text-center text-muted">{{ request('q') ? __('site.manage.no_results') : __('site.manage.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-dash.pager :items="$farms" />
    </section>
</x-dash.shell>
