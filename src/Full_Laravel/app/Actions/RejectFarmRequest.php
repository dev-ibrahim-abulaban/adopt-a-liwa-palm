<?php

namespace App\Actions;

use App\Models\FarmRequest;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/** The super admin turns down a claim, with the reason the owner will read. */
class RejectFarmRequest
{
    public function __invoke(FarmRequest $request, User $by, string $reason): void
    {
        if (! $request->isPending()) {
            throw ValidationException::withMessages(['request' => __('site.register.already_reviewed')]);
        }

        $request->update([
            'status' => FarmRequest::REJECTED,
            'reject_reason' => $reason,
            'reviewed_by' => $by->id,
            'reviewed_at' => now(),
        ]);
    }
}
