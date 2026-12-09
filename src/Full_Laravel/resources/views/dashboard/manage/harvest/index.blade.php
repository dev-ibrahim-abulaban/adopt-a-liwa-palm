<x-dash.shell :user="$user" :title="__('site.manage.harvest.title')">
    <x-dash.heading :title="__('site.manage.harvest.title')" :lead="__('site.manage.harvest.lead').' '.trans_choice('site.manage.harvest.total', (int) $people)" />

    <section class="mt-6 flex flex-col rounded-2xl border border-line bg-white pt-5 lg:min-h-0 lg:flex-1">
        <x-dash.search :placeholder="__('site.manage.harvest.search')">
            <x-dash.filter name="adopter" :label="__('site.manage.harvest.adopter')" :options="['1' => __('site.manage.yes'), '0' => __('site.manage.no')]" />
        </x-dash.search>
        <div class="overflow-x-auto lg:min-h-0 lg:flex-1 lg:overflow-y-auto">
            <table class="w-full min-w-[640px] text-sm">
                <thead class="sticky top-0 z-10 bg-cream text-xs text-muted">
                    <tr>
                        <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.manage.adoptions.name') }}</th>
                        <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.manage.adoptions.contact') }}</th>
                        <th class="px-5 py-2.5 text-end font-semibold">{{ __('site.manage.harvest.guests') }}</th>
                        <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.manage.harvest.adopter') }}</th>
                        <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.manage.harvest.signed_up') }}</th>
                        <th class="px-5 py-2.5 text-end font-semibold"><span class="sr-only">{{ __('site.manage.delete') }}</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($signups as $signup)
                        <tr>
                            <td class="px-5 py-3 font-semibold">{{ $signup->name }}</td>
                            <td class="px-5 py-3 text-muted"><span dir="ltr">{{ $signup->phone ?: '—' }}</span><span class="block text-xs" dir="ltr">{{ $signup->email }}</span></td>
                            <td class="px-5 py-3 text-end tabular-nums">{{ $signup->guests }}</td>
                            <td class="px-5 py-3 text-muted">{{ $signup->adoption ? $signup->adoption->palm->label() : '—' }}</td>
                            <td class="px-5 py-3 text-muted">{{ $signup->created_at->diffForHumans() }}</td>
                            <td class="px-5 py-3 text-end">
                                <form method="POST" action="{{ route('dashboard.harvest.destroy', $signup) }}" data-confirm="{{ __('site.manage.are_you_sure') }}">
                                    @csrf @method('DELETE')
                                    <button class="rounded-full px-3 py-1 text-xs font-semibold text-harvest hover:bg-harvest-soft">{{ __('site.manage.delete') }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-8 text-center text-muted">{{ request('q') ? __('site.manage.no_results') : __('site.manage.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-dash.pager :items="$signups" />
    </section>
</x-dash.shell>
