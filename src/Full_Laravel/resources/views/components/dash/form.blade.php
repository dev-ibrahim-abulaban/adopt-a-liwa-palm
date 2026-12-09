{{-- A white card holding a create / edit form, with Save at the bottom. --}}
@props(['action', 'method' => 'POST', 'files' => false, 'submit' => null])
<form method="POST" action="{{ $action }}" @if ($files) enctype="multipart/form-data" @endif
      {{ $attributes->merge(['class' => 'mt-6 grid max-w-3xl gap-5 rounded-2xl border border-line bg-white p-5 sm:p-6']) }}>
    @csrf
    @if (strtoupper($method) !== 'POST') @method($method) @endif
    {{ $slot }}
    <div class="flex flex-wrap items-center gap-3 border-t border-line pt-4">
        <button type="submit" class="rounded-full bg-ink px-6 py-2.5 font-semibold text-white hover:bg-black">{{ $submit ?? __('site.manage.save') }}</button>
        {{ $after ?? '' }}
    </div>
</form>
