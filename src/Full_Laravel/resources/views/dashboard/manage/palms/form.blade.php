@php $title = $palm->exists ? __('site.manage.palms.edit') : __('site.manage.palms.new'); @endphp
<x-dash.shell :user="$user" :title="$title">
    <x-dash.heading :title="$palm->exists ? $palm->label() : $title" :lead="$palm->exists ? $palm->farm->tr('name') : null" :back="route('dashboard.palms.index', ['farm' => $palm->farm_id])">
        @if ($palm->exists)
            <a href="{{ route('palms.show', $palm) }}" target="_blank" class="rounded-full border border-line bg-white px-4 py-2 text-sm font-semibold hover:bg-cream">{{ __('site.manage.palms.page') }}</a>
        @endif
    </x-dash.heading>

    <x-dash.form :action="$palm->exists ? route('dashboard.palms.update', $palm) : route('dashboard.palms.store')" :method="$palm->exists ? 'PUT' : 'POST'" files>
        <div class="grid gap-5 sm:grid-cols-2">
            @if ($farms->count() > 1)
                <x-dash.select name="farm_id" :label="__('site.manage.farm')" :options="$farms->mapWithKeys(fn ($f) => [$f->id => $f->tr('name')])->all()" :value="$palm->farm_id" />
            @else
                <input type="hidden" name="farm_id" value="{{ $palm->farm_id }}">
            @endif
            <x-field name="number" type="number" min="1" :label="__('site.manage.palms.number')" :value="$palm->number" required />
            <x-field name="variety_en" :label="__('site.manage.palms.variety_en')" :value="$palm->variety_en" required maxlength="255" />
            <x-field name="variety_ar" :label="__('site.manage.palms.variety_ar')" :value="$palm->variety_ar" required maxlength="255" dir="rtl" />
            <x-dash.textarea name="story_en" :label="__('site.manage.story_en')" :value="$palm->story_en" />
            <x-dash.textarea name="story_ar" :label="__('site.manage.story_ar')" :value="$palm->story_ar" dir="rtl" />
            <x-field name="age_years" type="number" min="0" :label="__('site.manage.palms.age')" :value="$palm->age_years" />
            <x-field name="keeper_name" :label="__('site.manage.palms.keeper')" :value="$palm->keeper_name" maxlength="255" />
            <x-field name="slug" :label="__('site.manage.palms.slug')" :value="$palm->slug" :hint="__('site.manage.palms.slug_hint')" maxlength="255" dir="ltr" />
            @if ($palm->exists)
                <div>
                    <p class="text-sm font-medium text-stone-800">{{ __('site.manage.palms.status') }}</p>
                    <div class="mt-2"><x-status-badge :status="$palm->status" /></div>
                </div>
            @endif
        </div>
        <x-dash.photo :label="__('site.manage.photo')" :current="$palm->photoUrl()" :hint="__('site.manage.photo_hint')" removable />
    </x-dash.form>
</x-dash.shell>
