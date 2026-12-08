<?php

namespace App\Filament\Resources\Plans\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class PlansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name_en')->label('Plan')->description(fn ($record) => $record->name_ar)->searchable(),
                TextColumn::make('price_aed')->label('Price')->money('AED')->sortable(),
                TextColumn::make('dates_kg')->label('Dates')->suffix(' kg'),
                ToggleColumn::make('active'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
