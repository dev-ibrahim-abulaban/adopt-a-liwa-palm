<?php

namespace App\Filament\Resources\Adoptions\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** Only contact details can be corrected here. Payment changes go through the table actions. */
class AdoptionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Visitor')->columns(2)->schema([
                TextInput::make('visitor_name')->label('Name')->required()->maxLength(120),
                TextInput::make('gift_for')->label('Gift for')->maxLength(120),
                TextInput::make('visitor_phone')->label('Phone')->tel()->maxLength(40)->requiredWithout('visitor_email'),
                TextInput::make('visitor_email')->label('Email')->email()->maxLength(200)->requiredWithout('visitor_phone'),
            ]),
        ]);
    }
}
