{{-- Satellite scan status of $farm, with "scan again" and the check image. --}}
<div class="flex flex-wrap items-center gap-3 rounded-2xl border border-line bg-white px-4 py-3 text-sm">
    <svg viewBox="0 0 20 20" class="size-5 text-adopted" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10" cy="10" r="3"/><path d="M10 1v3M10 16v3M1 10h3M16 10h3M3.6 3.6l2.1 2.1M14.3 14.3l2.1 2.1M3.6 16.4l2.1-2.1M14.3 5.7l2.1-2.1" stroke-linecap="round"/></svg>
    <span class="text-muted">
        @if ($farm->scanned_at)
            {{ __('site.dash.scan.last', ['date' => $farm->scanned_at->diffForHumans(), 'source' => $farm->scan_source]) }}
        @else
            {{ __('site.dash.scan.never') }}
        @endif
    </span>
    @if ($farm->scanned_at && is_file(storage_path("app/scans/farm-{$farm->id}.png")))
        <a href="{{ route('dashboard.scan.preview', $farm) }}" target="_blank" class="font-semibold text-adopted hover:underline">{{ __('site.dash.scan.preview') }}</a>
    @endif
    <form method="POST" action="{{ route('dashboard.scan', $farm) }}">
        @csrf
        <button class="rounded-full border border-line px-3 py-1.5 text-xs font-semibold hover:bg-cream">{{ __('site.dash.scan.run') }}</button>
    </form>
</div>
