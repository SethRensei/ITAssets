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
            self::VOICE => 'Voice only',
            self::DATA => 'Data only',
            self::MIXED => 'Mixed (voice + data)',
        };
    }
}
