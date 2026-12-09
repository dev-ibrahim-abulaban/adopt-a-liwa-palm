@php use App\Support\WhatsApp; @endphp
<x-dash.shell :user="$user" :title="__('site.manage.updates.send')">
    <x-dash.heading :title="__('site.manage.updates.send')" :lead="__('site.manage.updates.send_lead')" :back="route('dashboard.updates.index')" />

    <section class="mt-6 flex max-w-3xl flex-col rounded-2xl border border-line bg-white lg:min-h-0 lg:flex-1">
        <p class="shrink-0 px-5 pt-5 text-sm"><span class="font-semibold">{{ $update->palm ? $update->palm->label() : __('site.manage.updates.whole_farm') }}:</span> {{ $update->tr('text') }}</p>
        <ul class="mt-3 divide-y divide-line border-t border-line lg:min-h-0 lg:flex-1 lg:overflow-y-auto">
            @forelse ($adoptions as $adoption)
                @php
                    $url = route('palms.show', ['locale' => $adoption->locale ?: 'ar', 'palm' => $adoption->palm]);
                    $note = $adoption->locale === 'en' ? ($update->text_en ?: $update->text_ar) : ($update->text_ar ?: $update->text_en);
                    $text = __($adoption->locale === 'en' ? 'site.manage.updates.message_en' : 'site.manage.updates.message_ar', ['name' => $adoption->displayName(), 'note' => $note])."\n".$url;
                @endphp
                <li class="flex items-center justify-between gap-4 px-5 py-3">
                    <span class="text-sm">{{ $adoption->visitor_name }} · {{ $adoption->palm->label() }}</span>
                    <a href="{{ WhatsApp::link($adoption->visitor_phone, $text) }}" target="_blank" rel="noopener" class="rounded-full bg-adopted px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#25653f]">{{ __('site.manage.updates.open_whatsapp') }}</a>
                </li>
            @empty
                <li class="px-5 py-6 text-sm text-muted">{{ __('site.manage.updates.send_none') }}</li>
            @endforelse
        </ul>
    </section>
</x-dash.shell>
