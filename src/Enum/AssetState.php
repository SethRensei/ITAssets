<?php

namespace App\Enum;

enum AssetState: string
{
    case NEW = 'NEW';
    case USED = 'USED';
    case DAMAGED = 'DAMAGED';
    case DEFECTIVE = 'DEFECTIVE';
    case OUT_OF_SERVICE = 'OUT_OF_SERVICE';

    public function label(): string
    {
        return match ($this) {
            self::NEW => '✨ Neuf',
            self::USED => '🔄 Usagé',
            self::DAMAGED => '⚠️ Endommagé',
            self::DEFECTIVE => '⚙️ Défectueux',
            self::OUT_OF_SERVICE => '❌ HS',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::NEW => 'success-700',      // Vert pour ce qui est neuf
            self::USED => 'primary-300',     // Bleu/Neutre pour l'occasion
            self::DAMAGED => 'warning-500',   // Orange pour le physique abîmé
            self::DEFECTIVE => 'destructive-400',  // Rouge clair pour le panne technique
            self::OUT_OF_SERVICE => 'destructive-700', // Rouge foncé pour le HS complet
        };
    }
}
