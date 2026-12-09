{{-- Results count and previous / next for a LengthAwarePaginator. --}}
@props(['items'])
<div class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t border-line px-5 py-3 text-sm text-muted">
    <span>{{ trans_choice('site.manage.results', $items->total()) }}@if ($items->lastPage() > 1) · {{ __('site.manage.page', ['page' => $items->currentPage(), 'pages' => $items->lastPage()]) }}@endif</span>
    @if ($items->hasPages())
        <nav class="flex gap-2" aria-label="{{ __('site.manage.page', ['page' => $items->currentPage(), 'pages' => $items->lastPage()]) }}">
            @if ($items->onFirstPage())
                <span class="rounded-full border border-line px-3 py-1.5 opacity-40">{{ __('site.manage.prev') }}</span>
            @else
                <a href="{{ $items->previousPageUrl() }}" rel="prev" class="rounded-full border border-line px-3 py-1.5 font-semibold text-ink hover:bg-cream">{{ __('site.manage.prev') }}</a>
            @endif
            @if ($items->hasMorePages())
                <a href="{{ $items->nextPageUrl() }}" rel="next" class="rounded-full border border-line px-3 py-1.5 font-semibold text-ink hover:bg-cream">{{ __('site.manage.next') }}</a>
            @else
                <span class="rounded-full border border-line px-3 py-1.5 opacity-40">{{ __('site.manage.next') }}</span>
            @endif
        </nav>
    @endif
</div>
