@php
    use App\Enums\UserRole;
    $roleOptions = collect(UserRole::cases())->mapWithKeys(fn ($r) => [$r->value => $r->getLabel()])->all();
@endphp
<x-dash.shell :user="$user" :title="__('site.manage.people.title')">
    <x-dash.heading :title="__('site.manage.people.title')" :lead="__('site.manage.people.lead')"
                    :action="__('site.manage.people.new')" :action-href="route('dashboard.people.create')" />

    <section class="mt-6 flex flex-col rounded-2xl border border-line bg-white pt-5 lg:min-h-0 lg:flex-1">
        <x-dash.search :placeholder="__('site.manage.people.search')">
            <x-dash.filter name="role" :label="__('site.manage.people.role')" :options="$roleOptions" />
        </x-dash.search>
        <div class="overflow-x-auto lg:min-h-0 lg:flex-1 lg:overflow-y-auto">
            <table class="w-full min-w-[520px] text-sm">
                <thead class="sticky top-0 z-10 bg-cream text-xs text-muted">
                    <tr>
                        <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.dash.admin.name') }}</th>
                        <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.dash.admin.role') }}</th>
                        <th class="px-5 py-2.5 text-end font-semibold">{{ __('site.dash.admin.detail') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($people as $person)
                        <tr>
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-2.5">
                                    <span class="grid size-8 shrink-0 place-items-center rounded-full bg-[#D8CBB0] text-xs font-bold" aria-hidden="true">{{ $person->initials() }}</span>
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
                    @empty
                        <tr><td colspan="3" class="px-5 py-8 text-center text-muted">{{ __('site.manage.no_results') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-dash.pager :items="$people" />
    </section>
</x-dash.shell>
