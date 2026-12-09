<?php

namespace App\Actions;

use App\Models\HarvestSignup;

/** Removes a harvest sign-up (a duplicate or someone who cannot come). */
class DeleteHarvestSignup
{
    public function __invoke(HarvestSignup $signup): void
    {
        $signup->delete();
    }
}
