<?php

namespace App\Enum;

enum PaymentMode: string
{
    case PREPAID = 'prepaid';
    case POSTPAID = 'postpaid';

    public function label(): string
    {
        return match ($this) {
            self::PREPAID => 'Prepaid',
            self::POSTPAID => 'Postpaid',
        };
    }
}
