{{--
    The dashboards' search bar, in the same design as the home map's: one
    rounded bar with the search icon, the text box and, at its end, a menu
    for each filter (<x-dash.filter> in the slot). It sends a GET form, or
    with "live" it only filters the page (the "My farm" list).
--}}
@props(['placeholder' => null, 'action' => null, 'live' => false, 'id' => 'q'])
@php
    $tag = $live ? 'div' : 'form';
    $active = ! $live && collect(request()->except('page'))->filter(fn ($v) => filled($v))->isNotEmpty();
@endphp
<{{ $tag }} @unless ($live) method="GET" action="{{ $action ?? url()->current() }}" @endunless role="search" {{ $attributes->merge(['class' => 'shrink-0 px-5 pb-4']) }}>
    <div class="flex flex-wrap items-stretch rounded-2xl border border-line bg-white shadow-sm shadow-black/5 focus-within:border-adopted">
        <label class="flex min-w-[9rem] flex-1 items-center gap-2 py-2.5 ps-4 pe-2">
            <svg class="size-4 shrink-0 text-muted" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="9" cy="9" r="6"/><path d="m14 14 4 4" stroke-linecap="round"/></svg>
            <span class="sr-only">{{ __('site.manage.search') }}</span>
            <input id="{{ $id }}" type="search" placeholder="{{ $placeholder ?? __('site.manage.search') }}"
                   @if ($live) data-search-input @else name="q" value="{{ request('q') }}" @endif
                   class="w-full min-w-0 bg-transparent text-sm outline-none placeholder:text-muted [&::-webkit-search-cancel-button]:hidden">
        </label>
        {{ $slot }}
        @if ($active)
            <a href="{{ $action ?? url()->current() }}" class="flex shrink-0 items-center border-s border-line px-3 text-sm font-semibold text-muted hover:bg-cream hover:text-ink" title="{{ __('site.manage.clear') }}">
                <span aria-hidden="true">×</span><span class="sr-only">{{ __('site.manage.clear') }}</span>
            </a>
        @endif
    </div>
    @unless ($live) <button type="submit" class="sr-only">{{ __('site.manage.search') }}</button> @endunless
</{{ $tag }}>
