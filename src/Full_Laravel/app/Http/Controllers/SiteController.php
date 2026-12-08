<?php

namespace App\Http\Controllers;

use App\Actions\RequestAdoption;
use App\Enums\PalmStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Http\Requests\AdoptionRequest;
use App\Http\Requests\HarvestSignupRequest;
use App\Models\Adoption;
use App\Models\Farm;
use App\Models\HarvestSignup;
use App\Models\Palm;
use App\Models\PalmUpdate;
use App\Support\MapData;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function home(): View
    {
        // Approved farms only (plots without an owner stay off the public map), and no palms:
        // the map loads the palms in view as the visitor zooms in.
        $farms = Farm::onMap()->orderBy('id')->get();

        return view('site.home', [
            'farms' => $farms,
            'map' => MapData::forHome($farms),
            'counts' => Palm::query()->whereIn('farm_id', $farms->pluck('id'))->toBase()
                ->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    /** How it works, palms to adopt, keeper updates and the July harvest sign-up. */
    public function about(): View
    {
        return view('site.about', [
            'farm' => Farm::query()->oldest('id')->first(),
            'palms' => Palm::with('farm')->where('status', PalmStatus::Available)->orderBy('farm_id')->orderBy('number')->limit(6)->get(),
            'updates' => PalmUpdate::with('palm')->latest()->limit(3)->get(),
        ]);
    }

    public function palm(Palm $palm): View
    {
        $palm->load('farm');

        return view('site.palm', [
            'palm' => $palm,
            'farm' => $palm->farm,
            'plans' => $palm->farm->plans()->active()->orderBy('price_aed')->get(),
            'updates' => $palm->updates()->limit(10)->get(),
            'map' => MapData::forPalms(collect([$palm]), collect([$palm->farm]), mine: [$palm->id], mineLabel: __('site.map.this_palm')),
        ]);
    }

    public function adopt(AdoptionRequest $request, Palm $palm, RequestAdoption $requestAdoption): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->role === UserRole::Adopter, 403, __('site.adopt.adopters_only'));

        $adoption = $requestAdoption($palm, [
            ...$request->safe()->only(['plan_id', 'gift_for', 'payment_method']),
            'adopter_id' => $user->id,
            'visitor_name' => $user->name,
            'visitor_email' => $user->email,
            'visitor_phone' => $request->validated('visitor_phone') ?: $user->phone,
        ]);

        return redirect()->route('adoptions.show', $adoption);
    }

    /** The visitor's own page: payment steps while pending, the certificate once paid. */
    public function adoption(Adoption $adoption): View
    {
        $adoption->load('palm.farm', 'plan');

        return view($adoption->payment_status === PaymentStatus::Confirmed ? 'site.certificate' : 'site.request', [
            'adoption' => $adoption,
            'palm' => $adoption->palm,
            'farm' => $adoption->palm->farm,
        ]);
    }

    public function harvest(HarvestSignupRequest $request): RedirectResponse
    {
        $data = $request->safe()->only(['name', 'email', 'phone', 'guests']);
        $token = $request->validated('adoption');
        $data['adoption_id'] = $token ? Adoption::where('public_token', $token)->value('id') : null;

        HarvestSignup::create($data);

        return back()->with('harvest_ok', true)->withFragment('harvest');
    }
}
