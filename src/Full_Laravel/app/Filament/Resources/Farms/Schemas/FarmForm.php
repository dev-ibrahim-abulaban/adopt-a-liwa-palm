<?php

namespace App\Filament\Resources\Farms\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class FarmForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Farm')->columns(2)->schema([
                TextInput::make('name_en')->label('Name (English)')->required()->maxLength(255),
                TextInput::make('name_ar')->label('Name (Arabic)')->required()->maxLength(255)->extraInputAttributes(['dir' => 'rtl']),
                Textarea::make('story_en')->label('Story (English)')->rows(4),
                Textarea::make('story_ar')->label('Story (Arabic)')->rows(4)->extraInputAttributes(['dir' => 'rtl']),
                TextInput::make('location')->maxLength(255),
                TextInput::make('slug')->required()->unique(ignoreRecord: true)->alphaDash()->maxLength(255),
            ]),
            Section::make('Payment')->schema([
                TextInput::make('payment_link')
                    ->label("The family's own payment link")
                    ->helperText('Visitors who choose to pay online are sent here. The team never handles money.')
                    ->url()->maxLength(255),
                Toggle::make('is_sample')
                    ->label('Sample content')
                    ->helperText('Shows a "Sample" label on every page. Turn it off only when the real palms, photos and story are in.'),
            ]),
        ]);
    }
}
