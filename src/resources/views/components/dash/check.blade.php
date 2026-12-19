@props(['name', 'label', 'checked' => false, 'hint' => null])
<div>
    <input type="hidden" name="{{ $name }}" value="0">
    <label class="flex items-start gap-3">
        <input type="checkbox" id="{{ $name }}" name="{{ $name }}" value="1" @checked(old($name, $checked))
               class="mt-1 size-4 rounded border-stone-300 accent-[#2E7D4F]">
        <span>
            <span class="block text-sm font-medium text-stone-800">{{ $label }}</span>
            @if ($hint) <span class="block text-xs text-stone-500">{{ $hint }}</span> @endif
        </span>
    </label>
</div>
