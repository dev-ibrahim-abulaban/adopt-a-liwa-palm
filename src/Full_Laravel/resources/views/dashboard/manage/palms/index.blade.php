@php
    use App\Enums\PalmStatus;
    $farmOptions = $farms->mapWithKeys(fn ($f) => [$f->id => $f->tr('name')])->all();
    $statusOptions = collect(PalmStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->getLabel()])->all();
    $farmId = request()->integer('farm') ?: ($farms->count() === 1 ? $farms->first()->id : null);
@endphp
<x-dash.shell :user="$user" :title="__('site.manage.palms.title')">
    <x-dash.heading :title="__('site.manage.palms.title')" :lead="__('site.manage.palms.lead')"
                    :action="__('site.manage.palms.new')" :action-href="route('dashboard.palms.create', array_filter(['farm' => $farmId]))">
        @if ($farmId)
            <a href="{{ route('dashboard.qr-sheet', ['farm' => $farmId]) }}" target="_blank" class="rounded-full border border-line bg-white px-4 py-2 text-sm font-semibold hover:bg-cream">{{ __('site.manage.palms.qr') }}</a>
        @endif
    </x-dash.heading>

    <section class="mt-6 flex flex-col rounded-2xl border border-line bg-white pt-5 lg:min-h-0 lg:flex-1">
        <x-dash.search :placeholder="__('site.manage.palms.search')">
            @if ($farms->count() > 1)
                <x-dash.filter name="farm" :label="__('site.manage.farm')" :options="$farmOptions" />
            @endif
            <x-dash.filter name="status" :label="__('site.manage.palms.status')" :options="$statusOptions"
                           :colors="collect(PalmStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->hex()])->all()" />
        </x-dash.search>
        <div class="overflow-x-auto lg:min-h-0 lg:flex-1 lg:overflow-y-auto">
            <table class="w-full min-w-[720px] text-sm">
                <thead class="sticky top-0 z-10 bg-cream text-xs text-muted">
                    <tr>
                        <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.manage.palms.number') }}</th>
                        <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.dash.owner.variety') }}</th>
                        <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.manage.farm') }}</th>
                        <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.manage.palms.keeper') }}</th>
                        <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.manage.palms.status') }}</th>
                        <th class="px-5 py-2.5 text-end font-semibold"><span class="sr-only">{{ __('site.manage.edit') }}</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($palms as $palm)
                        <tr>
                            <td class="px-5 py-2.5">
                                <div class="flex items-center gap-3">
                                    @if ($palm->photo_path)
                                        <img src="{{ $palm->photoUrl() }}" alt="" class="size-10 rounded-lg object-cover" loading="lazy">
                                    @else
                                        <span class="grid size-10 place-items-center rounded-lg bg-cream text-xs text-muted" aria-hidden="true">—</span>
                                    @endif
                                    <div>
                                        <span class="font-semibold">{{ $palm->number }}</span>
                                        @if ($palm->code) <span class="block font-mono text-[11px] text-muted" dir="ltr">{{ $palm->code }}</span> @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-2.5">{{ $palm->tr('variety') }}</td>
                            <td class="px-5 py-2.5 text-muted">{{ $palm->farm->tr('name') }}</td>
                            <td class="px-5 py-2.5 text-muted">{{ $palm->keeper_name ?: __('site.manage.palms.no_keeper') }}</td>
                            <td class="px-5 py-2.5"><x-status-badge :status="$palm->status" /></td>
                            <td class="px-5 py-2.5">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('palms.show', $palm) }}" target="_blank" class="rounded-full border border-line px-2.5 py-1 text-xs font-semibold hover:bg-cream">{{ __('site.manage.palms.page') }}</a>
                                    <a href="{{ route('dashboard.palms.edit', $palm) }}" class="rounded-full bg-ink px-3 py-1 text-xs font-semibold text-white hover:bg-black">{{ __('site.manage.edit') }}</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-8 text-center text-muted">{{ request('q') ? __('site.manage.no_results') : __('site.manage.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-dash.pager :items="$palms" />
    </section>
</x-dash.shell>
