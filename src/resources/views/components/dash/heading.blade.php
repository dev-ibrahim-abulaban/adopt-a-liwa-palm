{{-- Page title, lead line and the main button of a dashboard screen. --}}
@props(['title', 'lead' => null, 'action' => null, 'actionHref' => null, 'back' => null])
<div class="flex shrink-0 flex-wrap items-end justify-between gap-4">
    <div>
        @if ($back)
            <a href="{{ $back }}" class="mb-2 inline-flex items-center gap-1 text-sm font-semibold text-muted hover:text-ink"><span aria-hidden="true">{{ app()->getLocale() === 'ar' ? '→' : '←' }}</span> {{ __('site.manage.back') }}</a>
        @endif
        <h1 class="text-2xl font-bold sm:text-3xl">{{ $title }}</h1>
        @if ($lead) <p class="mt-1 max-w-3xl text-muted">{{ $lead }}</p> @endif
    </div>
    <div class="flex flex-wrap gap-2">
        {{ $slot }}
        @if ($action)
            <a href="{{ $actionHref }}" class="rounded-full bg-ink px-4 py-2 text-sm font-semibold text-white hover:bg-black">{{ $action }}</a>
        @endif
    </div>
</div>
