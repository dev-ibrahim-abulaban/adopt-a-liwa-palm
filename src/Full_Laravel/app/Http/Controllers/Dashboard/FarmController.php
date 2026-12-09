<?php

namespace App\Http\Controllers\Dashboard;

use App\Actions\ChangePalmStatus;
use App\Enums\PalmStatus;
use App\Http\Controllers\Controller;
use App\Models\Palm;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** A palm's status, changed by its farm owner (or the super admin) from "My farm". */
class FarmController extends Controller
{
    use ManagesFarms;

    public function status(Request $request, Palm $palm, ChangePalmStatus $change): JsonResponse|RedirectResponse
    {
        $this->authorizeFarm($request->user(), $palm->farm);
        $data = $request->validate(['status' => ['required', Rule::enum(PalmStatus::class)]]);

        $change($palm, PalmStatus::from($data['status']), $request->user());

        return $this->done($request, __('site.dash.status_saved', ['palm' => $palm->label()]), $palm, fn () => back());
    }
}
