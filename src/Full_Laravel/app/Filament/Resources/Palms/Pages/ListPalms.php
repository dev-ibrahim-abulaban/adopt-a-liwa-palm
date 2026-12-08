<?php

namespace App\Filament\Resources\Palms\Pages;

use App\Filament\Resources\Palms\PalmResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPalms extends ListRecords
{
    protected static string $resource = PalmResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
