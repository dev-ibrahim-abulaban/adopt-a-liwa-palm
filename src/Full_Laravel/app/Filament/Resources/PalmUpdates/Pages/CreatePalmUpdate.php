<?php

namespace App\Filament\Resources\PalmUpdates\Pages;

use App\Filament\Resources\PalmUpdates\PalmUpdateResource;
use App\Models\Farm;
use App\Models\Palm;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreatePalmUpdate extends CreateRecord
{
    protected static string $resource = PalmUpdateResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (blank($data['photo_path'] ?? null) && blank($data['text_en'] ?? null) && blank($data['text_ar'] ?? null)) {
            throw ValidationException::withMessages(['data.text_ar' => 'Add a photo or a note.']);
        }

        $data['author_id'] = auth()->id();
        $data['farm_id'] = isset($data['palm_id'])
            ? Palm::whereKey($data['palm_id'])->value('farm_id')
            : Farm::query()->value('id');

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
