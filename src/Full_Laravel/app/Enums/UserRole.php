<?php

namespace App\Enums;

/**
 * team: the super admin, sees everything.
 * family: a farm owner, sees and runs their own farm.
 * keeper: posts photo and note updates from the dashboard, nothing else.
 * adopter: follows the palms they adopted and talks with the farm.
 */
enum UserRole: string
{
    case Team = 'team';
    case Family = 'family';
    case Keeper = 'keeper';
    case Adopter = 'adopter';

    public function getLabel(): string
    {
        return __('site.roles.'.$this->value);
    }
}
