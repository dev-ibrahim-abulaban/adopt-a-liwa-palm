<?php

namespace App\Http\Controllers\Dashboard;

use App\Actions\CancelAdoption;
use App\Actions\ChangePalmStatus;
use App\Actions\ConfirmPayment;
use App\Enums\PalmStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Adoption;
use App\Models\Farm;
use App\Models\Palm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** What a farm owner (or the super admin) changes from the dashboard. */
class FarmController extends Controller
{
    public function status(Request $request, Palm $palm, ChangePalmStatus $change): RedirectResponse
    {
        $this->authorizeFarm($request, $palm->farm);
        $data = $request->validate(['status' => ['required', Rule::enum(PalmStatus::class)]]);

        $change($palm, PalmStatus::from($data['status']), $request->user());

        return back()->with('status', __('site.dash.status_saved', ['palm' => $palm->label()]));
    }

    public function confirm(Request $request, Adoption $adoption, ConfirmPayment $confirm): RedirectResponse
    {
        $this->authorizeFarm($request, $adoption->palm->farm);
        abort_unless($adoption->payment_status === PaymentStatus::Pending, 422);

        $confirm($adoption, $adoption->amount_aed, $request->user());

        return back()->with('status', __('site.dash.payment_confirmed', ['palm' => $adoption->palm->label()]));
    }

    public function cancel(Request $request, Adoption $adoption, CancelAdoption $cancel): RedirectResponse
    {
        $this->authorizeFarm($request, $adoption->palm->farm);
        abort_unless($adoption->payment_status === PaymentStatus::Pending, 422);

        $cancel($adoption);

        return back()->with('status', __('site.dash.request_cancelled', ['palm' => $adoption->palm->label()]));
    }

    private function authorizeFarm(Request $request, Farm $farm): void
    {
        $user = $request->user();
        abort_unless($user->isTeam() || $farm->owner_id === $user->id, 403);
    }
}
