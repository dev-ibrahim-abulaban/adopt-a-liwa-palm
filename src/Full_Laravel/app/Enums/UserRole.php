<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum UserRole: string implements HasLabel
{
    case Team = 'team';
    case Family = 'family';
    case Keeper = 'keeper';

    public function getLabel(): string
    {
        return __('admin.roles.'.$this->value);
    }
}
