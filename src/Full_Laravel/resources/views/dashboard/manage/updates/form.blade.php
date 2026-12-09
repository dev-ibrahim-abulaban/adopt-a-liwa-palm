@php $title = $update->exists ? __('site.manage.updates.edit') : __('site.manage.updates.new'); @endphp
<x-dash.shell :user="$user" :title="$title">
    <x-dash.heading :title="$title" :back="route('dashboard.updates.index')" />

    <x-dash.form :action="$update->exists ? route('dashboard.updates.update', $update) : route('dashboard.updates.store')" :method="$update->exists ? 'PUT' : 'POST'" files
                 :submit="$update->exists ? __('site.manage.save') : __('site.manage.updates.new')">
        <x-dash.photo :label="__('site.manage.photo')" :current="$update->photoUrl()" :hint="__('site.manage.updates.photo_hint')" capture />
        <div class="grid gap-5 sm:grid-cols-2">
            @if ($farms->count() > 1)
                <x-dash.select name="farm_id" :label="__('site.manage.farm')" :options="$farms->mapWithKeys(fn ($f) => [$f->id => $f->tr('name')])->all()" :value="$update->farm_id" />
            @else
                <input type="hidden" name="farm_id" value="{{ $update->farm_id }}">
            @endif
            <x-field name="palm_number" type="number" min="1" inputmode="numeric" :label="__('site.manage.updates.palm_number')" :value="$update->palm?->number" :hint="__('site.manage.updates.palm_hint')" />
        </div>
        <x-dash.textarea name="text_ar" :label="__('site.manage.updates.note_ar')" :value="$update->text_ar" dir="rtl" />
        <x-dash.textarea name="text_en" :label="__('site.manage.updates.note_en')" :value="$update->text_en" :hint="__('site.manage.updates.note_hint')" />
    </x-dash.form>
</x-dash.shell>
