{{--
    A filter menu at the end of <x-dash.search>, like the home map's status
    menu. "colors" (value => hex) adds a coloured dot to each choice and
    "counts" (value => number) a count. Choosing sends the search form.
--}}
@props(['name', 'label', 'options' => [], 'colors' => [], 'counts' => null, 'value' => null, 'live' => false, 'all' => null])
@php
    $value = (string) ($value ?? request($name, ''));
    $value = array_key_exists($value, $options) ? $value : '';
    $all ??= $label.': '.__('site.manage.all');
    $ink = '#1F2A1D';
    $show = fn ($text, $key) => $counts !== null ? $text.' · '.($key === '' ? array_sum($counts) : ($counts[$key] ?? 0)) : $text;
@endphp
<div class="relative flex shrink-0 items-center border-s border-line p-1.5" data-bar-menu @unless ($live) data-submit @endunless>
    <input type="hidden" name="{{ $name }}" value="{{ $value }}" data-bar-value>
    <button type="button" data-bar-toggle aria-haspopup="listbox" aria-expanded="false" aria-label="{{ $label }}"
            class="flex items-center gap-2 rounded-xl px-3 py-1.5 text-sm font-semibold hover:bg-cream focus-visible:outline-2 focus-visible:outline-adopted">
        @if ($colors)
            <span data-bar-dot class="size-2.5 shrink-0 rounded-full" style="background: {{ $colors[$value] ?? $ink }}"></span>
        @endif
        <span data-bar-label class="whitespace-nowrap">{{ $value === '' ? $show($all, '') : $show($options[$value], $value) }}</span>
        <svg class="size-3 shrink-0 text-muted" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m3 4.5 3 3 3-3" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </button>
    <ul data-bar-list role="listbox" hidden aria-label="{{ $label }}"
        class="absolute end-0 top-full z-30 mt-2 max-h-80 w-64 overflow-y-auto rounded-2xl border border-line bg-white p-1.5 shadow-xl shadow-black/10">
        @foreach (['' => $all] + $options as $key => $text)
            <li role="option" tabindex="-1" data-value="{{ $key }}" data-label="{{ $text }}" data-color="{{ $colors[$key] ?? $ink }}" aria-selected="{{ (string) $key === $value ? 'true' : 'false' }}"
                class="flex cursor-pointer items-center justify-between gap-3 rounded-xl px-3 py-2.5 text-sm hover:bg-cream focus:bg-cream focus:outline-none aria-selected:font-semibold">
                <span class="flex items-center gap-2.5">
                    @if ($colors) <span class="size-2.5 shrink-0 rounded-full" style="background: {{ $colors[$key] ?? $ink }}"></span> @endif
                    <span>{{ $text }}</span>
                </span>
                @if ($counts !== null)
                    <span class="tabular-nums text-muted" data-bar-count>{{ (string) $key === '' ? array_sum($counts) : ($counts[$key] ?? 0) }}</span>
                @endif
            </li>
        @endforeach
    </ul>
</div>
