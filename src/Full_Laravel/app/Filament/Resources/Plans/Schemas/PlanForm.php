<?php

namespace App\Filament\Resources\Plans\Schemas;

use App\Models\Farm;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PlanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                Select::make('farm_id')->relationship('farm', 'name_en')->required()->default(fn () => Farm::query()->value('id')),
                Toggle::make('active')->helperText('Only active plans show on palm pages.')->default(true)->inline(false),
                TextInput::make('name_en')->label('Name (English)')->required()->maxLength(255),
                TextInput::make('name_ar')->label('Name (Arabic)')->required()->maxLength(255)->extraInputAttributes(['dir' => 'rtl']),
                Textarea::make('description_en')->label('Description (English)')->rows(2),
                Textarea::make('description_ar')->label('Description (Arabic)')->rows(2)->extraInputAttributes(['dir' => 'rtl']),
                TextInput::make('price_aed')->label('Price')->prefix('AED')->numeric()->minValue(1)->required(),
                TextInput::make('dates_kg')->label('Dates the visitor receives')->suffix('kg')->numeric()->minValue(0.1)
                    ->helperText('Used to compare income with the bulk price of the same dates.'),
            ]),
        ]);
    }
}
