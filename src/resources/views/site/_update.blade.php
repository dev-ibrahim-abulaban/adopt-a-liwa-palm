<article class="overflow-hidden rounded-xl border border-stone-200 bg-white">
    @if ($update->photo_path)
        <img src="{{ $update->photoUrl() }}" alt="" class="aspect-[4/3] w-full object-cover" loading="lazy">
    @endif
    <div class="p-4">
        <p class="text-xs text-stone-500">
            <time datetime="{{ $update->created_at->toIso8601String() }}">{{ $update->created_at->locale(app()->getLocale())->translatedFormat('j F Y') }}</time>
            @if ($update->palm)
                · {{ $update->palm->label() }}
            @endif
        </p>
        @if ($text = $update->tr('text'))
            <p class="mt-2 text-stone-800">{{ $text }}</p>
        @endif
    </div>
</article>
