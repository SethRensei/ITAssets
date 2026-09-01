<?php

namespace App\Enum;

enum DeliveryMode : string
{
    case ON_SITE = 'ON_SITE';
    case SHIPPING = 'SHIPPING';

    public function label(): string
    {
        return match ($this) {
            self::ON_SITE => '🏢 Sur place',
            self::SHIPPING => '📦 Expédition',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::ON_SITE => 'primary-300',
            self::SHIPPING => 'success-700',
        };
    }
}
