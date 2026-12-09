<?php

namespace App\Actions;

use App\Models\Palm;
use App\Support\Photo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Creates or changes a palm's details and photo. Its status is not set
 * here: requests, payments and ChangePalmStatus change it.
 */
class SavePalm
{
    /** @param array<string, mixed> $data */
    public function __invoke(Palm $palm, array $data, ?UploadedFile $photo = null, bool $removePhoto = false): Palm
    {
        $taken = Palm::where('farm_id', $data['farm_id'])->where('number', $data['number'])
            ->when($palm->exists, fn ($q) => $q->whereKeyNot($palm->id))->exists();
        if ($taken) {
            throw ValidationException::withMessages(['number' => __('site.manage.palms.number_taken')]);
        }

        $data['slug'] = ($data['slug'] ?? null) ?: Str::slug($data['variety_en'].'-'.$data['number']).'-'.Str::lower(Str::random(4));
        unset($data['status'], $data['photo'], $data['remove_photo']);

        if ($photo || $removePhoto) {
            Photo::delete($palm->photo_path);
            $data['photo_path'] = $photo ? Photo::store($photo, 'palms') : null;
        }
        $palm->fill($data)->save();

        return $palm;
    }
}
