<?php

namespace App\Http\Controllers\Dashboard;

use App\Actions\CancelAdoption;
use App\Actions\ConfirmPayment;
use App\Actions\UpdateAdoptionContact;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Adoption;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Adoption requests: confirm payments, cancel, fix a visitor's contact. */
class AdoptionsController extends Controller
{
    use ManagesFarms;

    public function index(Request $request): View
    {
        $user = $request->user();
        $farms = $this->managedFarms($user)->get(['id', 'name_en', 'name_ar']);
        $q = trim((string) $request->query('q'));
        $adoptions = Adoption::query()->with('palm.farm', 'plan', 'adopter')
            ->whereHas('palm', fn ($p) => $p->whereIn('farm_id', $request->integer('farm') ? [$request->integer('farm')] : $farms->pluck('id')))
            ->when(PaymentStatus::tryFrom((string) $request->query('payment')), fn ($a, $s) => $a->where('payment_status', $s))
            ->when($q !== '', fn ($a) => $a->where(fn ($w) => $w->where('visitor_name', 'like', "%{$q}%")
                ->orWhere('visitor_phone', 'like', "%{$q}%")->orWhere('visitor_email', 'like', "%{$q}%")->orWhere('gift_for', 'like', "%{$q}%")))
            ->latest()->paginate(25)->withQueryString();

        return view('dashboard.manage.adoptions.index', ['user' => $user, 'adoptions' => $adoptions, 'farms' => $farms]);
    }

    public function edit(Request $request, Adoption $adoption): View
    {
        $this->authorizeFarm($request->user(), $adoption->palm->farm);

        return view('dashboard.manage.adoptions.form', ['user' => $request->user(), 'adoption' => $adoption]);
    }

    public function update(Request $request, Adoption $adoption, UpdateAdoptionContact $update): JsonResponse|RedirectResponse
    {
        $this->authorizeFarm($request->user(), $adoption->palm->farm);
        $data = $request->validate([
            'visitor_name' => ['required', 'string', 'max:120'],
            'gift_for' => ['nullable', 'string', 'max:120'],
            'visitor_phone' => ['nullable', 'string', 'max:40', 'required_without:visitor_email'],
            'visitor_email' => ['nullable', 'email', 'max:200', 'required_without:visitor_phone'],
        ], ['required_without' => __('site.manage.adoptions.contact_required')]);
        $update($adoption, $data);

        return $this->done($request, __('site.manage.adoptions.saved'), $adoption->palm, fn () => redirect()->route('dashboard.adoptions.index'));
    }

    public function confirm(Request $request, Adoption $adoption, ConfirmPayment $confirm): JsonResponse|RedirectResponse
    {
        $this->authorizeFarm($request->user(), $adoption->palm->farm);
        abort_unless($adoption->payment_status === PaymentStatus::Pending, 422);
        $data = $request->validate(['amount_aed' => ['nullable', 'numeric', 'min:1', 'max:1000000']]);

        $confirm($adoption, $data['amount_aed'] ?? $adoption->amount_aed, $request->user());

        return $this->done($request, __('site.manage.adoptions.confirmed', ['palm' => $adoption->palm->label()]), $adoption->palm, fn () => back());
    }

    public function cancel(Request $request, Adoption $adoption, CancelAdoption $cancel): JsonResponse|RedirectResponse
    {
        $this->authorizeFarm($request->user(), $adoption->palm->farm);
        abort_if($adoption->payment_status === PaymentStatus::Cancelled, 422);

        $cancel($adoption);

        return $this->done($request, __('site.manage.adoptions.cancelled', ['palm' => $adoption->palm->label()]), $adoption->palm, fn () => back());
    }
}
