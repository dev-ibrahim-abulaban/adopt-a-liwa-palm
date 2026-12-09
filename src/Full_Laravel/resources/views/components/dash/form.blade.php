{{-- A white card holding a create / edit form. On wide screens the fields scroll inside the card and Save stays in view. --}}
@props(['action', 'method' => 'POST', 'files' => false, 'submit' => null])
<form method="POST" action="{{ $action }}" @if ($files) enctype="multipart/form-data" @endif
      {{ $attributes->merge(['class' => 'mt-6 flex max-w-3xl flex-col rounded-2xl border border-line bg-white lg:min-h-0 lg:flex-1']) }}>
    @csrf
    @if (strtoupper($method) !== 'POST') @method($method) @endif
    <div class="grid content-start gap-5 p-5 sm:p-6 lg:min-h-0 lg:flex-1 lg:overflow-y-auto">
        {{ $slot }}
    </div>
    <div class="flex shrink-0 flex-wrap items-center gap-3 border-t border-line px-5 py-4 sm:px-6">
        <button type="submit" class="rounded-full bg-ink px-6 py-2.5 font-semibold text-white hover:bg-black">{{ $submit ?? __('site.manage.save') }}</button>
        {{ $after ?? '' }}
    </div>
</form>
