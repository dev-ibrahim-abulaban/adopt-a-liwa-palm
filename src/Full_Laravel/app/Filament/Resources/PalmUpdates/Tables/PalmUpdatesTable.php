<?php

namespace App\Filament\Resources\PalmUpdates\Tables;

use App\Enums\PaymentStatus;
use App\Models\Adoption;
use App\Models\PalmUpdate;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PalmUpdatesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('photo_path')->label('')->disk('public')->square(),
                TextColumn::make('created_at')->label('Posted')->since()->sortable(),
                TextColumn::make('palm.variety_en')->label('Palm')->placeholder('Whole farm')
                    ->formatStateUsing(fn ($state, PalmUpdate $record) => '#'.$record->palm->number.' '.$state),
                TextColumn::make('text')->label('Note')->limit(60)
                    ->getStateUsing(fn (PalmUpdate $record) => $record->text_ar ?: $record->text_en),
                TextColumn::make('author.name')->label('By')->placeholder('—'),
            ])
            ->recordActions([
                Action::make('send')->label('Send to adopters')->icon(Heroicon::OutlinedPaperAirplane)->color('success')
                    ->modalHeading('Send this update on WhatsApp')
                    ->modalDescription('Each link opens WhatsApp with a ready message. Press send in WhatsApp for each adopter.')
                    ->modalContent(fn (PalmUpdate $record) => view('filament.send-update', [
                        'adoptions' => Adoption::query()
                            ->where('payment_status', PaymentStatus::Confirmed)
                            ->whereNotNull('visitor_phone')
                            ->when($record->palm_id, fn ($q) => $q->where('palm_id', $record->palm_id))
                            ->with('palm')->get(),
                        'update' => $record,
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Done'),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
