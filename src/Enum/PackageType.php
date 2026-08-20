<?php

namespace App\Enum;

enum PackageType: string
{
    case VOICE = 'voice';
    case DATA = 'data';
    case MIXED = 'mixed';

    public function label(): string
    {
        return match ($this) {
            self::VOICE => 'Voix uniquement',
            self::DATA => 'Données uniquement',
            self::MIXED => 'Mixte (voix + données)',
        };
    }
}
