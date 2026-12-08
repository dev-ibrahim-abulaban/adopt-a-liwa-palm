<?php

namespace App\Filament\Resources\Adoptions;

use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Filament\Concerns\LimitedToRoles;
use App\Filament\Resources\Adoptions\Pages\EditAdoption;
use App\Filament\Resources\Adoptions\Pages\ListAdoptions;
use App\Filament\Resources\Adoptions\Schemas\AdoptionForm;
use App\Filament\Resources\Adoptions\Tables\AdoptionsTable;
use App\Models\Adoption;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/** Visitor requests. Visitors create them on the site, never here. */
class AdoptionResource extends Resource
{
    use LimitedToRoles;

    protected static ?string $model = Adoption::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static ?string $navigationLabel = 'Adoption requests';

    protected static ?int $navigationSort = 1;

    protected static function allowedRoles(): array
    {
        return [UserRole::Team, UserRole::Family];
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = Adoption::where('payment_status', PaymentStatus::Pending)->count();

        return $pending ? (string) $pending : null;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return AdoptionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AdoptionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAdoptions::route('/'),
            'edit' => EditAdoption::route('/{record}/edit'),
        ];
    }
}
