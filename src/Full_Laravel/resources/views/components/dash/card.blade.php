@props(['title' => null, 'id' => null, 'action' => null, 'actionHref' => null])
<section @if ($id) id="{{ $id }}" @endif {{ $attributes->merge(['class' => 'scroll-mt-24 rounded-2xl border border-line bg-white']) }}>
    <header class="flex items-center justify-between gap-3 px-5 pt-5 pb-3">
        @if ($title)
            <h2 class="text-base font-bold">{{ $title }}</h2>
        @endif
        {{ $tools ?? '' }}
        @if ($action)
            <a href="{{ $actionHref }}" class="text-sm font-semibold text-adopted hover:underline">{{ $action }}</a>
        @endif
    </header>
    {{ $slot }}
</section>
