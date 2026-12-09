<x-layout :title="__('site.auth.submit')" :footer="false">
    <div class="grid min-h-[calc(100svh-4rem)] lg:grid-cols-2">
        <div class="relative hidden overflow-hidden bg-gradient-to-br from-sand via-dune to-[#d9c092] lg:block">
            <div class="absolute inset-0 opacity-30" style="background-image: radial-gradient(circle at 20% 30%, #fff 0 2px, transparent 3px), radial-gradient(circle at 70% 60%, #fff 0 2px, transparent 3px); background-size: 60px 60px, 90px 90px;"></div>
            <div class="relative flex h-full flex-col justify-end p-12">
                <x-palm-icon class="size-24 text-adopted" />
                <p class="mt-6 max-w-md text-3xl font-bold leading-snug">{{ __('site.home.lead') }}</p>
            </div>
        </div>

        <div class="flex items-center justify-center px-4 py-12" data-login>
            <div class="w-full max-w-md">
                <h1 class="text-3xl font-bold">{{ __('site.auth.title') }}</h1>
                <p class="mt-2 text-muted">{{ __('site.auth.lead') }}</p>

                <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
                    @csrf
                    <input type="hidden" name="next" value="{{ request('next') }}">
                    <x-field name="email" type="email" :label="__('site.auth.email')" required autocomplete="email" autofocus />
                    <x-field name="password" type="password" :label="__('site.auth.password')" required autocomplete="current-password" />
                    <label class="flex items-center gap-2 text-sm text-muted">
                        <input type="checkbox" name="remember" value="1" class="size-4 rounded accent-adopted"> {{ __('site.auth.remember') }}
                    </label>
                    <button type="submit" class="w-full rounded-full bg-ink px-4 py-3 font-semibold text-white hover:bg-black focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-adopted">{{ __('site.auth.submit') }}</button>
                </form>

                <div class="mt-6 grid gap-2 sm:grid-cols-2">
                    <a href="{{ route('register', array_filter(['next' => request('next')])) }}" class="rounded-xl bg-white px-4 py-3 text-sm ring-1 ring-line hover:ring-adopted">
                        <span class="block font-semibold">{{ __('site.register.as_adopter') }}</span>
                        <span class="block text-muted">{{ __('site.auth.adopter_hint') }}</span>
                    </a>
                    <a href="{{ route('register', ['as' => 'owner']) }}" class="rounded-xl bg-white px-4 py-3 text-sm ring-1 ring-line hover:ring-adopted">
                        <span class="block font-semibold">{{ __('site.register.as_owner') }}</span>
                        <span class="block text-muted">{{ __('site.auth.owner_hint') }}</span>
                    </a>
                </div>

                @if (app()->environment('local'))
                    <section class="mt-8 rounded-2xl border border-dashed border-line p-4">
                        <h2 class="text-sm font-bold">{{ __('site.auth.demo_title') }}</h2>
                        <p class="mt-1 text-xs text-muted">{{ __('site.auth.demo_hint') }}</p>
                        <div class="mt-3 grid gap-2 sm:grid-cols-2">
                            @foreach (['admin' => 'team', 'owner' => 'family', 'keeper' => 'keeper', 'adopter' => 'adopter'] as $account => $role)
                                <button type="button" data-demo-email="{{ $account }}@example.test" data-demo-password="{{ \Database\Seeders\DemoSeeder::PASSWORD }}"
                                        class="rounded-xl border border-line bg-white px-3 py-2 text-start text-sm hover:border-adopted">
                                    <span class="block font-semibold">{{ __('site.roles.'.$role) }}</span>
                                    <span class="block truncate text-xs text-muted" dir="ltr">{{ $account }}@example.test</span>
                                </button>
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>
        </div>
    </div>
</x-layout>
