<?php

namespace App\Http\Controllers\Dashboard;

use App\Actions\SaveFarm;
use App\Enums\PalmStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Farm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Farms on the map: the super admin manages all of them, an owner their own. */
class FarmsController extends Controller
{
    use ManagesFarms;

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $farms = $this->managedFarms($request->user())->with('owner')
            ->when($q !== '', fn ($f) => $f->where(fn ($w) => $w->where('name_en', 'like', "%{$q}%")
                ->orWhere('name_ar', 'like', "%{$q}%")->orWhere('location', 'like', "%{$q}%")))
            ->when($request->query('sample') !== null && $request->query('sample') !== '', fn ($f) => $f->where('is_sample', $request->boolean('sample')))
            ->withCount([
                'palms',
                'palms as taken_count' => fn ($p) => $p->whereIn('status', [PalmStatus::Adopted, PalmStatus::Harvest]),
                'palms as harvest_count' => fn ($p) => $p->where('status', PalmStatus::Harvest),
            ])
            ->withSum(['adoptions as paid_aed' => fn ($a) => $a->where('payment_status', PaymentStatus::Confirmed)], 'amount_aed')
            ->paginate(25)->withQueryString();

        return view('dashboard.manage.farms.index', ['user' => $request->user(), 'farms' => $farms]);
    }

    public function create(Request $request): View
    {
        $this->onlyFor($request->user(), UserRole::Team);

        return view('dashboard.manage.farms.form', ['user' => $request->user(), 'farm' => new Farm(['is_sample' => false])]);
    }

    public function store(Request $request, SaveFarm $save): RedirectResponse
    {
        $this->onlyFor($request->user(), UserRole::Team);
        $farm = $save(new Farm, $this->validated($request, new Farm, withPlace: true));

        return redirect()->route('dashboard.farms.index')->with('status', __('site.manage.farms.created', ['name' => $farm->tr('name')]));
    }

    public function edit(Request $request, Farm $farm): View
    {
        $this->authorizeFarm($request->user(), $farm);

        return view('dashboard.manage.farms.form', ['user' => $request->user(), 'farm' => $farm]);
    }

    public function update(Request $request, Farm $farm, SaveFarm $save): RedirectResponse
    {
        $this->authorizeFarm($request->user(), $farm);
        // Only the team moves a farm or turns its sample label on and off.
        $save($farm, $this->validated($request, $farm, withPlace: $request->user()->isTeam()));

        return redirect()->route('dashboard.farms.index')->with('status', __('site.manage.farms.saved', ['name' => $farm->tr('name')]));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, Farm $farm, bool $withPlace): array
    {
        return $request->validate([
            'name_en' => ['required', 'string', 'max:255'],
            'name_ar' => ['required', 'string', 'max:255'],
            'story_en' => ['nullable', 'string', 'max:5000'],
            'story_ar' => ['nullable', 'string', 'max:5000'],
            'location' => ['nullable', 'string', 'max:255'],
            'slug' => ['nullable', 'alpha_dash', 'max:255', Rule::unique('farms', 'slug')->ignore($farm->id)],
            'payment_link' => ['nullable', 'url:https,http', 'max:255'],
            ...($withPlace ? [
                'lat' => ['nullable', 'numeric', 'between:22,26.5'],
                'lng' => ['nullable', 'numeric', 'between:51,56.5'],
                'is_sample' => ['boolean'],
            ] : []),
        ]);
    }
}
