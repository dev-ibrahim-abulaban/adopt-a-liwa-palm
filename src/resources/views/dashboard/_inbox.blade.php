{{-- $inbox from Conversation::inbox(), $open the conversation shown, if any. --}}
<ul class="divide-y divide-line">
    @forelse ($inbox as $c)
        @php($active = $open && $open['farm']->is($c['farm']) && $open['adopter']->is($c['adopter']))
        <li>
            <a href="{{ route('dashboard.messages', ['farm' => $c['farm']->id, 'adopter' => $c['adopter']->id]) }}"
               @class(['flex items-center gap-3 px-4 py-3 hover:bg-cream', 'bg-cream' => $active]) @if ($active) aria-current="true" @endif>
                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-[#D8CBB0] text-sm font-bold" aria-hidden="true">{{ $c['with']?->initials() ?? '—' }}</span>
                <span class="min-w-0 flex-1">
                    <span class="flex items-center justify-between gap-2">
                        <span class="truncate font-semibold">{{ $c['with']?->name ?? $c['farm']->tr('name') }}</span>
                        @if ($c['last'])
                            <time class="shrink-0 text-xs text-muted">{{ $c['last']->created_at->isToday() ? $c['last']->created_at->format('H:i') : $c['last']->created_at->translatedFormat('j M') }}</time>
                        @endif
                    </span>
                    <span class="block truncate text-xs text-muted">{{ $c['farm']->tr('name') }} · {{ trans_choice('site.dash.chat.palms', $c['palms']) }}</span>
                    <span class="mt-0.5 flex items-center justify-between gap-2">
                        <span @class(['truncate text-sm', 'font-semibold text-ink' => $c['unread'], 'text-muted' => ! $c['unread']])>
                            {{ $c['last'] ? \Illuminate\Support\Str::limit($c['last']->kind === 'status' ? $c['last']->statusText() : $c['last']->body, 60) : __('site.dash.chat.empty') }}
                        </span>
                        @if ($c['unread'])
                            <span class="shrink-0 rounded-full bg-harvest px-2 py-0.5 text-[11px] font-bold text-white">{{ $c['unread'] }}</span>
                        @endif
                    </span>
                </span>
            </a>
        </li>
    @empty
        <li class="px-5 py-8 text-center text-sm text-muted">{{ __('site.dash.chat.no_conversations') }}</li>
    @endforelse
</ul>
