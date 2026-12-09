<?php

namespace App\Http\Controllers\Dashboard;

use App\Actions\SavePalm;
use App\Enums\PalmStatus;
use App\Http\Controllers\Controller;
use App\Models\Palm;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Each palm's details and photo, for the super admin and the palm's farm owner. */
class PalmsController extends Controller
{
    use ManagesFarms;

    public function index(Request $request): View
    {
        $user = $request->user();
        $farms = $this->managedFarms($user)->get(['id', 'name_en', 'name_ar']);
        $q = trim((string) $request->query('q'));
        $palms = Palm::query()->with('farm')
            ->whereIn('farm_id', $farms->pluck('id'))
            ->when($request->integer('farm'), fn ($p, $id) => $p->where('farm_id', $id))
            ->when(PalmStatus::tryFrom((string) $request->query('status')), fn ($p, $s) => $p->where('status', $s))
            ->when($q !== '', fn ($p) => $p->where(fn ($w) => $w->where('variety_en', 'like', "%{$q}%")->orWhere('variety_ar', 'like', "%{$q}%")
                ->orWhere('code', 'like', "%{$q}%")->when(ctype_digit($q), fn ($n) => $n->orWhere('number', (int) $q))))
            ->orderBy('farm_id')->orderBy('number')
            ->paginate(50)->withQueryString();

        return view('dashboard.manage.palms.index', ['user' => $user, 'palms' => $palms, 'farms' => $farms]);
    }

    public function create(Request $request): View
    {
        $farms = $this->managedFarms($request->user())->get();
        abort_if($farms->isEmpty(), 403);
        $farm = $farms->firstWhere('id', $request->integer('farm')) ?? $farms->first();

        return view('dashboard.manage.palms.form', [
            'user' => $request->user(),
            'palm' => new Palm(['farm_id' => $farm->id, 'number' => (int) $farm->palms()->max('number') + 1]),
            'farms' => $farms,
        ]);
    }

    public function store(Request $request, SavePalm $save): RedirectResponse
    {
        $palm = $save(new Palm, $this->validated($request, new Palm), $request->file('photo'));

        return redirect()->route('dashboard.palms.index', ['farm' => $palm->farm_id])->with('status', __('site.manage.palms.created', ['palm' => $palm->label()]));
    }

    public function edit(Request $request, Palm $palm): View
    {
        $this->authorizeFarm($request->user(), $palm->farm);

        return view('dashboard.manage.palms.form', ['user' => $request->user(), 'palm' => $palm, 'farms' => $this->managedFarms($request->user())->get()]);
    }

    public function update(Request $request, Palm $palm, SavePalm $save): JsonResponse|RedirectResponse
    {
        $this->authorizeFarm($request->user(), $palm->farm);
        $save($palm, $this->validated($request, $palm), $request->file('photo'), $request->boolean('remove_photo'));

        return $this->done($request, __('site.manage.palms.saved', ['palm' => $palm->label()]), $palm, fn () => redirect()->route('dashboard.palms.edit', $palm));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, Palm $palm): array
    {
        $data = $request->validate([
            'farm_id' => ['required', 'integer', Rule::in($this->managedFarms($request->user())->pluck('id'))],
            'number' => ['required', 'integer', 'min:1', 'max:100000'],
            'variety_en' => ['required', 'string', 'max:255'],
            'variety_ar' => ['required', 'string', 'max:255'],
            'story_en' => ['nullable', 'string', 'max:5000'],
            'story_ar' => ['nullable', 'string', 'max:5000'],
            'age_years' => ['nullable', 'integer', 'min:0', 'max:300'],
            'keeper_name' => ['nullable', 'string', 'max:255'],
            'slug' => ['nullable', 'alpha_dash', 'max:255', Rule::unique('palms', 'slug')->ignore($palm->id)],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);
        unset($data['photo']);

        return $data;
    }
}
