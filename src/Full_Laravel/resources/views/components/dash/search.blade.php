{{-- Search box and filters above a list. Filters go in the slot as <select name=...>. --}}
@props(['placeholder' => null, 'action' => null])
<form method="GET" action="{{ $action ?? url()->current() }}" role="search" class="flex flex-wrap items-end gap-2 px-5 pb-4">
    <div class="min-w-[12rem] flex-1">
        <label for="q" class="sr-only">{{ __('site.manage.search') }}</label>
        <input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="{{ $placeholder ?? __('site.manage.search') }}"
               class="block w-full rounded-full border border-line bg-white px-4 py-2 text-sm focus:border-adopted focus:ring-2 focus:ring-adopted/20 focus:outline-none">
    </div>
    {{ $slot }}
    <button class="rounded-full bg-ink px-4 py-2 text-sm font-semibold text-white hover:bg-black">{{ __('site.manage.search') }}</button>
    @if (collect(request()->except('page'))->filter(fn ($v) => filled($v))->isNotEmpty())
        <a href="{{ $action ?? url()->current() }}" class="rounded-full px-3 py-2 text-sm font-semibold text-muted hover:bg-cream">{{ __('site.manage.clear') }}</a>
    @endif
</form>
