@props(['label', 'value', 'sub' => null, 'tone' => 'ink'])
<div class="rounded-2xl border border-line bg-white p-5">
    <p class="text-sm font-medium text-muted">{{ $label }}</p>
    <p @class(['mt-2 text-2xl font-bold tabular-nums sm:text-3xl', 'text-ink' => $tone === 'ink', 'text-adopted' => $tone === 'adopted', 'text-harvest' => $tone === 'harvest'])>{{ $value }}</p>
    @if ($sub)
        <p class="mt-1 text-xs font-medium text-muted">{{ $sub }}</p>
    @endif
</div>
