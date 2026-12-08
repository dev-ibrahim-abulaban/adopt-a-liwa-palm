<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PaymentMethod: string implements HasLabel
{
    case Link = 'link';
    case Cash = 'cash';

    public function getLabel(): string
    {
        return __('site.payment_method.'.$this->value);
    }
}
