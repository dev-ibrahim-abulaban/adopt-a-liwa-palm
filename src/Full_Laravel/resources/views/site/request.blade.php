@php
    $amount = __('site.adopt.aed', ['amount' => number_format((float) $adoption->amount_aed)]);
    $cancelled = $adoption->payment_status === \App\Enums\PaymentStatus::Cancelled;
@endphp
<x-layout :title="__('site.request.title')">
    <div class="mx-auto max-w-2xl px-4 py-12">
        <div class="flex items-center gap-4">
            <x-palm-picture :palm="$palm" class="h-20 w-20 shrink-0 rounded-xl" />
            <div>
                <h1 class="text-3xl font-semibold tracking-tight">{{ $cancelled ? $adoption->payment_status->getLabel() : __('site.request.title') }}</h1>
                <p class="mt-1 text-stone-700">{{ __('site.request.lead', ['name' => $adoption->displayName(), 'palm' => $palm->label()]) }}</p>
            </div>
        </div>

        <p class="mt-6 text-sm">
            <span class="text-stone-500">{{ __('site.request.status') }}:</span>
            <span class="font-medium">{{ $adoption->payment_status->getLabel() }}</span>
        </p>

        @if ($cancelled)
            <p class="mt-6 rounded-lg bg-stone-100 px-4 py-3">{{ __('site.request.cancelled') }}</p>
        @else
            <section class="mt-8 rounded-2xl border border-stone-200 bg-white p-6">
                <h2 class="text-xl font-semibold">{{ __('site.request.next_title') }}</h2>
                <p class="mt-1 text-sm text-stone-500">{{ $adoption->plan->tr('name') }} · {{ $amount }}</p>
                @if ($adoption->payment_method === \App\Enums\PaymentMethod::Link)
                    @if ($farm->payment_link)
                        <p class="mt-3 text-stone-700">{{ __('site.request.pay_link', ['amount' => $amount]) }}</p>
                        <a href="{{ $farm->payment_link }}" rel="noopener" target="_blank"
                           class="mt-4 inline-block rounded-lg bg-amber-800 px-5 py-3 font-medium text-white hover:bg-amber-900">{{ __('site.request.pay_link_button') }}</a>
                    @else
                        <p class="mt-3 text-stone-700">{{ __('site.request.pay_link_missing') }}</p>
                    @endif
                @else
                    <p class="mt-3 text-stone-700">{{ __('site.request.pay_cash', ['amount' => $amount]) }}</p>
                @endif
            </section>
            <p class="mt-4 text-sm text-stone-600">{{ __('site.request.keep_link') }}</p>
        @endif

        <div class="mt-10">
            @include('site._harvest', ['adoption' => $adoption])
        </div>
    </div>
</x-layout>
