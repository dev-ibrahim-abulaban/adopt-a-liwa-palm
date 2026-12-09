@props(['name', 'label', 'value' => null, 'rows' => 3, 'hint' => null])
<div>
    <label for="{{ $name }}" class="block text-sm font-medium text-stone-800">{{ $label }}</label>
    <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $rows }}"
              {{ $attributes->merge(['class' => 'mt-1 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-base focus:border-amber-600 focus:ring-2 focus:ring-amber-200 focus:outline-none']) }}
              @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>{{ old($name, $value) }}</textarea>
    @if ($hint) <p class="mt-1 text-xs text-stone-500">{{ $hint }}</p> @endif
    @error($name) <p id="{{ $name }}-error" class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
</div>
