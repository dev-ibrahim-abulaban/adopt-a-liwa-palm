<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * team: the super admin, sees everything.
 * family: a farm owner, sees and runs their own farm.
 * keeper: posts photo updates (admin panel only).
 * adopter: follows the palms they adopted and talks with the farm.
 */
enum UserRole: string implements HasLabel
{
    case Team = 'team';
    case Family = 'family';
    case Keeper = 'keeper';
    case Adopter = 'adopter';

    public function getLabel(): string
    {
        return __('site.roles.'.$this->value);
    }

    /** Only the farm side uses the Filament admin panel. */
    public function usesAdminPanel(): bool
    {
        return $this !== self::Adopter;
    }
}
