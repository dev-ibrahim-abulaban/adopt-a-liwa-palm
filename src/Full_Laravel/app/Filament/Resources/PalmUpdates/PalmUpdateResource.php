<?php

namespace App\Filament\Resources\PalmUpdates;

use App\Enums\UserRole;
use App\Filament\Resources\PalmUpdates\Pages\CreatePalmUpdate;
use App\Filament\Resources\PalmUpdates\Pages\EditPalmUpdate;
use App\Filament\Resources\PalmUpdates\Pages\ListPalmUpdates;
use App\Filament\Resources\PalmUpdates\Schemas\PalmUpdateForm;
use App\Filament\Resources\PalmUpdates\Tables\PalmUpdatesTable;
use App\Models\PalmUpdate;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Keeper posts: a photo from the phone and a short note, shown on the palm page. */
class PalmUpdateResource extends Resource
{
    protected static ?string $model = PalmUpdate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCamera;

    protected static ?string $navigationLabel = 'Keeper updates';

    protected static ?string $modelLabel = 'update';

    protected static ?int $navigationSort = 2;

    /** A keeper edits only their own posts. */
    public static function canEdit(Model $record): bool
    {
        $user = auth()->user();

        return $user->hasRole(UserRole::Team, UserRole::Family) || $record->author_id === $user->id;
    }

    public static function canDelete(Model $record): bool
    {
        return static::canEdit($record);
    }

    public static function form(Schema $schema): Schema
    {
        return PalmUpdateForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PalmUpdatesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPalmUpdates::route('/'),
            'create' => CreatePalmUpdate::route('/create'),
            'edit' => EditPalmUpdate::route('/{record}/edit'),
        ];
    }
}
