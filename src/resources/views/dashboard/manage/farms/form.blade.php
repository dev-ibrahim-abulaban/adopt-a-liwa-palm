@php $title = $farm->exists ? __('site.manage.farms.edit') : __('site.manage.farms.new'); @endphp
<x-dash.shell :user="$user" :title="$title">
    <x-dash.heading :title="$farm->exists ? $farm->tr('name') : $title" :lead="$farm->exists ? $title : null" :back="route('dashboard.farms.index')" />

    <x-dash.form :action="$farm->exists ? route('dashboard.farms.update', $farm) : route('dashboard.farms.store')" :method="$farm->exists ? 'PUT' : 'POST'">
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field name="name_en" :label="__('site.manage.name_en')" :value="$farm->name_en" required maxlength="255" />
            <x-field name="name_ar" :label="__('site.manage.name_ar')" :value="$farm->name_ar" required maxlength="255" dir="rtl" />
            <x-dash.textarea name="story_en" :label="__('site.manage.story_en')" :value="$farm->story_en" rows="4" />
            <x-dash.textarea name="story_ar" :label="__('site.manage.story_ar')" :value="$farm->story_ar" rows="4" dir="rtl" />
            <x-field name="location" :label="__('site.manage.farms.location')" :value="$farm->location" maxlength="255" />
            <x-field name="slug" :label="__('site.manage.farms.slug')" :value="$farm->slug" :hint="__('site.manage.farms.slug_hint')" maxlength="255" dir="ltr" />
        </div>
        <x-field name="payment_link" type="url" :label="__('site.manage.farms.payment_link')" :value="$farm->payment_link" :hint="__('site.manage.farms.payment_link_hint')" maxlength="255" dir="ltr" />
        @if ($user->isTeam())
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field name="lat" type="number" step="any" :label="__('site.manage.farms.lat')" :value="$farm->lat" dir="ltr" />
                <x-field name="lng" type="number" step="any" :label="__('site.manage.farms.lng')" :value="$farm->lng" dir="ltr" />
            </div>
            <x-dash.check name="is_sample" :label="__('site.manage.farms.is_sample')" :hint="__('site.manage.farms.is_sample_hint')" :checked="$farm->is_sample" />
        @endif
    </x-dash.form>
</x-dash.shell>
