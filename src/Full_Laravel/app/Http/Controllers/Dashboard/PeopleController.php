<?php

namespace App\Http\Controllers\Dashboard;

use App\Actions\CreateAccount;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Everyone who signs in; the super admin adds keeper, owner and team accounts. */
class PeopleController extends Controller
{
    use ManagesFarms;

    public function index(Request $request): View
    {
        $this->onlyFor($request->user(), UserRole::Team);
        $q = trim((string) $request->query('q'));
        $people = User::query()
            ->when(UserRole::tryFrom((string) $request->query('role')), fn ($u, $r) => $u->where('role', $r))
            ->when($q !== '', fn ($u) => $u->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")))
            ->withCount('farms', 'adoptions')
            ->orderByRaw("case role when 'team' then 0 when 'family' then 1 when 'keeper' then 2 else 3 end")->orderBy('name')
            ->paginate(50)->withQueryString();

        return view('dashboard.manage.people.index', ['user' => $request->user(), 'people' => $people]);
    }

    public function create(Request $request): View
    {
        $this->onlyFor($request->user(), UserRole::Team);

        return view('dashboard.manage.people.form', ['user' => $request->user()]);
    }

    public function store(Request $request, CreateAccount $create): RedirectResponse
    {
        $this->onlyFor($request->user(), UserRole::Team);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:200', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => ['required', Password::min(12)],
        ]);
        $person = $create($data);

        return redirect()->route('dashboard.people.index')->with('status', __('site.manage.people.created', ['name' => $person->name]));
    }
}
