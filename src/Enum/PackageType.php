<?php

namespace App\Enum;

enum PackageType: string
{
    case VOICE = 'voice';
    case DATA = 'data';
    case MIXTE = 'voice_and_data';

    public function label(): string
    {
        return match ($this) {
            self::VOICE => 'Voix uniquement',
            self::DATA => 'Données uniquement',
            self::MIXTE => 'Voix et données',
        };
    }
}
