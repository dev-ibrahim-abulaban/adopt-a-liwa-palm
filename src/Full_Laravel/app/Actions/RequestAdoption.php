<?php

namespace App\Actions;

use App\Enums\PalmStatus;
use App\Enums\PaymentStatus;
use App\Models\Adoption;
use App\Models\Palm;
use App\Models\Plan;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A visitor's adoption request. The palm is reserved in the same transaction,
 * with a conditional update, so two visitors can never hold the same palm.
 * The family's confirmation marks it adopted; a cancellation frees it.
 */
class RequestAdoption
{
    /** @param array{plan_id:int, visitor_name:string, visitor_email:?string, visitor_phone:?string, gift_for:?string, payment_method:string} $data */
    public function __invoke(Palm $palm, array $data): Adoption
    {
        if (! $palm->farm->acceptsAdoptions()) {
            throw ValidationException::withMessages(['palm' => __($palm->farm->awaitsPalmReview() ? 'site.plots.review_pending' : 'site.plots.no_owner')]);
        }

        return DB::transaction(function () use ($palm, $data) {
            $plan = Plan::active()->where('farm_id', $palm->farm_id)->find($data['plan_id']);
            if (! $plan) {
                throw ValidationException::withMessages(['plan_id' => __('validation.exists', ['attribute' => __('site.adopt.plan')])]);
            }

            $reserved = Palm::whereKey($palm->id)
                ->where('status', PalmStatus::Available)
                ->update(['status' => PalmStatus::Reserved, 'updated_at' => now()]);

            if ($reserved !== 1) {
                throw ValidationException::withMessages(['palm' => __('site.palm.taken')]);
            }

            try {
                return Adoption::create([
                    ...$data,
                    'palm_id' => $palm->id,
                    'plan_id' => $plan->id,
                    'amount_aed' => $plan->price_aed,
                    'payment_status' => PaymentStatus::Pending,
                    'locale' => app()->getLocale(),
                ]);
            } catch (UniqueConstraintViolationException) {
                // The database's one-live-adoption-per-palm index caught a race.
                throw ValidationException::withMessages(['palm' => __('site.palm.taken')]);
            }
        });
    }
}
