<?php

namespace App\Filament\Resources\HarvestSignups;

use App\Enums\UserRole;
use App\Filament\Concerns\LimitedToRoles;
use App\Filament\Resources\HarvestSignups\Pages\ListHarvestSignups;
use App\Filament\Resources\HarvestSignups\Tables\HarvestSignupsTable;
use App\Models\HarvestSignup;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class HarvestSignupResource extends Resource
{
    use LimitedToRoles;

    protected static ?string $model = HarvestSignup::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'July harvest sign-ups';

    protected static ?int $navigationSort = 3;

    protected static function allowedRoles(): array
    {
        return [UserRole::Team, UserRole::Family];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return HarvestSignupsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHarvestSignups::route('/'),
        ];
    }
}
