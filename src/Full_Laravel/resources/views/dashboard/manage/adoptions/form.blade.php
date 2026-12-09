<x-dash.shell :user="$user" :title="__('site.manage.adoptions.edit_contact')">
    <x-dash.heading :title="__('site.manage.adoptions.edit_contact')" :lead="$adoption->palm->label().' · '.$adoption->palm->farm->tr('name')" :back="route('dashboard.adoptions.index')" />

    <x-dash.form :action="route('dashboard.adoptions.update', $adoption)" method="PUT">
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field name="visitor_name" :label="__('site.manage.adoptions.name')" :value="$adoption->visitor_name" required maxlength="120" />
            <x-field name="gift_for" :label="__('site.manage.adoptions.gift_for')" :value="$adoption->gift_for" maxlength="120" />
            <x-field name="visitor_phone" type="tel" :label="__('site.manage.adoptions.phone')" :value="$adoption->visitor_phone" maxlength="40" />
            <x-field name="visitor_email" type="email" :label="__('site.manage.adoptions.email')" :value="$adoption->visitor_email" maxlength="200" />
        </div>
    </x-dash.form>
</x-dash.shell>
