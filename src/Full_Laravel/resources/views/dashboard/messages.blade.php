@php
    $unread = $inbox->sum('unread');
    $nav = $user->role === \App\Enums\UserRole::Adopter
        ? [['overview', __('site.dash.nav.palms'), null], [route('dashboard.messages'), __('site.dash.nav.messages'), $unread ?: null]]
        : [['overview', __('site.dash.nav.overview'), null], ['palms', __('site.dash.nav.palms'), null], ['requests', __('site.dash.nav.requests'), null], [route('dashboard.messages'), __('site.dash.nav.messages'), $unread ?: null]];
@endphp
<x-dash.shell :user="$user" :title="__('site.dash.chat.title')" :nav="$nav">
    <h1 class="text-2xl font-bold sm:text-3xl">{{ __('site.dash.chat.title') }}</h1>
    <p class="mt-1 text-muted">{{ __('site.dash.chat.lead') }}</p>

    <div class="mt-6 grid overflow-hidden rounded-2xl border border-line bg-white lg:h-[calc(100vh-14rem)] lg:min-h-[560px] lg:grid-cols-[340px_1fr]">
        <aside @class(['overflow-y-auto border-line lg:border-e', 'hidden lg:block' => $open && request()->has('farm')])>
            <p class="border-b border-line px-4 py-3 text-sm font-bold">{{ __('site.dash.chat.conversations') }} · {{ $inbox->count() }}</p>
            @include('dashboard._inbox', ['inbox' => $inbox, 'open' => $open])
        </aside>
        <section class="flex min-h-[560px] flex-col border-t border-line lg:min-h-0 lg:border-t-0">
            @if ($chat)
                <a href="{{ route('dashboard.messages') }}" class="border-b border-line px-4 py-2 text-sm font-semibold text-adopted lg:hidden">{{ app()->getLocale() === 'ar' ? '→' : '←' }} {{ __('site.dash.chat.conversations') }}</a>
                @include('dashboard._chat', [
                    'chat' => $chat,
                    'with' => $open['with'],
                    'subtitle' => $user->id === $open['adopter']->id
                        ? __('site.dash.chat.owner_of', ['farm' => $open['farm']->tr('name')])
                        : $open['farm']->tr('name').' · '.trans_choice('site.dash.chat.palms', $open['palms']),
                    'fill' => true,
                ])
            @else
                <div class="grid flex-1 place-items-center p-10 text-center text-muted">
                    <div>
                        <x-palm-icon class="mx-auto size-12 text-adopted" />
                        <p class="mt-3">{{ __('site.dash.chat.no_conversations') }}</p>
                    </div>
                </div>
            @endif
        </section>
    </div>
</x-dash.shell>
