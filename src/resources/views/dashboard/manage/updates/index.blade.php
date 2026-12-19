@php
    use App\Enums\UserRole;
    $farmOptions = $farms->mapWithKeys(fn ($f) => [$f->id => $f->tr('name')])->all();
    $keeper = $user->role === UserRole::Keeper;
@endphp
<x-dash.shell :user="$user" :title="__('site.manage.updates.title')">
    <x-dash.heading :title="__('site.manage.updates.title')" :lead="$keeper ? __('site.manage.keeper.lead') : __('site.manage.updates.lead')"
                    :action="__('site.manage.updates.new')" :action-href="route('dashboard.updates.create', array_filter(['farm' => request()->integer('farm') ?: null]))" />

    <section class="mt-6 flex flex-col rounded-2xl border border-line bg-white pt-5 lg:min-h-0 lg:flex-1">
        <x-dash.search>
            @if ($farms->count() > 1 && ! $keeper)
                <x-dash.filter name="farm" :label="__('site.manage.farm')" :options="$farmOptions" />
            @endif
        </x-dash.search>
        <ul class="divide-y divide-line border-t border-line lg:min-h-0 lg:flex-1 lg:overflow-y-auto">
            @forelse ($updates as $update)
                <li class="flex flex-wrap items-start gap-4 px-5 py-4">
                    @if ($update->photo_path)
                        <img src="{{ $update->photoUrl() }}" alt="" class="size-20 shrink-0 rounded-xl object-cover" loading="lazy">
                    @else
                        <span class="grid size-20 shrink-0 place-items-center rounded-xl bg-cream text-muted" aria-hidden="true">✎</span>
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold">{{ $update->palm ? $update->palm->label() : __('site.manage.updates.whole_farm') }} · <span class="font-normal text-muted">{{ $update->farm?->tr('name') }}</span></p>
                        <p class="mt-1 text-sm">{{ $update->tr('text') }}</p>
                        <p class="mt-1 text-xs text-muted">{{ __('site.manage.updates.posted_at') }} {{ $update->created_at->diffForHumans() }}@if ($update->author) · {{ __('site.manage.updates.by') }} {{ $update->author->name }}@endif</p>
                    </div>
                    <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                        @unless ($keeper)
                            <a href="{{ route('dashboard.updates.send', $update) }}" class="rounded-full bg-adopted px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#25653f]">{{ __('site.manage.updates.send') }}</a>
                        @endunless
                        <a href="{{ route('dashboard.updates.edit', $update) }}" class="rounded-full border border-line px-3 py-1.5 text-xs font-semibold hover:bg-cream">{{ __('site.manage.edit') }}</a>
                        <form method="POST" action="{{ route('dashboard.updates.destroy', $update) }}" data-confirm="{{ __('site.manage.are_you_sure') }}">
                            @csrf @method('DELETE')
                            <button class="rounded-full px-3 py-1.5 text-xs font-semibold text-harvest hover:bg-harvest-soft">{{ __('site.manage.delete') }}</button>
                        </form>
                    </div>
                </li>
            @empty
                <li class="px-5 py-8 text-center text-sm text-muted">{{ request('q') ? __('site.manage.no_results') : __('site.manage.empty') }}</li>
            @endforelse
        </ul>
        <x-dash.pager :items="$updates" />
    </section>
</x-dash.shell>
