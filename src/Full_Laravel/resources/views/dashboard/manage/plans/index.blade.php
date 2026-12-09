@php $farmOptions = $farms->mapWithKeys(fn ($f) => [$f->id => $f->tr('name')])->all(); @endphp
<x-dash.shell :user="$user" :title="__('site.manage.plans.title')">
    <x-dash.heading :title="__('site.manage.plans.title')" :lead="__('site.manage.plans.lead')"
                    :action="__('site.manage.plans.new')" :action-href="route('dashboard.plans.create', array_filter(['farm' => request()->integer('farm') ?: null]))" />

    <section class="mt-6 flex flex-col rounded-2xl border border-line bg-white pt-5 lg:min-h-0 lg:flex-1">
        <x-dash.search :placeholder="__('site.manage.plans.search')">
            @if ($farms->count() > 1)
                <x-dash.filter name="farm" :label="__('site.manage.farm')" :options="$farmOptions" />
            @endif
            <x-dash.filter name="active" :label="__('site.manage.plans.active')" :options="['1' => __('site.manage.yes'), '0' => __('site.manage.no')]" />
        </x-dash.search>
        <div class="overflow-x-auto lg:min-h-0 lg:flex-1 lg:overflow-y-auto">
            <table class="w-full min-w-[640px] text-sm">
                <thead class="sticky top-0 z-10 bg-cream text-xs text-muted">
                    <tr>
                        <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.manage.adoptions.plan') }}</th>
                        <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.manage.farm') }}</th>
                        <th class="px-5 py-2.5 text-end font-semibold">{{ __('site.manage.plans.price') }}</th>
                        <th class="px-5 py-2.5 text-end font-semibold">{{ __('site.manage.plans.dates_kg') }}</th>
                        <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.manage.plans.active') }}</th>
                        <th class="px-5 py-2.5 text-end font-semibold"><span class="sr-only">{{ __('site.manage.edit') }}</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($plans as $plan)
                        <tr>
                            <td class="px-5 py-3"><span class="font-semibold">{{ $plan->tr('name') }}</span><span class="block text-xs text-muted">{{ \Illuminate\Support\Str::limit($plan->tr('description'), 70) }}</span></td>
                            <td class="px-5 py-3 text-muted">{{ $plan->farm->tr('name') }}</td>
                            <td class="px-5 py-3 text-end font-semibold tabular-nums">AED {{ number_format((float) $plan->price_aed) }}</td>
                            <td class="px-5 py-3 text-end tabular-nums">{{ (float) $plan->dates_kg }}</td>
                            <td class="px-5 py-3">
                                <form method="POST" action="{{ route('dashboard.plans.toggle', $plan) }}">
                                    @csrf
                                    <button @class(['rounded-full px-3 py-1 text-xs font-semibold',
                                        'bg-adopted-soft text-adopted' => $plan->active, 'bg-cream text-muted ring-1 ring-line' => ! $plan->active])
                                            aria-pressed="{{ $plan->active ? 'true' : 'false' }}" title="{{ $plan->active ? __('site.manage.plans.deactivate') : __('site.manage.plans.activate') }}">
                                        {{ $plan->active ? __('site.manage.yes') : __('site.manage.no') }}
                                    </button>
                                </form>
                            </td>
                            <td class="px-5 py-3 text-end"><a href="{{ route('dashboard.plans.edit', $plan) }}" class="rounded-full bg-ink px-3 py-1 text-xs font-semibold text-white hover:bg-black">{{ __('site.manage.edit') }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-8 text-center text-muted">{{ request('q') ? __('site.manage.no_results') : __('site.manage.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-dash.pager :items="$plans" />
    </section>
</x-dash.shell>
