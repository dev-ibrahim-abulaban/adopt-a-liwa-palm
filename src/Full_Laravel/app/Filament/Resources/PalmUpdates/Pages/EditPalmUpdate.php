<?php

namespace App\Filament\Resources\PalmUpdates\Pages;

use App\Filament\Resources\PalmUpdates\PalmUpdateResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPalmUpdate extends EditRecord
{
    protected static string $resource = PalmUpdateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
