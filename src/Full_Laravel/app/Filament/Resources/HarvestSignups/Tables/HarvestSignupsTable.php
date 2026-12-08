<?php

namespace App\Filament\Resources\HarvestSignups\Tables;

use Filament\Actions\DeleteAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class HarvestSignupsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Signed up')->since()->sortable(),
                TextColumn::make('name')->searchable(),
                TextColumn::make('phone')->copyable()->placeholder('—'),
                TextColumn::make('email')->copyable()->placeholder('—'),
                TextColumn::make('guests')->label('People')->summarize(Sum::make()->label('Total')),
                IconColumn::make('adoption_id')->label('Adopter')->boolean()->getStateUsing(fn ($record) => $record->adoption_id !== null),
            ])
            ->recordActions([DeleteAction::make()]);
    }
}
