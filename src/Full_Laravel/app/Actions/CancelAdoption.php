<?php

namespace App\Actions;

use App\Enums\PalmStatus;
use App\Enums\PaymentStatus;
use App\Models\Adoption;
use Illuminate\Support\Facades\DB;

/** Cancels a request and frees the palm for other visitors. */
class CancelAdoption
{
    public function __invoke(Adoption $adoption): void
    {
        DB::transaction(function () use ($adoption) {
            $adoption->update(['payment_status' => PaymentStatus::Cancelled]);

            $stillHeld = $adoption->palm->adoptions()
                ->whereKeyNot($adoption->id)
                ->where('payment_status', '!=', PaymentStatus::Cancelled)
                ->exists();

            if (! $stillHeld) {
                $adoption->palm()->update(['status' => PalmStatus::Available]);
            }
        });
    }
}
