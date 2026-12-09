@php
    use App\Enums\PalmStatus;
    use App\Enums\PaymentStatus;
    use App\Support\WhatsApp;
    $farmOptions = $farms->mapWithKeys(fn ($f) => [$f->id => $f->tr('name')])->all();
    $paymentOptions = collect(PaymentStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->getLabel()])->all();
@endphp
<x-dash.shell :user="$user" :title="__('site.manage.adoptions.title')">
    <x-dash.heading :title="__('site.manage.adoptions.title')" :lead="__('site.manage.adoptions.lead')" />

    <section class="mt-6 flex flex-col rounded-2xl border border-line bg-white pt-5 lg:min-h-0 lg:flex-1">
        <x-dash.search :placeholder="__('site.manage.adoptions.search')">
            @if ($farms->count() > 1)
                <x-dash.filter name="farm" :label="__('site.manage.farm')" :options="$farmOptions" />
            @endif
            <x-dash.filter name="payment" :label="__('site.manage.adoptions.payment')" :options="$paymentOptions"
                           :colors="['pending' => PalmStatus::Reserved->hex(), 'confirmed' => PalmStatus::Adopted->hex(), 'cancelled' => '#B8B2A7']" />
        </x-dash.search>
        <ul class="divide-y divide-line border-t border-line lg:min-h-0 lg:flex-1 lg:overflow-y-auto">
            @forelse ($adoptions as $adoption)
                @php $pending = $adoption->payment_status === PaymentStatus::Pending; @endphp
                <li class="flex flex-wrap gap-x-6 gap-y-3 px-5 py-4">
                    <div class="min-w-[14rem] flex-1">
                        <p class="font-semibold">{{ $adoption->adopter?->name ?? $adoption->visitor_name }}
                            @if ($adoption->gift_for) <span class="font-normal text-muted">· {{ __('site.manage.adoptions.gift_for_line', ['name' => $adoption->gift_for]) }}</span> @endif
                        </p>
                        <p class="text-xs text-muted" dir="ltr">{{ $adoption->visitor_phone ?: $adoption->visitor_email ?: '—' }}</p>
                        <p class="mt-1 text-xs text-muted">{{ __('site.manage.adoptions.requested') }}: {{ $adoption->created_at->diffForHumans() }}</p>
                    </div>
                    <div class="min-w-[14rem] flex-1 text-sm">
                        <p>{{ $adoption->palm->label() }} · <span class="text-muted">{{ $adoption->palm->farm->tr('name') }}</span></p>
                        <p class="text-xs text-muted">{{ $adoption->plan?->tr('name') }} · {{ $adoption->payment_method->getLabel() }} · AED {{ number_format((float) $adoption->amount_aed) }}</p>
                        <div class="mt-1.5"><x-status-badge :status="$adoption->payment_status === PaymentStatus::Confirmed ? PalmStatus::Adopted : ($pending ? PalmStatus::Reserved : PalmStatus::Available)" :label="$adoption->payment_status->getLabel()" /></div>
                    </div>
                    <div class="flex w-full flex-wrap items-center gap-2">
                        @if ($pending)
                            <details class="relative">
                                <summary class="cursor-pointer list-none rounded-full bg-adopted px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-[#25653f]">{{ __('site.manage.adoptions.confirm') }}</summary>
                                <form method="POST" action="{{ route('dashboard.confirm', $adoption) }}" class="absolute start-0 z-20 mt-2 grid w-72 gap-3 rounded-2xl border border-line bg-white p-4 shadow-lg">
                                    @csrf
                                    <p class="text-sm font-semibold">{{ __('site.manage.adoptions.confirm_question', ['name' => $adoption->visitor_name]) }}</p>
                                    <label class="text-xs text-muted" for="amount-{{ $adoption->id }}">{{ __('site.manage.adoptions.amount_received') }}</label>
                                    <input id="amount-{{ $adoption->id }}" name="amount_aed" type="number" min="1" step="0.01" value="{{ (float) $adoption->amount_aed }}" required
                                           class="-mt-2 rounded-lg border border-line px-3 py-2 text-sm">
                                    <button class="rounded-full bg-adopted px-4 py-2 text-sm font-semibold text-white hover:bg-[#25653f]">{{ __('site.manage.adoptions.confirm') }}</button>
                                </form>
                            </details>
                        @endif
                        @if ($adoption->visitor_phone)
                            <a href="{{ WhatsApp::link($adoption->visitor_phone, WhatsApp::adoptionMessage($adoption)) }}" target="_blank" rel="noopener" class="rounded-full border border-line px-3 py-1.5 text-xs font-semibold hover:bg-cream">{{ __('site.manage.adoptions.whatsapp') }}</a>
                        @endif
                        <a href="{{ route('adoptions.show', ['locale' => $adoption->locale ?: app()->getLocale(), 'adoption' => $adoption]) }}" target="_blank" class="rounded-full border border-line px-3 py-1.5 text-xs font-semibold hover:bg-cream">{{ __('site.manage.adoptions.visitor_page') }}</a>
                        <a href="{{ route('dashboard.adoptions.edit', $adoption) }}" class="rounded-full border border-line px-3 py-1.5 text-xs font-semibold hover:bg-cream">{{ __('site.manage.adoptions.edit_contact') }}</a>
                        @if ($adoption->payment_status !== PaymentStatus::Cancelled)
                            <form method="POST" action="{{ route('dashboard.cancel', $adoption) }}" data-confirm="{{ __('site.manage.adoptions.cancel_question') }}">
                                @csrf
                                <button class="rounded-full px-3 py-1.5 text-xs font-semibold text-harvest hover:bg-harvest-soft">{{ __('site.manage.adoptions.cancel') }}</button>
                            </form>
                        @endif
                    </div>
                </li>
            @empty
                <li class="px-5 py-8 text-center text-sm text-muted">{{ request('q') ? __('site.manage.no_results') : __('site.manage.empty') }}</li>
            @endforelse
        </ul>
        <x-dash.pager :items="$adoptions" />
    </section>
</x-dash.shell>
