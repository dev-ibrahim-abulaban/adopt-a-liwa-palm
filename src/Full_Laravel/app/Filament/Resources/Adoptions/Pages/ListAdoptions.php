<?php

namespace App\Filament\Resources\Adoptions\Pages;

use App\Filament\Resources\Adoptions\AdoptionResource;
use Filament\Resources\Pages\ListRecords;

class ListAdoptions extends ListRecords
{
    protected static string $resource = AdoptionResource::class;
}
