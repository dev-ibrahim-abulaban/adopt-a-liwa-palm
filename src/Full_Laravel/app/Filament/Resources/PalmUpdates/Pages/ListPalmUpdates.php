<?php

namespace App\Filament\Resources\PalmUpdates\Pages;

use App\Filament\Resources\PalmUpdates\PalmUpdateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPalmUpdates extends ListRecords
{
    protected static string $resource = PalmUpdateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
