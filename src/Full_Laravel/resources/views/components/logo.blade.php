<a href="{{ route('home') }}" {{ $attributes->merge(['class' => 'flex items-center gap-2.5 font-bold text-ink']) }}>
    <span class="grid size-9 place-items-center rounded-xl bg-adopted text-white">
        <x-palm-icon class="size-5" />
    </span>
    <span class="text-[15px] leading-tight sm:text-base">{{ __('site.meta.title') }}</span>
</a>
