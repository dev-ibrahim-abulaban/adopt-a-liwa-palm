@if ($m['kind'] === 'status')
    <div class="flex items-center gap-2 rounded-xl bg-harvest-soft px-4 py-2.5 text-sm font-semibold text-harvest">
        <span class="size-2 shrink-0 rounded-full bg-harvest"></span>
        <span class="flex-1">{{ $m['body'] }}</span>
        <time class="text-xs font-medium opacity-70">{{ $m['time'] }}</time>
    </div>
@else
    <div @class(['flex', 'justify-end' => $m['mine']])>
        <div @class([
            'max-w-[80%] rounded-2xl px-4 py-2.5 text-sm',
            'rounded-ee-md bg-adopted text-white' => $m['mine'],
            'rounded-es-md bg-cream text-ink ring-1 ring-line' => ! $m['mine'],
        ])>
            <p dir="auto" class="whitespace-pre-line break-words">{{ $m['body'] }}</p>
            <time @class(['mt-1 block text-end text-[11px]', 'text-white/70' => $m['mine'], 'text-muted' => ! $m['mine']])>{{ $m['day'] }} · {{ $m['time'] }}</time>
        </div>
    </div>
@endif
