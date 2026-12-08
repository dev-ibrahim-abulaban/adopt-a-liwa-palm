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
        @else
            <form method="POST" action="{{ route('register.owner') }}" class="mt-8 grid max-w-xl gap-5 rounded-3xl border border-line bg-white p-6 sm:p-8">
                @csrf
                <p class="text-sm text-muted">{{ __('site.register.owner_lead') }}</p>
                <x-field name="name" :label="__('site.register.name')" required autocomplete="name" />
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-field name="email" type="email" :label="__('site.auth.email')" required autocomplete="email" />
                    <x-field name="phone" type="tel" :label="__('site.adopt.phone')" required autocomplete="tel" />
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-field name="password" type="password" :label="__('site.auth.password')" required autocomplete="new-password" />
                    <x-field name="password_confirmation" type="password" :label="__('site.register.password_again')" required autocomplete="new-password" />
                </div>
                <ol class="grid gap-1.5 rounded-2xl bg-cream px-4 py-3 text-sm text-muted ring-1 ring-line">
                    @foreach (__('site.register.owner_steps') as $i => $step)
                        <li><span class="font-semibold text-ink">{{ $i + 1 }}.</span> {{ $step }}</li>
                    @endforeach
                </ol>
                <div>
                    <button type="submit" class="rounded-full bg-ink px-6 py-3 font-semibold text-white hover:bg-black">{{ __('site.register.owner_submit') }}</button>
                </div>
                <p class="text-sm text-muted">{{ __('site.register.have_account') }} <a href="{{ route('login') }}" class="font-semibold text-adopted hover:underline">{{ __('site.auth.submit') }}</a></p>
            </form>
        @endif
    </div>
</x-layout>
