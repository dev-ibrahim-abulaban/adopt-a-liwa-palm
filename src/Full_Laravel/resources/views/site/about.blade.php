<x-layout :title="__('site.map.more')">
    <section class="mx-auto max-w-6xl px-4 py-16 sm:py-20">
        <p class="text-sm font-medium text-adopted">{{ __('site.home.eyebrow') }}</p>
        <h1 class="mt-3 text-4xl font-bold tracking-tight sm:text-5xl">{{ __('site.home.title') }}</h1>
        <p class="mt-4 max-w-2xl text-xl text-muted">{{ __('site.home.lead') }}</p>
        @if ($farm?->is_sample)
            <p class="mt-6 inline-block rounded-lg bg-available-soft px-4 py-2 text-sm text-[#8a6210] ring-1 ring-available/30">{{ __('site.home.sample') }}</p>
        @endif
    </section>

    <section id="how" class="scroll-mt-20 border-y border-line bg-white">
        <div class="mx-auto max-w-6xl px-4 py-14">
            <h2 class="text-2xl font-semibold">{{ __('site.home.steps_title') }}</h2>
            <ol class="mt-8 grid gap-6 sm:grid-cols-3">
                @foreach (__('site.home.steps') as $step)
                    <li class="rounded-xl border border-stone-200 p-5">
                        <span class="text-sm font-semibold text-amber-700">{{ $loop->iteration }}</span>
                        <h3 class="mt-2 font-semibold">{{ $step['title'] }}</h3>
                        <p class="mt-2 text-sm text-stone-600">{{ $step['body'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    <section id="palms" class="mx-auto max-w-6xl scroll-mt-20 px-4 py-14">
        <h2 class="text-2xl font-semibold">{{ __('site.home.palms_title') }}</h2>
        <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($palms as $palm)
                <a href="{{ route('palms.show', $palm) }}" class="group overflow-hidden rounded-xl border border-stone-200 bg-white transition-shadow hover:shadow-md">
                    <x-palm-picture :palm="$palm" class="aspect-[4/3] w-full" />
                    <div class="flex flex-col gap-1 p-4">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="font-semibold group-hover:text-amber-900">{{ $palm->tr('variety') }} · {{ __('site.palm.palm') }} {{ $palm->number }}</h3>
                            @if ($palm->farm->is_sample)
                                <x-sample-badge />
                            @endif
                        </div>
                        <p class="text-sm text-stone-600">{{ $palm->tr('story') }}</p>
                        @unless ($palm->isAvailable())
                            <p class="mt-1 text-xs font-medium text-stone-500">{{ $palm->status->getLabel() }}</p>
                        @endunless
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    @if ($updates->isNotEmpty())
        <section class="border-t border-stone-200 bg-white">
            <div class="mx-auto max-w-6xl px-4 py-14">
                <h2 class="text-2xl font-semibold">{{ __('site.home.updates_title') }}</h2>
                <div class="mt-6 grid gap-6 sm:grid-cols-3">
                    @foreach ($updates as $update)
                        @include('site._update', ['update' => $update])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <div class="mx-auto max-w-6xl px-4 py-14">
        @include('site._harvest')
    </div>
</x-layout>
