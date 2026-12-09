{{-- A filter select inside <x-dash.search>; changes submit the form. --}}
@props(['name', 'label', 'options' => []])
<div>
    <label for="filter-{{ $name }}" class="sr-only">{{ $label }}</label>
    <select id="filter-{{ $name }}" name="{{ $name }}" data-autosubmit class="rounded-full border border-line bg-white px-3 py-2 text-sm">
        <option value="">{{ $label }}: {{ __('site.manage.all') }}</option>
        @foreach ($options as $key => $text)
            <option value="{{ $key }}" @selected((string) request($name) === (string) $key)>{{ $text }}</option>
        @endforeach
    </select>
</div>
