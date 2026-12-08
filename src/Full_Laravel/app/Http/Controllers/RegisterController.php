<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Farm;
use App\Models\FarmRequest;
use App\Models\User;
use App\Support\Satellite\WebMercator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;
use Illuminate\View\View;

/**
 * Sign-up. An adopter gets an account at once. A farm owner sends a request
 * with a plot picked by number or on the map, or the farm drawn on it;
 * the super admin approves it.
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
            'imagery' => config('palm.imagery'),
            // Plots found by satellite and not claimed yet: the owner can pick one instead of drawing.
            'plots' => Farm::unclaimedPlots()->orderBy('plot_number')->get(['plot_number', 'lat', 'lng', 'boundary'])
                ->map(fn (Farm $f) => ['n' => $f->plot_number, 'lat' => $f->lat, 'lng' => $f->lng, 'b' => $f->boundary])->values(),
            'plot' => $request->integer('plot') ?: null,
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

    public function owner(Request $request): RedirectResponse
    {
        $request->merge(['boundary' => json_decode((string) $request->input('boundary'), true)]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:200', Rule::unique('users', 'email'),
                Rule::unique('farm_requests', 'email')->where('status', FarmRequest::PENDING)],
            'phone' => ['required', 'string', 'max:40'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'farm_name' => ['required', 'string', 'max:120'],
            'area' => ['nullable', 'string', 'max:120'],
            'plot_number' => ['nullable', 'integer', 'min:1'],
            'boundary' => ['required_without:plot_number', 'nullable', 'array', 'min:3', 'max:40'],
            'boundary.*' => ['array', 'size:2'],
            'boundary.*.0' => ['numeric', 'between:'.implode(',', self::BOUNDS['lat'])],
            'boundary.*.1' => ['numeric', 'between:'.implode(',', self::BOUNDS['lng'])],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [
            'boundary.required_without' => __('site.plots.need_plot_or_boundary'),
            'boundary.min' => __('site.register.boundary_required'),
            'boundary.*.*.between' => __('site.register.boundary_uae'),
        ]);

        $plot = null;
        if (! empty($data['plot_number'])) {
            // A plot found by satellite: its boundary is already known.
            $plot = Farm::unclaimedPlots()->where('plot_number', $data['plot_number'])->first();
            if (! $plot) {
                throw ValidationException::withMessages(['plot_number' => __('site.plots.not_found')]);
            }
            $boundary = $plot->boundary;
        } else {
            $boundary = array_map(fn ($p) => [round((float) $p[0], 7), round((float) $p[1], 7)], $data['boundary']);
            $area = WebMercator::area($boundary);
            validator([], [])->after(function (Validator $v) use ($area) {
                if ($area < 500 || $area > 2_000_000) {
                    $v->errors()->add('boundary', __('site.register.boundary_size'));
                }
            })->validate();
        }
        unset($data['plot_number']);

        FarmRequest::create([...$data, 'boundary' => $boundary, 'plot_id' => $plot?->id, 'status' => FarmRequest::PENDING]);

        return redirect()->route('register', ['as' => 'owner'])->with('owner_sent', true);
    }

    /** Where to go after signing in: a local path only. */
    private function next(Request $request): ?string
    {
        $next = (string) $request->input('next', '');

        return str_starts_with($next, '/') && ! str_starts_with($next, '//') ? $next : null;
    }
}
