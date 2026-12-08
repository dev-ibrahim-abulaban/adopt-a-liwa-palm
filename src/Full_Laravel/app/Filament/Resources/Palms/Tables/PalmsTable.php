<?php

namespace App\Filament\Resources\Palms\Tables;

use App\Enums\PalmStatus;
use App\Models\Palm;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PalmsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('number')
            ->columns([
                ImageColumn::make('photo_path')->label('')->disk('public')->square(),
                TextColumn::make('number')->label('#')->sortable(),
                TextColumn::make('variety_en')->label('Variety')->description(fn (Palm $record) => $record->variety_ar)->searchable(['variety_en', 'variety_ar']),
                TextColumn::make('keeper_name')->label('Keeper')->placeholder('Not chosen'),
                TextColumn::make('status')->badge()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(PalmStatus::class),
            ])
            ->recordActions([
                Action::make('page')->label('Page')->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Palm $record) => route('palms.show', ['locale' => 'en', 'palm' => $record]), shouldOpenInNewTab: true),
                EditAction::make(),
            ])
            ->headerActions([
                Action::make('qr')->label('Print QR codes')->icon(Heroicon::OutlinedQrCode)
                    ->url(fn () => route('admin.qr-sheet'), shouldOpenInNewTab: true),
            ]);
    }
}
