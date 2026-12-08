<?php

namespace App\Http\Controllers;

use App\Actions\RequestAdoption;
use App\Enums\PaymentStatus;
use App\Http\Requests\AdoptionRequest;
use App\Http\Requests\HarvestSignupRequest;
use App\Models\Adoption;
use App\Models\Farm;
use App\Models\HarvestSignup;
use App\Models\Palm;
use App\Models\PalmUpdate;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function home(): View
    {
        $farm = Farm::query()->oldest('id')->first();

        return view('site.home', [
            'farm' => $farm,
            'palms' => $farm?->palms()->get() ?? collect(),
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
        ]);
    }

    public function adopt(AdoptionRequest $request, Palm $palm, RequestAdoption $requestAdoption): RedirectResponse
    {
        $adoption = $requestAdoption($palm, $request->safe()->except('website'));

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
