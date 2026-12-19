@php
    use App\Enums\PaymentStatus;
    use App\Support\WhatsApp;
    $options = $palm->allowedStatuses();
    $pending = $adoption?->payment_status === PaymentStatus::Pending;
    $section = 'rounded-2xl border border-line bg-white';
    $summary = 'flex cursor-pointer list-none items-center justify-between gap-2 px-4 py-3 text-sm font-bold [&::-webkit-details-marker]:hidden';
    $who = $adoption ? ($adoption->adopter?->name ?? $adoption->visitor_name) : null;
    $chip = 'rounded-full border border-line px-3 py-1.5 text-xs font-semibold hover:bg-cream';
@endphp
<article class="grid gap-3" data-palm-card-body data-palm-id="{{ $palm->id }}" data-palm-status="{{ $palm->status->value }}" data-adopter="{{ $who }}" aria-label="{{ $palm->label() }}">
    <div class="flex gap-3">
        @if ($palm->photoUrl())
            <img src="{{ $palm->photoUrl() }}" alt="" class="size-20 shrink-0 rounded-xl object-cover ring-1 ring-line">
        @else
            <span class="grid size-20 shrink-0 place-items-center rounded-xl bg-cream text-2xl" aria-hidden="true">🌴</span>
        @endif
        <div class="min-w-0 flex-1">
            <h2 class="text-lg font-bold leading-tight">{{ $palm->label() }}</h2>
            @if ($palm->code) <p class="font-mono text-xs text-muted" dir="ltr">{{ $palm->code }}</p> @endif
            <p class="mt-0.5 text-xs text-muted">
                {{ $palm->keeper_name ? __('site.manage.palms.keeper').': '.$palm->keeper_name : '' }}
                @if ($palm->age_years) · {{ __('site.manage.palms.age') }}: {{ $palm->age_years }} @endif
                @if ($palm->lat === null) · {{ __('site.farm_map.not_on_map') }} @endif
            </p>
            <div class="mt-2 flex flex-wrap items-center gap-2">
                @if (count($options) > 1)
                    <form method="POST" action="{{ route('dashboard.palm-status', $palm) }}" data-card-form data-autosend>
                        @csrf
                        <label class="sr-only" for="card-status">{{ __('site.dash.owner.status') }}</label>
                        <select id="card-status" name="status" class="rounded-full border border-line bg-white py-1.5 ps-3 pe-8 text-xs font-semibold" style="color: {{ $palm->status->hex() }}">
                            @foreach ($options as $option)
                                <option value="{{ $option->value }}" @selected($option === $palm->status)>{{ $option->getLabel() }}</option>
                            @endforeach
                        </select>
                    </form>
                @else
                    <x-status-badge :status="$palm->status" />
                @endif
                <a href="{{ route('palms.show', $palm) }}" target="_blank" class="{{ $chip }}">{{ __('site.farm_map.public') }}</a>
            </div>
        </div>
    </div>
    @if (count($options) > 1)
        <p class="-mt-1 text-xs text-muted">{{ __('site.dash.owner.change_hint') }}</p>
    @endif

    {{-- Adoption --}}
    <details class="{{ $section }}" open>
        <summary class="{{ $summary }}">{{ __('site.farm_map.adoption') }}
            @if ($adoption) <x-status-badge :status="$palm->status" :label="$adoption->payment_status->getLabel()" /> @endif
        </summary>
        <div class="grid gap-3 border-t border-line px-4 py-3 text-sm">
            @if (! $adoption)
                <p class="text-muted">{{ __('site.farm_map.no_adoption') }}</p>
                @if ($palm->status === \App\Enums\PalmStatus::Available)
                    @if ($plans->isEmpty())
                        <p class="text-xs text-muted">{{ __('site.adopt_for.no_plans') }}</p>
                    @else
                        <details class="rounded-xl bg-adopted-soft/60 p-3" data-adopt-for>
                            <summary class="cursor-pointer text-sm font-bold text-adopted">{{ __('site.adopt_for.title') }}</summary>
                            <form method="POST" action="{{ route('dashboard.farm.adopt', $palm) }}" data-card-form class="mt-3 grid gap-3">
                                @csrf
                                <p class="text-xs text-muted">{{ __('site.adopt_for.lead') }}</p>
                                <input type="hidden" name="adopter_id" value="" data-person-id>
                                <div data-person-picker data-url="{{ route('dashboard.farm.adopters') }}" data-none="{{ __('site.adopt_for.no_match') }}">
                                    <label class="sr-only" for="card-person">{{ __('site.adopt_for.search') }}</label>
                                    <div class="flex items-center gap-2 rounded-full border border-line bg-white px-3 py-2">
                                        <svg class="size-4 shrink-0 text-muted" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="9" cy="9" r="6"/><path d="m14 14 4 4" stroke-linecap="round"/></svg>
                                        <input id="card-person" type="search" autocomplete="off" placeholder="{{ __('site.adopt_for.search') }}" data-person-search class="min-w-0 flex-1 bg-transparent text-sm outline-none">
                                    </div>
                                    <ul data-person-results class="mt-1 grid gap-1"></ul>
                                    <div data-person-chosen hidden class="flex items-center justify-between gap-2 rounded-xl bg-white px-3 py-2 text-sm ring-1 ring-adopted/30">
                                        <span><span class="text-xs text-muted">{{ __('site.adopt_for.chosen') }}:</span> <span class="font-semibold" data-person-name></span></span>
                                        <button type="button" data-person-clear class="text-xs font-semibold text-adopted hover:underline">{{ __('site.adopt_for.change') }}</button>
                                    </div>
                                </div>
                                <fieldset class="grid gap-2" data-new-person>
                                    <legend class="text-xs font-bold">{{ __('site.adopt_for.new_person') }}</legend>
                                    <x-field name="visitor_name" :label="__('site.manage.adoptions.name')" maxlength="120" />
                                    <x-field name="visitor_phone" type="tel" :label="__('site.manage.adoptions.phone')" maxlength="40" />
                                    <x-field name="visitor_email" type="email" :label="__('site.manage.adoptions.email')" maxlength="200" />
                                </fieldset>
                                <x-field name="gift_for" :label="__('site.manage.adoptions.gift_for')" maxlength="120" />
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label for="card-plan" class="block text-sm font-medium text-stone-800">{{ __('site.adopt_for.plan') }}</label>
                                        <select id="card-plan" name="plan_id" data-plan-select class="mt-1 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm">
                                            @foreach ($plans as $plan)
                                                <option value="{{ $plan->id }}" data-price="{{ (float) $plan->price_aed }}">{{ $plan->tr('name') }} · AED {{ number_format((float) $plan->price_aed) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label for="card-adopt-amount" class="block text-sm font-medium text-stone-800">{{ __('site.adopt_for.amount') }}</label>
                                        <input id="card-adopt-amount" name="amount_aed" type="number" min="0" step="0.01" required value="{{ (float) $plans->first()->price_aed }}" data-plan-amount
                                               class="mt-1 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm">
                                    </div>
                                </div>
                                <div>
                                    <label for="card-method" class="block text-sm font-medium text-stone-800">{{ __('site.adopt_for.method') }}</label>
                                    <select id="card-method" name="payment_method" class="mt-1 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm">
                                        @foreach (\App\Enums\PaymentMethod::cases() as $method)
                                            <option value="{{ $method->value }}" @selected($method === \App\Enums\PaymentMethod::Cash)>{{ $method->getLabel() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <label class="flex items-start gap-2 text-sm">
                                    <input type="hidden" name="paid" value="0">
                                    <input type="checkbox" name="paid" value="1" checked class="mt-1 accent-[#2E7D4F]">
                                    <span><span class="font-semibold">{{ __('site.adopt_for.paid') }}</span><span class="block text-xs text-muted">{{ __('site.adopt_for.paid_hint') }}</span></span>
                                </label>
                                <button class="justify-self-start rounded-full bg-adopted px-5 py-2 text-sm font-semibold text-white hover:bg-[#25653f]">{{ __('site.adopt_for.submit') }}</button>
                            </form>
                        </details>
                    @endif
                @endif
            @else
                <div>
                    <p class="font-semibold">{{ $who }}
                        @unless ($adoption->adopter) <span class="text-xs font-normal text-muted">· {{ __('site.dash.owner.visitor') }}</span> @endunless
                    </p>
                    @if ($adoption->gift_for) <p class="text-xs text-muted">{{ __('site.manage.adoptions.gift_for_line', ['name' => $adoption->gift_for]) }}</p> @endif
                    <p class="text-xs text-muted" dir="ltr">{{ $adoption->visitor_phone ?: $adoption->visitor_email ?: '—' }}</p>
                    <p class="mt-1 text-xs text-muted">{{ $adoption->plan?->tr('name') }} · {{ $adoption->payment_method->getLabel() }} · AED {{ number_format((float) $adoption->amount_aed) }}</p>
                    <p class="text-xs text-muted">{{ __('site.manage.adoptions.requested') }}: {{ $adoption->created_at->diffForHumans() }}</p>
                </div>
                @if ($pending)
                    <form method="POST" action="{{ route('dashboard.confirm', $adoption) }}" data-card-form class="flex flex-wrap items-end gap-2 rounded-xl bg-adopted-soft p-3">
                        @csrf
                        <div class="flex-1">
                            <label class="text-xs font-semibold" for="card-amount">{{ __('site.manage.adoptions.amount_received') }}</label>
                            <input id="card-amount" name="amount_aed" type="number" min="1" step="0.01" value="{{ (float) $adoption->amount_aed }}" required class="mt-1 w-full rounded-lg border border-line bg-white px-3 py-1.5 text-sm">
                        </div>
                        <button class="rounded-full bg-adopted px-4 py-2 text-xs font-semibold text-white hover:bg-[#25653f]">{{ __('site.manage.adoptions.confirm') }}</button>
                    </form>
                @endif
                <div class="flex flex-wrap gap-2">
                    @if ($adoption->visitor_phone)
                        <a href="{{ WhatsApp::link($adoption->visitor_phone, WhatsApp::adoptionMessage($adoption)) }}" target="_blank" rel="noopener" class="{{ $chip }}">{{ __('site.manage.adoptions.whatsapp') }}</a>
                    @endif
                    <a href="{{ route('adoptions.show', ['locale' => $adoption->locale ?: app()->getLocale(), 'adoption' => $adoption]) }}" target="_blank" class="{{ $chip }}">{{ __('site.manage.adoptions.visitor_page') }}</a>
                    <form method="POST" action="{{ route('dashboard.cancel', $adoption) }}" data-card-form data-confirm="{{ __('site.manage.adoptions.cancel_question') }}">
                        @csrf
                        <button class="rounded-full px-3 py-1.5 text-xs font-semibold text-harvest hover:bg-harvest-soft">{{ __('site.manage.adoptions.cancel') }}</button>
                    </form>
                </div>
                <details>
                    <summary class="cursor-pointer text-xs font-semibold text-adopted">{{ __('site.manage.adoptions.edit_contact') }}</summary>
                    <form method="POST" action="{{ route('dashboard.adoptions.update', $adoption) }}" data-card-form class="mt-2 grid gap-3">
                        @csrf @method('PUT')
                        <x-field name="visitor_name" :label="__('site.manage.adoptions.name')" :value="$adoption->visitor_name" required maxlength="120" />
                        <x-field name="visitor_phone" type="tel" :label="__('site.manage.adoptions.phone')" :value="$adoption->visitor_phone" maxlength="40" />
                        <x-field name="visitor_email" type="email" :label="__('site.manage.adoptions.email')" :value="$adoption->visitor_email" maxlength="200" />
                        <x-field name="gift_for" :label="__('site.manage.adoptions.gift_for')" :value="$adoption->gift_for" maxlength="120" />
                        <button class="justify-self-start rounded-full bg-ink px-4 py-2 text-xs font-semibold text-white">{{ __('site.manage.save') }}</button>
                    </form>
                </details>
            @endif
        </div>
    </details>

    {{-- Chat with an adopter who has an account --}}
    @if ($chat !== null)
        <details class="{{ $section }}">
            <summary class="{{ $summary }}">{{ __('site.farm_map.chat') }}</summary>
            <div class="grid gap-2 border-t border-line px-4 py-3">
                @forelse ($chat as $m)
                    @include('dashboard._message', ['m' => $m])
                @empty
                    <p class="text-sm text-muted">{{ __('site.dash.chat.empty') }}</p>
                @endforelse
                <form method="POST" action="{{ route('dashboard.chat.send', [$farm, $adoption->adopter]) }}" data-card-form class="flex gap-2">
                    @csrf
                    <label class="sr-only" for="card-message">{{ __('site.dash.chat.placeholder') }}</label>
                    <input id="card-message" name="body" required maxlength="2000" placeholder="{{ __('site.dash.chat.placeholder') }}" class="min-w-0 flex-1 rounded-full border border-line px-3 py-2 text-sm">
                    <button class="rounded-full bg-adopted px-4 py-2 text-xs font-semibold text-white">{{ __('site.dash.chat.send') }}</button>
                </form>
                <a href="{{ route('dashboard.messages', ['farm' => $farm->id, 'adopter' => $adoption->adopter->id]) }}" class="text-xs font-semibold text-adopted hover:underline">{{ __('site.farm_map.open_chat') }}</a>
            </div>
        </details>
    @endif

    {{-- Keeper updates for this palm --}}
    <details class="{{ $section }}">
        <summary class="{{ $summary }}">{{ __('site.farm_map.updates') }} <span class="text-xs font-semibold text-muted">{{ $updates->count() }}</span></summary>
        <div class="grid gap-3 border-t border-line px-4 py-3 text-sm">
            <form method="POST" action="{{ route('dashboard.updates.store') }}" enctype="multipart/form-data" data-card-form class="grid gap-2 rounded-xl bg-cream p-3">
                @csrf
                <input type="hidden" name="farm_id" value="{{ $farm->id }}">
                <input type="hidden" name="palm_number" value="{{ $palm->number }}">
                <p class="text-xs font-bold">{{ __('site.farm_map.post') }}</p>
                <label class="sr-only" for="card-update-photo">{{ __('site.manage.photo') }}</label>
                <input id="card-update-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" capture="environment"
                       class="block w-full rounded-lg border border-line bg-white px-2 py-1.5 text-xs file:me-2 file:rounded-full file:border-0 file:bg-cream file:px-3 file:py-1 file:font-semibold">
                <label class="sr-only" for="card-text-ar">{{ __('site.manage.updates.note_ar') }}</label>
                <textarea id="card-text-ar" name="text_ar" rows="2" dir="rtl" placeholder="{{ __('site.manage.updates.note_ar') }}" class="rounded-lg border border-line bg-white px-3 py-2 text-sm"></textarea>
                <label class="sr-only" for="card-text-en">{{ __('site.manage.updates.note_en') }}</label>
                <textarea id="card-text-en" name="text_en" rows="2" dir="ltr" placeholder="{{ __('site.manage.updates.note_en') }}" class="rounded-lg border border-line bg-white px-3 py-2 text-sm"></textarea>
                <button class="justify-self-start rounded-full bg-ink px-4 py-2 text-xs font-semibold text-white">{{ __('site.farm_map.post') }}</button>
            </form>
            @forelse ($updates as $update)
                <div class="flex gap-3">
                    @if ($update->photoUrl())
                        <img src="{{ $update->photoUrl() }}" alt="" class="size-14 shrink-0 rounded-lg object-cover" loading="lazy">
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="break-words">{{ $update->tr('text') }}</p>
                        <p class="text-xs text-muted">{{ $update->created_at->diffForHumans() }} · {{ $update->author?->name }}</p>
                        <div class="mt-1 flex gap-3 text-xs font-semibold">
                            <a href="{{ route('dashboard.updates.send', $update) }}" class="text-adopted hover:underline">{{ __('site.manage.updates.send') }}</a>
                            <form method="POST" action="{{ route('dashboard.updates.destroy', $update) }}" data-card-form data-confirm="{{ __('site.manage.are_you_sure') }}">
                                @csrf @method('DELETE')
                                <button class="text-harvest hover:underline">{{ __('site.manage.delete') }}</button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <p class="text-muted">{{ __('site.farm_map.no_updates') }}</p>
            @endforelse
        </div>
    </details>

    {{-- Edit details and photo --}}
    <details class="{{ $section }}">
        <summary class="{{ $summary }}">{{ __('site.farm_map.edit') }}</summary>
        <form method="POST" action="{{ route('dashboard.palms.update', $palm) }}" enctype="multipart/form-data" data-card-form class="grid gap-3 border-t border-line px-4 py-3">
            @csrf @method('PUT')
            <input type="hidden" name="farm_id" value="{{ $palm->farm_id }}">
            <input type="hidden" name="slug" value="{{ $palm->slug }}">
            <x-field name="number" type="number" min="1" :label="__('site.manage.palms.number')" :value="$palm->number" required />
            <x-field name="variety_en" :label="__('site.manage.palms.variety_en')" :value="$palm->variety_en" required maxlength="255" />
            <x-field name="variety_ar" :label="__('site.manage.palms.variety_ar')" :value="$palm->variety_ar" required maxlength="255" dir="rtl" />
            <x-dash.textarea name="story_en" :label="__('site.manage.story_en')" :value="$palm->story_en" />
            <x-dash.textarea name="story_ar" :label="__('site.manage.story_ar')" :value="$palm->story_ar" dir="rtl" />
            <x-field name="age_years" type="number" min="0" :label="__('site.manage.palms.age')" :value="$palm->age_years" />
            <x-field name="keeper_name" :label="__('site.manage.palms.keeper')" :value="$palm->keeper_name" maxlength="255" />
            <x-dash.photo :label="__('site.manage.photo')" :current="$palm->photoUrl()" :hint="__('site.manage.photo_hint')" removable />
            <button class="justify-self-start rounded-full bg-ink px-5 py-2 text-sm font-semibold text-white">{{ __('site.manage.save') }}</button>
        </form>
    </details>

    {{-- QR code --}}
    <details class="{{ $section }}">
        <summary class="{{ $summary }}">{{ __('site.farm_map.qr') }}</summary>
        <div class="flex items-center gap-4 border-t border-line px-4 py-3" data-qr>
            <img src="{{ $qr }}" alt="{{ __('site.farm_map.qr') }}" class="size-28 rounded-lg ring-1 ring-line" data-qr-image>
            <div class="grid gap-2 text-xs">
                <p class="text-muted">{{ __('site.farm_map.qr_hint') }}</p>
                <p class="break-all font-mono text-muted" dir="ltr">{{ $qrUrl }}</p>
                <button type="button" data-qr-print data-qr-title="{{ $palm->label() }}{{ $palm->code ? ' · '.$palm->code : '' }}" class="justify-self-start rounded-full bg-ink px-4 py-2 font-semibold text-white">{{ __('site.farm_map.print_qr') }}</button>
            </div>
        </div>
    </details>
</article>
