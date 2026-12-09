<?php

namespace App\Actions;

use App\Models\Farm;
use Illuminate\Support\Str;

/** Creates or changes a farm's details from the dashboard. */
class SaveFarm
{
    /** @param array<string, mixed> $data */
    public function __invoke(Farm $farm, array $data): Farm
    {
        $data['slug'] = ($data['slug'] ?? null) ?: Str::slug($data['name_en']).'-'.Str::lower(Str::random(4));
        if (array_key_exists('is_sample', $data)) {
            $data['is_sample'] = (bool) $data['is_sample'];
        }
        $farm->fill($data)->save();

        return $farm;
    }
}
