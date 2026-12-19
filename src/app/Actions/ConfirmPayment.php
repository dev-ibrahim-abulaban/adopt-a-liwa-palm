<?php

namespace App\Actions;

use App\Enums\PalmStatus;
use App\Enums\PaymentStatus;
use App\Models\Adoption;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** The family confirms it received the money. The palm becomes adopted. */
class ConfirmPayment
{
    public function __invoke(Adoption $adoption, float|string $amountAed, User $by): void
    {
        DB::transaction(function () use ($adoption, $amountAed, $by) {
            $adoption->update([
                'payment_status' => PaymentStatus::Confirmed,
                'amount_aed' => $amountAed,
                'confirmed_at' => now(),
                'confirmed_by' => $by->id,
            ]);
            $adoption->palm()->update(['status' => PalmStatus::Adopted]);
        });
    }
}
