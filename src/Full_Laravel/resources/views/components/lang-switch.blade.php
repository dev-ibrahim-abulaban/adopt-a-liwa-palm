@php($other = \App\Support\LocaleUrl::other())
<a href="{{ \App\Support\LocaleUrl::switchTo($other) }}" hreflang="{{ $other }}" lang="{{ $other }}"
   {{ $attributes->merge(['class' => 'whitespace-nowrap rounded-full border border-line bg-white px-3 py-1.5 text-sm font-medium text-ink transition hover:bg-cream']) }}>{{ __('site.nav.switch_to') }}</a>
