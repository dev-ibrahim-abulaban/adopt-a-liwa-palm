<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PalmStatus: string implements HasColor, HasLabel
{
    case Available = 'available';
    case Reserved = 'reserved';
    case Adopted = 'adopted';
    case Harvest = 'harvest';

    public function getLabel(): string
    {
        return __('site.status.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Available => 'warning',
            self::Reserved => 'gray',
            self::Adopted => 'success',
            self::Harvest => 'danger',
        };
    }

    /** The colour of the palm on the map and in badges. */
    public function hex(): string
    {
        return match ($this) {
            self::Available => '#E0A526',
            self::Reserved => '#B9B1A0',
            self::Adopted => '#2F7D4F',
            self::Harvest => '#A8432A',
        };
    }

    /** Has a family: adopted, or adopted and now at harvest time. */
    public function isTaken(): bool
    {
        return $this === self::Adopted || $this === self::Harvest;
    }
}
