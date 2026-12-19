@php
    use App\Enums\UserRole;
    $roles = collect([UserRole::Keeper, UserRole::Family, UserRole::Team])->mapWithKeys(fn ($r) => [$r->value => $r->getLabel()])->all();
@endphp
<x-dash.shell :user="$user" :title="__('site.manage.people.new')">
    <x-dash.heading :title="__('site.manage.people.new')" :back="route('dashboard.people.index')" />

    <x-dash.form :action="route('dashboard.people.store')" :submit="__('site.manage.create')">
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field name="name" :label="__('site.manage.adoptions.name')" required maxlength="120" />
            <x-dash.select name="role" :label="__('site.manage.people.role')" :options="$roles" :value="UserRole::Keeper->value" />
            <x-field name="email" type="email" :label="__('site.manage.adoptions.email')" required maxlength="200" />
            <x-field name="phone" type="tel" :label="__('site.manage.adoptions.phone')" maxlength="40" />
            <x-field name="password" type="password" :label="__('site.manage.people.password')" :hint="__('site.manage.people.password_hint')" required minlength="12" autocomplete="new-password" />
        </div>
    </x-dash.form>
</x-dash.shell>
