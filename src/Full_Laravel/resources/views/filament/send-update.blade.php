@php use App\Support\WhatsApp; @endphp
@if ($adoptions->isEmpty())
    <p class="text-sm text-gray-600 dark:text-gray-300">No paid adopters with a phone number for this palm yet.</p>
@else
    <ul class="divide-y divide-gray-200 dark:divide-white/10">
        @foreach ($adoptions as $adoption)
            @php
                $url = route('palms.show', ['locale' => $adoption->locale, 'palm' => $adoption->palm]);
                $note = $adoption->locale === 'ar' ? ($update->text_ar ?: $update->text_en) : ($update->text_en ?: $update->text_ar);
                $text = $adoption->locale === 'ar'
                    ? "مرحبًا {$adoption->displayName()}، تحديث جديد عن نخلتك: {$note}\n{$url}"
                    : "Hello {$adoption->displayName()}, a new update on your palm: {$note}\n{$url}";
            @endphp
            <li class="flex items-center justify-between gap-4 py-2">
                <span class="text-sm">{{ $adoption->visitor_name }} · #{{ $adoption->palm->number }} {{ $adoption->palm->variety_en }}</span>
                <a href="{{ WhatsApp::link($adoption->visitor_phone, $text) }}" target="_blank" rel="noopener"
                   class="text-sm font-medium text-primary-600 hover:underline">Open WhatsApp</a>
            </li>
        @endforeach
    </ul>
@endif
