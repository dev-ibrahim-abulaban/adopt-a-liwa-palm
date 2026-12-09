<?php

namespace App\Actions;

use App\Models\PalmUpdate;
use App\Support\Photo;

/** Removes an update and its photo. */
class DeletePalmUpdate
{
    public function __invoke(PalmUpdate $update): void
    {
        Photo::delete($update->photo_path);
        $update->delete();
    }
}
