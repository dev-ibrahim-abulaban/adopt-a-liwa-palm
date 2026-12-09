@props(['status', 'label' => null])
@php
    $classes = [
        'available' => 'bg-available-soft text-[#8a6210]',
        'reserved' => 'bg-reserved-soft text-muted',
        'adopted' => 'bg-adopted-soft text-adopted',
        'harvest' => 'bg-harvest-soft text-harvest',
    ][$status->value];
@endphp
<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold {$classes}"]) }}>
    <span class="size-2 rounded-full" style="background: {{ $status->hex() }}"></span>
    {{ $label ?? $status->getLabel() }}
</span>
