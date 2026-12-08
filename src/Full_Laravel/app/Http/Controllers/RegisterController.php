<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Farm;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Sign-up. Adopters and farm owners get an account at once. A farm owner
 * then claims their plot from the dashboard (see ClaimPlot).
 */
class RegisterController extends Controller
{
    /** Liwa and the rest of Al Dhafra, roughly: farms must be in the UAE. */
    public const BOUNDS = ['lat' => [22.6, 24.4], 'lng' => [51.5, 56.5]];

    public function show(Request $request): View
    {
        return view('auth.register', [
            'as' => $request->query('as') === 'owner' ? 'owner' : 'adopter',
            'next' => $this->next($request),
        ]);
    }

    public function adopter(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:200', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create([...$data, 'role' => UserRole::Adopter]);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect($this->next($request) ?? route('dashboard'))->with('status', __('site.register.welcome', ['name' => $user->name]));
    }

    /**
     * A farm owner gets an account at once; they pick their plot and upload
     * proof of ownership in the dashboard, and the super admin approves it.
     */
    public function owner(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:200', Rule::unique('users', 'email')],
            'phone' => ['required', 'string', 'max:40'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create([...$data, 'role' => UserRole::Family]);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard', ['section' => 'claim'])->with('status', __('site.register.welcome', ['name' => $user->name]));
    }

    /** Where to go after signing in: a local path only. */
    private function next(Request $request): ?string
    {
        $next = (string) $request->input('next', '');

        return str_starts_with($next, '/') && ! str_starts_with($next, '//') ? $next : null;
    }
}
