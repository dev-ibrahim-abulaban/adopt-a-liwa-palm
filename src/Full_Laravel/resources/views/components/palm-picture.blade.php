@props(['palm'])
@if ($palm->photo_path)
    <img src="{{ Storage::disk('public')->url($palm->photo_path) }}" alt="{{ $palm->label() }}" {{ $attributes->merge(['class' => 'object-cover']) }}>
@else
    {{-- Placeholder until the real photo of each palm is uploaded. --}}
    <div {{ $attributes->merge(['class' => 'flex items-center justify-center bg-gradient-to-b from-sky-100 to-amber-100 text-amber-800']) }}>
        <x-palm-icon class="h-1/2 w-1/2" />
    </div>
@endif
