{{-- Adoptions table for the super admin: $adoptions --}}
@php use App\Enums\PalmStatus; @endphp
<div class="overflow-x-auto lg:min-h-0 lg:flex-1 lg:overflow-y-auto">
    <table class="w-full min-w-[520px] text-sm">
        <thead class="sticky top-0 z-10 bg-cream text-xs text-muted">
            <tr>
                <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.dash.admin.adopter') }}</th>
                <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.dash.admin.palm') }}</th>
                <th class="px-5 py-2.5 text-start font-semibold">{{ __('site.dash.admin.payment') }}</th>
                <th class="px-5 py-2.5 text-end font-semibold">{{ __('site.dash.admin.when') }}</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-line">
            @foreach ($adoptions as $adoption)
                <tr>
                    <td class="whitespace-nowrap px-5 py-3 font-semibold">{{ $adoption->adopter?->name ?? $adoption->visitor_name }}</td>
                    <td class="px-5 py-3">
                        <span class="block">{{ $adoption->palm->label() }}</span>
                        <span class="text-xs text-muted">{{ $adoption->palm->farm->tr('name') }}</span>
                    </td>
                    <td class="px-5 py-3">
                        <x-status-badge :status="$adoption->payment_status === \App\Enums\PaymentStatus::Confirmed ? PalmStatus::Adopted : PalmStatus::Reserved"
                                        :label="$adoption->payment_status->getLabel()" />
                    </td>
                    <td class="whitespace-nowrap px-5 py-3 text-end text-muted">{{ $adoption->created_at->diffForHumans(short: true) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
