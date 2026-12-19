<?php

namespace App\Actions;

use App\Models\Farm;
use App\Models\PalmUpdate;
use App\Models\User;
use App\Support\Photo;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * A keeper's (or the farm's) photo and note, about one palm or the whole
 * farm. Needs a photo or a note.
 */
class SavePalmUpdate
{
    /** @param array{farm_id: int, palm_number: ?int, text_en: ?string, text_ar: ?string} $data */
    public function __invoke(PalmUpdate $update, User $author, array $data, ?UploadedFile $photo = null): PalmUpdate
    {
        $farm = Farm::findOrFail($data['farm_id']);
        $palm = null;
        if (filled($data['palm_number'] ?? null)) {
            $palm = $farm->palms()->where('number', $data['palm_number'])->first();
            if (! $palm) {
                throw ValidationException::withMessages(['palm_number' => __('site.manage.updates.palm_not_found')]);
            }
        }
        if (! $photo && ! $update->photo_path && blank($data['text_en'] ?? null) && blank($data['text_ar'] ?? null)) {
            throw ValidationException::withMessages(['text_ar' => __('site.manage.updates.empty')]);
        }

        if ($photo) {
            Photo::delete($update->photo_path);
            $update->photo_path = Photo::store($photo, 'updates');
        }
        $update->fill([
            'farm_id' => $farm->id,
            'palm_id' => $palm?->id,
            'text_en' => $data['text_en'] ?? null,
            'text_ar' => $data['text_ar'] ?? null,
        ]);
        if (! $update->exists) {
            $update->author_id = $author->id;
        }
        $update->save();

        return $update;
    }
}
