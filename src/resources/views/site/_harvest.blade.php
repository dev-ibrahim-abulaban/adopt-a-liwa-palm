{{-- July harvest sign-up. Pass $adoption to link the sign-up to an adoption. --}}
<section id="harvest" class="scroll-mt-20 rounded-2xl border border-amber-200 bg-amber-50 p-6">
    <h2 class="text-xl font-semibold text-stone-900">{{ __('site.harvest.title') }}</h2>
    <p class="mt-2 text-stone-700">{{ __('site.harvest.lead') }}</p>

    @if (session('harvest_ok'))
        <p class="mt-4 rounded-lg bg-white px-4 py-3 text-green-800 ring-1 ring-green-200" role="status">{{ __('site.harvest.thanks') }}</p>
    @else
        <form method="POST" action="{{ route('harvest.store') }}" class="mt-4 grid gap-4 sm:grid-cols-2">
            @csrf
            @isset($adoption)
                <input type="hidden" name="adoption" value="{{ $adoption->public_token }}">
            @endisset
            <input type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
            <x-field name="name" :label="__('site.harvest.name')" required autocomplete="name" />
            <x-field name="guests" :label="__('site.harvest.guests')" type="number" min="1" max="20" required value="1" />
            <x-field name="email" :label="__('site.adopt.email')" type="email" autocomplete="email" />
            <x-field name="phone" :label="__('site.adopt.phone')" type="tel" autocomplete="tel" />
            <div class="sm:col-span-2">
                <button class="rounded-lg bg-amber-800 px-5 py-2.5 font-medium text-white hover:bg-amber-900">{{ __('site.harvest.submit') }}</button>
            </div>
        </form>
    @endif
</section>
