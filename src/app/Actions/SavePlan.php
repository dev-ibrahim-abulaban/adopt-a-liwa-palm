<?php

namespace App\Actions;

use App\Models\Plan;

/** Creates or changes an adoption plan, or turns it on or off. */
class SavePlan
{
    /** @param array<string, mixed> $data */
    public function __invoke(Plan $plan, array $data): Plan
    {
        if (array_key_exists('active', $data)) {
            $data['active'] = (bool) $data['active'];
        }
        $plan->fill($data)->save();

        return $plan;
    }
}
