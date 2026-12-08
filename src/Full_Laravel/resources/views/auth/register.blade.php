<x-layout :title="__('site.register.title')" :footer="false">
    <div class="mx-auto max-w-5xl px-4 py-10">
        <h1 class="text-3xl font-bold">{{ __('site.register.title') }}</h1>
        <p class="mt-2 text-muted">{{ __('site.register.lead') }}</p>

        <div class="mt-6 inline-flex rounded-full border border-line bg-white p-1" role="tablist">
            @foreach (['adopter', 'owner'] as $tab)
                <a href="{{ route('register', array_filter(['as' => $tab, 'next' => $next])) }}" role="tab" aria-selected="{{ $as === $tab ? 'true' : 'false' }}"
                   class="rounded-full px-5 py-2 text-sm font-semibold text-muted aria-selected:bg-ink aria-selected:text-white">{{ __('site.register.as_'.$tab) }}</a>
            @endforeach
        </div>

        @if ($as === 'adopter')
            <form method="POST" action="{{ route('register.adopter') }}" class="mt-8 grid max-w-xl gap-5 rounded-3xl border border-line bg-white p-6 sm:p-8">
                @csrf
                <input type="hidden" name="next" value="{{ $next }}">
                <p class="text-sm text-muted">{{ __('site.register.adopter_lead') }}</p>
                <x-field name="name" :label="__('site.register.name')" required autocomplete="name" />
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-field name="email" type="email" :label="__('site.auth.email')" required autocomplete="email" />
                    <x-field name="phone" type="tel" :label="__('site.adopt.phone')" autocomplete="tel" />
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-field name="password" type="password" :label="__('site.auth.password')" required autocomplete="new-password" />
                    <x-field name="password_confirmation" type="password" :label="__('site.register.password_again')" required autocomplete="new-password" />
                </div>
                <button type="submit" class="rounded-full bg-ink px-5 py-3 font-semibold text-white hover:bg-black">{{ __('site.register.create') }}</button>
                <p class="text-sm text-muted">{{ __('site.register.have_account') }} <a href="{{ route('login', array_filter(['next' => $next])) }}" class="font-semibold text-adopted hover:underline">{{ __('site.auth.submit') }}</a></p>
            </form>
        @elseif (session('owner_sent'))
            <div class="mt-8 max-w-xl rounded-3xl border border-adopted/30 bg-adopted-soft p-8" role="status">
                <h2 class="text-xl font-bold text-adopted">{{ __('site.register.sent_title') }}</h2>
                <p class="mt-2">{{ __('site.register.sent_body') }}</p>
                <a href="{{ route('home') }}" class="mt-5 inline-block rounded-full bg-ink px-5 py-2.5 text-sm font-semibold text-white">{{ __('site.dash.back_to_map') }}</a>
            </div>
        @else
            <form method="POST" action="{{ route('register.owner') }}" class="mt-8 grid gap-6 rounded-3xl border border-line bg-white p-6 sm:p-8 lg:grid-cols-[1fr_1.2fr]">
                @csrf
                <div class="grid content-start gap-5">
                    <p class="text-sm text-muted">{{ __('site.register.owner_lead') }}</p>
                    <x-field name="name" :label="__('site.register.name')" required autocomplete="name" />
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-field name="email" type="email" :label="__('site.auth.email')" required autocomplete="email" />
                        <x-field name="phone" type="tel" :label="__('site.adopt.phone')" required autocomplete="tel" />
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-field name="farm_name" :label="__('site.register.farm_name')" required />
                        <x-field name="area" :label="__('site.register.area')" />
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-field name="password" type="password" :label="__('site.auth.password')" required autocomplete="new-password" />
                        <x-field name="password_confirmation" type="password" :label="__('site.register.password_again')" required autocomplete="new-password" />
                    </div>
                    <div>
                        <label for="note" class="block text-sm font-medium">{{ __('site.register.note') }}</label>
                        <textarea id="note" name="note" rows="3" maxlength="1000" class="mt-1 block w-full rounded-lg border border-stone-300 px-3 py-2">{{ old('note') }}</textarea>
                    </div>
                </div>

                <div>
                    @if ($plots->isNotEmpty())
                        <p class="text-sm font-semibold">{{ __('site.plots.pick_title') }}</p>
                        <p class="mt-1 text-sm text-muted">{{ __('site.plots.pick_hint') }}</p>
                        <div class="mt-3 flex flex-wrap items-end gap-3">
                            <div class="w-40">
                                <x-field name="plot_number" type="number" min="1" inputmode="numeric" :label="__('site.plots.number')" :value="$plot" data-plot-input />
                            </div>
                            <p class="pb-2 text-sm font-semibold text-adopted" data-plot-status data-template="{{ __('site.plots.picked') }}" aria-live="polite"></p>
                        </div>
                        <p class="mt-5 text-sm font-semibold">{{ __('site.register.draw_title') }}</p>
                    @else
                        <p class="text-sm font-semibold">{{ __('site.register.draw_title') }}</p>
                    @endif
                    <p class="mt-1 text-sm text-muted">{{ __('site.register.draw_help') }}</p>
                    <div class="relative mt-3">
                        <div class="h-[420px] overflow-hidden rounded-2xl ring-1 ring-line" data-draw data-draw-input="#boundary" data-plot-input-for="#plot_number"
                             data-imagery='@json($imagery)' data-plots='@json($plots)'></div>
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <button type="button" data-draw-undo class="rounded-full border border-line px-3 py-1.5 text-xs font-semibold hover:bg-cream">{{ __('site.register.undo') }}</button>
                            <button type="button" data-draw-clear class="rounded-full border border-line px-3 py-1.5 text-xs font-semibold hover:bg-cream">{{ __('site.register.clear') }}</button>
                            <span class="text-xs text-muted" data-draw-status data-template="{{ __('site.register.corners') }}"></span>
                        </div>
                    </div>
                    <input type="hidden" id="boundary" name="boundary" value="{{ old('boundary') ? json_encode(old('boundary')) : '' }}">
                    @error('boundary') <p class="mt-2 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
                    @if ($errors->first('boundary.*')) <p class="mt-2 text-sm text-red-700" role="alert">{{ $errors->first('boundary.*') }}</p> @endif
                    <p class="mt-3 text-xs text-muted">{{ __('site.register.scan_note') }}</p>
                </div>

                <div class="lg:col-span-2">
                    <button type="submit" class="rounded-full bg-ink px-6 py-3 font-semibold text-white hover:bg-black">{{ __('site.register.send') }}</button>
                </div>
            </form>
        @endif
    </div>
</x-layout>
