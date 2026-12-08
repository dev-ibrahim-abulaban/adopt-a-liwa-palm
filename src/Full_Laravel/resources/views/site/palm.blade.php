<x-layout :title="$palm->label()">
    <div class="mx-auto max-w-6xl px-4 py-10">
        <a href="{{ route('home') }}#palms" class="text-sm text-amber-800 hover:underline">{{ __('site.palm.back') }}</a>

        <div class="mt-6 grid gap-10 lg:grid-cols-2">
            <div>
                <x-palm-picture :palm="$palm" class="aspect-[4/3] w-full rounded-2xl" />
            </div>

            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-3xl font-semibold tracking-tight">{{ $palm->tr('variety') }} · {{ __('site.palm.palm') }} {{ $palm->number }}</h1>
                    @if ($farm->is_sample)
                        <x-sample-badge />
                    @endif
                </div>
                <p class="mt-4 text-lg text-stone-700">{{ $palm->tr('story') }}</p>

                <dl class="mt-6 grid grid-cols-2 gap-4 text-sm">
                    <div><dt class="text-stone-500">{{ __('site.palm.variety') }}</dt><dd class="font-medium">{{ $palm->tr('variety') }}</dd></div>
                    <div><dt class="text-stone-500">{{ __('site.palm.farm') }}</dt><dd class="font-medium">{{ $farm->tr('name') }}</dd></div>
                    <div><dt class="text-stone-500">{{ __('site.palm.keeper') }}</dt><dd class="font-medium">{{ $palm->keeper_name ?: __('site.palm.keeper_pending') }}</dd></div>
                    @if ($palm->age_years)
                        <div><dt class="text-stone-500">{{ __('site.palm.age') }}</dt><dd class="font-medium">{{ __('site.palm.years', ['count' => $palm->age_years]) }}</dd></div>
                    @endif
                </dl>

                <h2 class="mt-8 font-semibold">{{ __('site.palm.you_get_title') }}</h2>
                <ul class="mt-3 list-disc space-y-1 ps-5 text-stone-700">
                    @foreach (__('site.palm.you_get') as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ul>

                <section id="adopt" class="mt-10 scroll-mt-20 rounded-2xl border border-stone-200 bg-white p-6">
                    <h2 class="text-xl font-semibold">{{ __('site.adopt.title') }}</h2>

                    @error('palm')
                        <p class="mt-3 rounded-lg bg-red-50 px-4 py-3 text-red-800 ring-1 ring-red-200" role="alert">{{ $message }}</p>
                    @enderror

                    @if (! $palm->isAvailable())
                        <p class="mt-3 text-stone-700">{{ __('site.palm.taken') }}</p>
                    @elseif ($plans->isEmpty())
                        <p class="mt-3 text-stone-700">{{ __('site.adopt.no_plans') }}</p>
                    @else
                        <p class="mt-2 text-sm text-stone-600">{{ __('site.adopt.lead') }}</p>
                        <form method="POST" action="{{ route('palms.adopt', $palm) }}" class="mt-5 space-y-5">
                            @csrf
                            <input type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">

                            <fieldset>
                                <legend class="text-sm font-medium text-stone-800">{{ __('site.adopt.plan') }}</legend>
                                <div class="mt-2 space-y-2">
                                    @foreach ($plans as $plan)
                                        <label class="flex cursor-pointer gap-3 rounded-lg border border-stone-300 p-3 has-checked:border-amber-600 has-checked:bg-amber-50">
                                            <input type="radio" name="plan_id" value="{{ $plan->id }}" class="mt-1 accent-amber-700" required
                                                   @checked(old('plan_id', $plans->count() === 1 ? $plan->id : null) == $plan->id)>
                                            <span>
                                                <span class="block font-medium">{{ $plan->tr('name') }} · {{ __('site.adopt.aed', ['amount' => number_format((float) $plan->price_aed)]) }}</span>
                                                <span class="block text-sm text-stone-600">
                                                    {{ $plan->tr('description') }}
                                                    @if ($plan->dates_kg) ({{ __('site.adopt.kg', ['kg' => (float) $plan->dates_kg]) }}) @endif
                                                </span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('plan_id') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                            </fieldset>

                            <x-field name="visitor_name" :label="__('site.adopt.name')" required autocomplete="name" />
                            <div class="grid gap-4 sm:grid-cols-2">
                                <x-field name="visitor_phone" :label="__('site.adopt.phone')" type="tel" autocomplete="tel" />
                                <x-field name="visitor_email" :label="__('site.adopt.email')" type="email" autocomplete="email" />
                            </div>
                            <p class="-mt-3 text-xs text-stone-500">{{ __('site.adopt.contact_hint') }}</p>
                            <x-field name="gift_for" :label="__('site.adopt.gift_for')" />

                            <fieldset>
                                <legend class="text-sm font-medium text-stone-800">{{ __('site.adopt.payment') }}</legend>
                                <div class="mt-2 space-y-2">
                                    @foreach (\App\Enums\PaymentMethod::cases() as $method)
                                        <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-stone-300 p-3 has-checked:border-amber-600 has-checked:bg-amber-50">
                                            <input type="radio" name="payment_method" value="{{ $method->value }}" class="accent-amber-700" required @checked(old('payment_method') === $method->value)>
                                            <span>{{ $method->getLabel() }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('payment_method') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                            </fieldset>

                            <p class="text-xs text-stone-500">{{ __('site.adopt.consent') }}</p>
                            <button class="w-full rounded-lg bg-amber-800 px-5 py-3 font-medium text-white hover:bg-amber-900 sm:w-auto">{{ __('site.adopt.submit') }}</button>
                        </form>
                    @endif
                </section>
            </div>
        </div>

        <section class="mt-14">
            <h2 class="text-2xl font-semibold">{{ __('site.palm.updates_title') }}</h2>
            @if ($updates->isEmpty())
                <p class="mt-3 text-stone-600">{{ __('site.palm.no_updates') }}</p>
            @else
                <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($updates as $update)
                        @include('site._update', ['update' => $update])
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</x-layout>
