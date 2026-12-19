<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\Adoption;
use App\Models\Palm;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The farm owner (or the team) gives an available palm to a chosen person:
 * an adopter with an account, or someone new by name and phone or email.
 * It goes through RequestAdoption, so the one-live-adoption-per-palm rule
 * holds, and through ConfirmPayment when the money is already in hand.
 */
class AdoptForPerson
{
    public function __construct(private RequestAdoption $request, private ConfirmPayment $confirm) {}

    /**
     * @param  array{adopter_id?: ?int, visitor_name?: ?string, visitor_phone?: ?string, visitor_email?: ?string,
     *     gift_for?: ?string, plan_id: int, amount_aed: float|string, payment_method: string, paid?: bool}  $data
     */
    public function __invoke(Palm $palm, array $data, User $by): Adoption
    {
        $adopter = null;
        if (filled($data['adopter_id'] ?? null)) {
            $adopter = User::where('role', UserRole::Adopter)->find($data['adopter_id'])
                ?? throw ValidationException::withMessages(['adopter_id' => __('site.adopt_for.no_account')]);
        } elseif (blank($data['visitor_name'] ?? null)) {
            throw ValidationException::withMessages(['visitor_name' => __('site.adopt_for.person_required')]);
        } elseif (blank($data['visitor_phone'] ?? null) && blank($data['visitor_email'] ?? null)) {
            throw ValidationException::withMessages(['visitor_phone' => __('site.manage.adoptions.contact_required')]);
        }

        return DB::transaction(function () use ($palm, $data, $adopter, $by) {
            $adoption = ($this->request)($palm, [
                'plan_id' => $data['plan_id'],
                'visitor_name' => $adopter?->name ?? $data['visitor_name'],
                'visitor_email' => $adopter?->email ?? ($data['visitor_email'] ?? null),
                'visitor_phone' => $adopter?->phone ?? ($data['visitor_phone'] ?? null),
                'gift_for' => $data['gift_for'] ?? null,
                'payment_method' => $data['payment_method'],
            ]);
            $adoption->update(['adopter_id' => $adopter?->id, 'amount_aed' => $data['amount_aed']]);

            if ($data['paid'] ?? false) {
                ($this->confirm)($adoption, $data['amount_aed'], $by);
            }

            return $adoption->fresh();
        });
    }
}
