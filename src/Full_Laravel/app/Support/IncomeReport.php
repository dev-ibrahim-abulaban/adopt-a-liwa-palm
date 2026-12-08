<?php

namespace App\Support;

use App\Enums\PaymentStatus;
use App\Models\Adoption;

/**
 * What the family earned through adoptions, against what the same dates
 * would fetch at the bulk price. This is the core proof number for Track 2.
 */
class IncomeReport
{
    public function __construct(
        public readonly int $confirmed,
        public readonly int $pending,
        public readonly float $receivedAed,
        public readonly float $datesKg,
        public readonly float $bulkValueAed,
    ) {}

    public static function make(): self
    {
        $confirmed = Adoption::query()
            ->where('payment_status', PaymentStatus::Confirmed)
            ->join('plans', 'plans.id', '=', 'adoptions.plan_id')
            ->selectRaw('count(*) as n, coalesce(sum(adoptions.amount_aed), 0) as aed, coalesce(sum(plans.dates_kg), 0) as kg')
            ->first();

        $kg = (float) $confirmed->kg;

        return new self(
            confirmed: (int) $confirmed->n,
            pending: Adoption::where('payment_status', PaymentStatus::Pending)->count(),
            receivedAed: (float) $confirmed->aed,
            datesKg: $kg,
            bulkValueAed: $kg * config('palm.bulk_price_aed_per_kg'),
        );
    }

    /** How many times the bulk value the family received, or null with no dates yet. */
    public function multiple(): ?float
    {
        return $this->bulkValueAed > 0 ? $this->receivedAed / $this->bulkValueAed : null;
    }
}
