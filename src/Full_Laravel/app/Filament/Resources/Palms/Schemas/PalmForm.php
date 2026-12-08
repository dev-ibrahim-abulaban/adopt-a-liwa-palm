<?php

namespace App\Filament\Resources\Palms\Schemas;

use App\Enums\PalmStatus;
use App\Models\Farm;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PalmForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Palm')->columns(2)->schema([
                Select::make('farm_id')->relationship('farm', 'name_en')->required()->default(fn () => Farm::query()->value('id')),
                TextInput::make('number')->numeric()->minValue(1)->required(),
                TextInput::make('variety_en')->label('Variety (English)')->required()->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, $get, $set) => $get('slug') ? null : $set('slug', Str::slug($state.'-'.$get('number')))),
                TextInput::make('variety_ar')->label('Variety (Arabic)')->required()->maxLength(255)->extraInputAttributes(['dir' => 'rtl']),
                Textarea::make('story_en')->label('Story (English)')->rows(3),
                Textarea::make('story_ar')->label('Story (Arabic)')->rows(3)->extraInputAttributes(['dir' => 'rtl']),
                TextInput::make('age_years')->label('Age (years)')->numeric()->minValue(0),
                TextInput::make('keeper_name')->label('Palm keeper')->maxLength(255),
                TextInput::make('slug')->label('Link name')->helperText('Used in the palm page link and its QR code.')
                    ->required()->alphaDash()->unique(ignoreRecord: true)->maxLength(255),
                Select::make('status')->options(PalmStatus::class)->required()->default(PalmStatus::Available)
                    ->helperText('Requests and payment confirmations change this for you.'),
            ]),
            Section::make('Photo')->schema([
                FileUpload::make('photo_path')->label('Photo')
                    ->image()->disk('public')->directory('palms')->visibility('public')
                    ->automaticallyResizeImagesMode('contain')
                    ->automaticallyResizeImagesToWidth('1600')
                    ->automaticallyResizeImagesToHeight('1600')
                    ->maxSize(8192),
            ]),
        ]);
    }
}
