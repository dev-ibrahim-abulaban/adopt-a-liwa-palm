<?php

namespace App\Http\Controllers\Dashboard;

use App\Actions\DeletePalmUpdate;
use App\Actions\SavePalmUpdate;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Adoption;
use App\Models\Farm;
use App\Models\PalmUpdate;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Photos and notes from the farm. Palm keepers post them from a phone and
 * see only their own; owners see their farm's, the super admin all.
 */
class UpdatesController extends Controller
{
    use ManagesFarms;

    public function index(Request $request): View
    {
        $user = $request->user();
        $farms = $this->farmsFor($user)->get(['id', 'name_en', 'name_ar']);
        $q = trim((string) $request->query('q'));
        $updates = $this->updatesFor($user)->with('palm', 'farm', 'author')
            ->when($request->integer('farm'), fn ($u, $id) => $u->where('farm_id', $id))
            ->when($q !== '', fn ($u) => $u->where(fn ($w) => $w->where('text_en', 'like', "%{$q}%")->orWhere('text_ar', 'like', "%{$q}%")))
            ->latest()->paginate(20)->withQueryString();

        return view('dashboard.manage.updates.index', ['user' => $user, 'updates' => $updates, 'farms' => $farms]);
    }

    public function create(Request $request): View
    {
        $farms = $this->farmsFor($request->user())->get();
        abort_if($farms->isEmpty(), 403);

        return view('dashboard.manage.updates.form', [
            'user' => $request->user(),
            'update' => new PalmUpdate(['farm_id' => $request->integer('farm') ?: $farms->first()->id]),
            'farms' => $farms,
        ]);
    }

    public function store(Request $request, SavePalmUpdate $save): JsonResponse|RedirectResponse
    {
        $update = $save(new PalmUpdate, $request->user(), $this->validated($request), $request->file('photo'));

        return $this->done($request, __('site.manage.updates.posted'), $update->palm, fn () => redirect()->route('dashboard.updates.index'));
    }

    public function edit(Request $request, PalmUpdate $update): View
    {
        $this->authorizeUpdate($request->user(), $update);

        return view('dashboard.manage.updates.form', ['user' => $request->user(), 'update' => $update, 'farms' => $this->farmsFor($request->user())->get()]);
    }

    public function update(Request $request, PalmUpdate $update, SavePalmUpdate $save): RedirectResponse
    {
        $this->authorizeUpdate($request->user(), $update);
        $save($update, $request->user(), $this->validated($request), $request->file('photo'));

        return redirect()->route('dashboard.updates.index')->with('status', __('site.manage.saved'));
    }

    public function destroy(Request $request, PalmUpdate $update, DeletePalmUpdate $delete): JsonResponse|RedirectResponse
    {
        $this->authorizeUpdate($request->user(), $update);
        $palm = $update->palm;
        $delete($update);

        return $this->done($request, __('site.manage.deleted'), $palm, fn () => redirect()->route('dashboard.updates.index'));
    }

    /** WhatsApp links to tell each paid adopter about the update. */
    public function send(Request $request, PalmUpdate $update): View
    {
        $this->onlyFor($request->user(), UserRole::Team, UserRole::Family);
        $this->authorizeUpdate($request->user(), $update);

        return view('dashboard.manage.updates.send', [
            'user' => $request->user(),
            'update' => $update,
            'adoptions' => Adoption::query()->with('palm')
                ->where('payment_status', PaymentStatus::Confirmed)->whereNotNull('visitor_phone')
                ->whereHas('palm', fn ($p) => $p->where('farm_id', $update->farm_id))
                ->when($update->palm_id, fn ($a) => $a->where('palm_id', $update->palm_id))->get(),
        ]);
    }

    /** Keepers post for any farm on the map; owners for their own. */
    private function farmsFor(User $user): Builder
    {
        if ($user->role === UserRole::Keeper) {
            return Farm::query()->onMap()->orderBy('id');
        }

        return $this->managedFarms($user);
    }

    private function updatesFor(User $user): Builder
    {
        return match ($user->role) {
            UserRole::Team => PalmUpdate::query(),
            UserRole::Keeper => PalmUpdate::query()->where('author_id', $user->id),
            default => $this->scopeToFarms(PalmUpdate::query(), $user),
        };
    }

    private function authorizeUpdate(User $user, PalmUpdate $update): void
    {
        abort_unless($this->updatesFor($user)->whereKey($update->id)->exists(), 403);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'farm_id' => ['required', 'integer', Rule::in($this->farmsFor($request->user())->pluck('id'))],
            'palm_number' => ['nullable', 'integer', 'min:1'],
            'text_ar' => ['nullable', 'string', 'max:2000'],
            'text_en' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);
        unset($data['photo']);

        return $data;
    }
}
