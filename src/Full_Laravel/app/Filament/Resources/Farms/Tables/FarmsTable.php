<?php

namespace App\Filament\Resources\Farms\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class FarmsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name_en')->label('Name')->searchable(),
                TextColumn::make('location'),
                TextColumn::make('palms_count')->counts('palms')->label('Palms'),
                IconColumn::make('payment_link')->label('Payment link')->boolean()->getStateUsing(fn ($record) => filled($record->payment_link)),
                IconColumn::make('is_sample')->label('Sample')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }
}
