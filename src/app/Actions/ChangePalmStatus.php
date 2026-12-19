<?php

namespace App\Actions;

use App\Enums\PalmStatus;
use App\Models\Message;
use App\Models\Palm;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The farm owner moves a palm through the season, for example to harvest
 * time. The adopter sees the change in their chat with the farm.
 */
class ChangePalmStatus
{
    public function __invoke(Palm $palm, PalmStatus $status, User $by): void
    {
        if ($palm->status === $status) {
            return;
        }

        if (! in_array($status, $palm->allowedStatuses(), true)) {
            throw ValidationException::withMessages(['status' => __('site.dash.status_not_allowed')]);
        }

        DB::transaction(function () use ($palm, $status, $by) {
            $palm->update(['status' => $status]);

            $adopterId = $palm->activeAdoption?->adopter_id;
            if ($adopterId) {
                Message::create([
                    'farm_id' => $palm->farm_id,
                    'adopter_id' => $adopterId,
                    'sender_id' => $by->id,
                    'palm_id' => $palm->id,
                    'kind' => Message::KIND_STATUS,
                    'body' => $status->value,
                ]);
            }
        });
    }
}
