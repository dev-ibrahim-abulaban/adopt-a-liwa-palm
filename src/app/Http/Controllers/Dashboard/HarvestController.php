<?php

namespace App\Http\Controllers\Dashboard;

use App\Actions\DeleteHarvestSignup;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\HarvestSignup;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Who comes to the July harvest: all sign-ups for the team, the farm's adopters for an owner. */
class HarvestController extends Controller
{
    use ManagesFarms;

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $query = $this->signupsFor($request->user())
            ->when($q !== '', fn ($s) => $s->where(fn ($w) => $w->where('name', 'like', "%{$q}%")
                ->orWhere('phone', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")))
            ->when(in_array($request->query('adopter'), ['0', '1'], true),
                fn ($s) => $request->boolean('adopter') ? $s->whereNotNull('adoption_id') : $s->whereNull('adoption_id'));

        return view('dashboard.manage.harvest.index', [
            'user' => $request->user(),
            'people' => (clone $query)->sum('guests'),
            'signups' => $query->with('adoption.palm')->latest()->paginate(50)->withQueryString(),
        ]);
    }

    public function destroy(Request $request, HarvestSignup $signup, DeleteHarvestSignup $delete): RedirectResponse
    {
        abort_unless($this->signupsFor($request->user())->whereKey($signup->id)->exists(), 403);
        $delete($signup);

        return back()->with('status', __('site.manage.deleted'));
    }

    private function signupsFor(User $user): Builder
    {
        $this->onlyFor($user, UserRole::Team, UserRole::Family);

        return $user->isTeam()
            ? HarvestSignup::query()
            : HarvestSignup::query()->whereHas('adoption.palm', fn ($p) => $p->whereIn('farm_id', $this->managedFarms($user)->select('id')));
    }
}
