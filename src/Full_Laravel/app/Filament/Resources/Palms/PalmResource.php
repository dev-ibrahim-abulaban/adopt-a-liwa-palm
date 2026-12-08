<?php

namespace App\Filament\Resources\Palms;

use App\Enums\UserRole;
use App\Filament\Concerns\LimitedToRoles;
use App\Filament\Resources\Palms\Pages\CreatePalm;
use App\Filament\Resources\Palms\Pages\EditPalm;
use App\Filament\Resources\Palms\Pages\ListPalms;
use App\Filament\Resources\Palms\Schemas\PalmForm;
use App\Filament\Resources\Palms\Tables\PalmsTable;
use App\Models\Palm;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class PalmResource extends Resource
{
    use LimitedToRoles;

    protected static ?string $model = Palm::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSun;

    protected static string|UnitEnum|null $navigationGroup = 'Farm';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'variety_en';

    protected static function allowedRoles(): array
    {
        return [UserRole::Team, UserRole::Family];
    }

    public static function form(Schema $schema): Schema
    {
        return PalmForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PalmsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPalms::route('/'),
            'create' => CreatePalm::route('/create'),
            'edit' => EditPalm::route('/{record}/edit'),
        ];
    }
}
