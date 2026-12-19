<a href="{{ route('home') }}" {{ $attributes->merge(['class' => 'flex items-center gap-2.5 font-bold text-ink']) }}>
    <span class="grid size-9 place-items-center rounded-xl bg-adopted text-white">
        <x-palm-icon class="size-5" />
    </span>
    <span class="hidden whitespace-nowrap text-base sm:inline">{{ __('site.meta.title') }}</span>
</a>
