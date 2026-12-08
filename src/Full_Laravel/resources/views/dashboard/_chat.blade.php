{{-- $chat: farm, adopter, messages. $with: the other person. $subtitle. --}}
<div @class(['flex flex-col', 'min-h-0 flex-1' => $fill ?? false, 'h-full min-h-[480px]' => ! ($fill ?? false)]) data-chat
     data-url="{{ route('dashboard.chat', [$chat['farm'], $chat['adopter']]) }}"
     data-last-id="{{ $chat['messages']->last()['id'] ?? 0 }}">
    <div class="flex items-center gap-3 border-b border-line px-5 py-4">
        <span class="grid size-10 place-items-center rounded-full bg-[#D8CBB0] text-sm font-bold" aria-hidden="true">{{ $with?->initials() ?? '—' }}</span>
        <div class="min-w-0 flex-1">
            <p class="truncate font-bold">{{ $with?->name ?? $chat['farm']->tr('name') }}</p>
            <p class="truncate text-xs text-muted">{{ $subtitle }}</p>
        </div>
    </div>
    <div class="min-h-0 flex-1 space-y-3 overflow-y-auto px-5 py-4" data-chat-list @unless ($fill ?? false) style="max-height: 460px" @endunless>
        <p data-chat-empty @if ($chat['messages']->isNotEmpty()) hidden @endif class="py-10 text-center text-sm text-muted">{{ __('site.dash.chat.empty') }}</p>
        @foreach ($chat['messages'] as $m)
            @include('dashboard._message', ['m' => $m])
        @endforeach
    </div>
    <form method="POST" action="{{ route('dashboard.chat.send', [$chat['farm'], $chat['adopter']]) }}" data-chat-form class="flex items-end gap-2 border-t border-line p-3">
        @csrf
        <label class="sr-only" for="chat-body">{{ __('site.dash.chat.placeholder') }}</label>
        <textarea id="chat-body" name="body" rows="1" required maxlength="2000" placeholder="{{ __('site.dash.chat.placeholder') }}"
                  class="max-h-32 min-h-11 flex-1 resize-none rounded-3xl border border-line bg-cream px-4 py-2.5 text-sm outline-none focus:border-adopted focus:ring-2 focus:ring-adopted/20"></textarea>
        <button type="submit" class="grid size-11 shrink-0 place-items-center rounded-full bg-adopted text-white hover:bg-[#25653f]" aria-label="{{ __('site.dash.chat.send') }}">
            <svg viewBox="0 0 20 20" class="size-5 rtl:-scale-x-100" fill="currentColor" aria-hidden="true"><path d="M3.4 2.6a1 1 0 0 1 1.1-.1l13 6.6a1 1 0 0 1 0 1.8l-13 6.6A1 1 0 0 1 3 16.4L4.6 10 3 3.6a1 1 0 0 1 .4-1Z"/></svg>
        </button>
    </form>
</div>
