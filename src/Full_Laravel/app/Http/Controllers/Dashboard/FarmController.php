<?php

namespace App\Http\Controllers\Dashboard;

use App\Actions\ChangePalmStatus;
use App\Enums\PalmStatus;
use App\Http\Controllers\Controller;
use App\Models\Farm;
use App\Models\Palm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** A palm's status, changed by its farm owner (or the super admin) from "My farm". */
class FarmController extends Controller
{
    public function status(Request $request, Palm $palm, ChangePalmStatus $change): RedirectResponse
    {
        $this->authorizeFarm($request, $palm->farm);
        $data = $request->validate(['status' => ['required', Rule::enum(PalmStatus::class)]]);

        $change($palm, PalmStatus::from($data['status']), $request->user());

        return back()->with('status', __('site.dash.status_saved', ['palm' => $palm->label()]));
    }

    private function authorizeFarm(Request $request, Farm $farm): void
    {
        $user = $request->user();
        abort_unless($user->isTeam() || $farm->owner_id === $user->id, 403);
    }
}
