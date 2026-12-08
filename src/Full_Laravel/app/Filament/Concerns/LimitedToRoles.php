<?php

namespace App\Filament\Concerns;

use App\Enums\UserRole;

/**
 * Keepers only post updates. The family and the team manage everything else;
 * the farm settings and accounts are for the team.
 */
trait LimitedToRoles
{
    /** @return array<UserRole> */
    abstract protected static function allowedRoles(): array;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->hasRole(...static::allowedRoles());
    }
}
