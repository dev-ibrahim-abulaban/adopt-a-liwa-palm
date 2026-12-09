@php $title = $plan->exists ? __('site.manage.plans.edit') : __('site.manage.plans.new'); @endphp
<x-dash.shell :user="$user" :title="$title">
    <x-dash.heading :title="$plan->exists ? $plan->tr('name') : $title" :lead="$plan->exists ? $title : null" :back="route('dashboard.plans.index')" />

    <x-dash.form :action="$plan->exists ? route('dashboard.plans.update', $plan) : route('dashboard.plans.store')" :method="$plan->exists ? 'PUT' : 'POST'">
        <div class="grid gap-5 sm:grid-cols-2">
            @if ($farms->count() > 1)
                <x-dash.select name="farm_id" :label="__('site.manage.farm')" :options="$farms->mapWithKeys(fn ($f) => [$f->id => $f->tr('name')])->all()" :value="$plan->farm_id" />
            @else
                <input type="hidden" name="farm_id" value="{{ $plan->farm_id }}">
            @endif
            <x-field name="name_en" :label="__('site.manage.name_en')" :value="$plan->name_en" required maxlength="255" />
            <x-field name="name_ar" :label="__('site.manage.name_ar')" :value="$plan->name_ar" required maxlength="255" dir="rtl" />
            <x-dash.textarea name="description_en" :label="__('site.manage.plans.desc_en')" :value="$plan->description_en" rows="2" />
            <x-dash.textarea name="description_ar" :label="__('site.manage.plans.desc_ar')" :value="$plan->description_ar" rows="2" dir="rtl" />
            <x-field name="price_aed" type="number" min="1" step="0.01" :label="__('site.manage.plans.price')" :value="$plan->price_aed" required />
            <x-field name="dates_kg" type="number" min="0.1" step="0.1" :label="__('site.manage.plans.dates_kg')" :value="$plan->dates_kg" :hint="__('site.manage.plans.dates_hint')" required />
        </div>
        <x-dash.check name="active" :label="__('site.manage.plans.active')" :hint="__('site.manage.plans.active_hint')" :checked="$plan->active" />
    </x-dash.form>
</x-dash.shell>
