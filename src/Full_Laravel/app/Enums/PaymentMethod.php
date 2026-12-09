<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Link = 'link';
    case Cash = 'cash';

    public function getLabel(): string
    {
        return __('site.payment_method.'.$this->value);
    }
}
