<?php

namespace App\Http\Controllers\Dashboard;

use App\Actions\SavePlan;
use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** What visitors pay for a season with a palm, per farm. */
class PlansController extends Controller
{
    use ManagesFarms;

    public function index(Request $request): View
    {
        $user = $request->user();
        $farms = $this->managedFarms($user)->get(['id', 'name_en', 'name_ar']);
        $q = trim((string) $request->query('q'));
        $plans = Plan::query()->with('farm')->whereIn('farm_id', $farms->pluck('id'))
            ->when($request->integer('farm'), fn ($p, $id) => $p->where('farm_id', $id))
            ->when(in_array($request->query('active'), ['0', '1'], true), fn ($p) => $p->where('active', $request->boolean('active')))
            ->when($q !== '', fn ($p) => $p->where(fn ($w) => $w->where('name_en', 'like', "%{$q}%")->orWhere('name_ar', 'like', "%{$q}%")))
            ->orderBy('farm_id')->orderBy('price_aed')
            ->paginate(25)->withQueryString();

        return view('dashboard.manage.plans.index', ['user' => $user, 'plans' => $plans, 'farms' => $farms]);
    }

    public function create(Request $request): View
    {
        $farms = $this->managedFarms($request->user())->get();
        abort_if($farms->isEmpty(), 403);

        return view('dashboard.manage.plans.form', [
            'user' => $request->user(),
            'plan' => new Plan(['farm_id' => $request->integer('farm') ?: $farms->first()->id, 'active' => true,
                'price_aed' => config('palm.default_plan.price_aed'), 'dates_kg' => config('palm.default_plan.dates_kg')]),
            'farms' => $farms,
        ]);
    }

    public function store(Request $request, SavePlan $save): RedirectResponse
    {
        $plan = $save(new Plan, $this->validated($request));

        return redirect()->route('dashboard.plans.index')->with('status', __('site.manage.plans.created', ['name' => $plan->tr('name')]));
    }

    public function edit(Request $request, Plan $plan): View
    {
        $this->authorizeFarm($request->user(), $plan->farm);

        return view('dashboard.manage.plans.form', ['user' => $request->user(), 'plan' => $plan, 'farms' => $this->managedFarms($request->user())->get()]);
    }

    public function update(Request $request, Plan $plan, SavePlan $save): RedirectResponse
    {
        $this->authorizeFarm($request->user(), $plan->farm);
        $save($plan, $this->validated($request));

        return redirect()->route('dashboard.plans.index')->with('status', __('site.manage.plans.saved', ['name' => $plan->tr('name')]));
    }

    public function toggle(Request $request, Plan $plan, SavePlan $save): RedirectResponse
    {
        $this->authorizeFarm($request->user(), $plan->farm);
        $save($plan, ['active' => ! $plan->active]);

        return back()->with('status', __('site.manage.plans.saved', ['name' => $plan->tr('name')]));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'farm_id' => ['required', 'integer', Rule::in($this->managedFarms($request->user())->pluck('id'))],
            'name_en' => ['required', 'string', 'max:255'],
            'name_ar' => ['required', 'string', 'max:255'],
            'description_en' => ['nullable', 'string', 'max:2000'],
            'description_ar' => ['nullable', 'string', 'max:2000'],
            'price_aed' => ['required', 'numeric', 'min:1', 'max:1000000'],
            'dates_kg' => ['required', 'numeric', 'min:0.1', 'max:10000'],
            'active' => ['boolean'],
        ]);
    }
}
