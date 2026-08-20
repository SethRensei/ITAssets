<?php

namespace App\Enum;

enum SimStatutEnum: string
{
    case ACTIVE = 'active';
    case INACTIVE = 'inactive';
    case SUSPENDED = 'suspended';
    case LOST = 'lost';
    case TERMINATED = 'terminated';

    // Méthode pour afficher des labels propres dans les formulaires
    public function getLabel(): string
    {
        return match ($this) {
            self::ACTIVE => 'Active',
            self::INACTIVE => 'Inactive',
            self::SUSPENDED => 'Suspended',
            self::LOST => 'Lost',
            self::TERMINATED => 'Terminated',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::ACTIVE => 'success',
            self::INACTIVE => 'secondary',
            self::SUSPENDED => 'warning',
            self::LOST => 'danger',
            self::TERMINATED => 'dark',
        };
    }

    /**
     * Statuts pour lesquels une SIM peut être proposée à l'affectation.
     */

    public static function statutsAffectables(): array
    {

        return [
            self::ACTIVE,
            self::INACTIVE
        ];
    }

    public function estAffectable(): bool
    {

        return in_array($this, self::statutsAffectables(), true);
    }
}
