<?php

namespace App\Filament\Resources\Palms\Pages;

use App\Filament\Resources\Palms\PalmResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPalm extends EditRecord
{
    protected static string $resource = PalmResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
