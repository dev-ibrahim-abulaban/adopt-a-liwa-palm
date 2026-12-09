@props(['name' => 'photo', 'label', 'current' => null, 'hint' => null, 'capture' => false, 'removable' => false])
<div>
    <label for="{{ $name }}" class="block text-sm font-medium text-stone-800">{{ $label }}</label>
    @if ($current)
        <div class="mt-2 flex items-center gap-3">
            <img src="{{ $current }}" alt="{{ __('site.manage.photo_current') }}" class="size-20 rounded-lg object-cover ring-1 ring-line">
            @if ($removable)
                <label class="flex items-center gap-2 text-sm text-muted"><input type="checkbox" name="remove_photo" value="1" class="accent-[#B4532A]"> {{ __('site.manage.photo_remove') }}</label>
            @endif
        </div>
    @endif
    <input id="{{ $name }}" name="{{ $name }}" type="file" accept="image/jpeg,image/png,image/webp" @if ($capture) capture="environment" @endif
           class="mt-2 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm file:me-3 file:rounded-full file:border-0 file:bg-cream file:px-3 file:py-1.5 file:text-sm file:font-semibold"
           @error($name) aria-invalid="true" @enderror>
    @if ($hint) <p class="mt-1 text-xs text-stone-500">{{ $hint }}</p> @endif
    @error($name) <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
</div>
