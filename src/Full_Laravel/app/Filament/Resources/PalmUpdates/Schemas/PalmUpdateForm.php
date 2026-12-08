<?php

namespace App\Filament\Resources\PalmUpdates\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PalmUpdateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                Select::make('palm_id')->label('Palm')
                    ->relationship('palm', 'variety_en', fn ($query) => $query->orderBy('number'))
                    ->getOptionLabelFromRecordUsing(fn ($record) => '#'.$record->number.' '.$record->variety_en.' · '.$record->variety_ar)
                    ->placeholder('The whole farm')
                    ->helperText('Leave empty for an update about the whole farm.'),
                // Shrunk on the phone before upload, so it works on weak signal at the farm.
                FileUpload::make('photo_path')->label('Photo')
                    ->image()->disk('public')->directory('updates')->visibility('public')
                    ->automaticallyResizeImagesMode('contain')
                    ->automaticallyResizeImagesToWidth('1600')
                    ->automaticallyResizeImagesToHeight('1600')
                    ->extraInputAttributes(['capture' => 'environment'])
                    ->maxSize(8192),
                Textarea::make('text_ar')->label('Note (Arabic)')->rows(3)->extraInputAttributes(['dir' => 'rtl']),
                Textarea::make('text_en')->label('Note (English)')->rows(3)
                    ->helperText('Write in either language, or both. Pages fall back to English when Arabic is empty.'),
            ]),
        ]);
    }
}
