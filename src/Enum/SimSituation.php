<?php

namespace App\Enum;

enum SimSituation: string
{
    case ASSIGNED = 'assigned';
    case UNASSIGNED = 'unassigned';
    case UNASSIGNED_WITH_USAGE = 'unassigned_with_usage';
    case INACTIVE_WITH_USAGE = 'inactive_with_usage';
    case ASSIGNED_INACTIVE = 'assigned_inactive';
    case ACTIVE_WITHOUT_USAGE = 'active_without_usage';

    public function getLabel(): string
    {
        return match ($this) {
            self::ASSIGNED => 'Affectées',
            self::UNASSIGNED => 'Non assignées',
            self::UNASSIGNED_WITH_USAGE => 'Non assignées avec consommation',
            self::INACTIVE_WITH_USAGE => 'Inactives avec consommation',
            self::ASSIGNED_INACTIVE => 'Affectées inactives',
            self::ACTIVE_WITHOUT_USAGE => 'Actives sans consommation',
        };
    }

    public function getHint(): string
    {
        return match ($this) {
            self::ASSIGNED => 'affectation en cours',
            self::UNASSIGNED => 'aucune affectation en cours',
            self::UNASSIGNED_WITH_USAGE => 'facturées sans utilisateur',
            self::INACTIVE_WITH_USAGE => "facturées alors qu'inactives",
            self::ASSIGNED_INACTIVE => 'attribuées mais non activées',
            self::ACTIVE_WITHOUT_USAGE => 'aucune facturation sur la période',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::ASSIGNED => '#378ADD',
            self::UNASSIGNED => '#64748B',
            self::UNASSIGNED_WITH_USAGE => '#F59E0B',
            self::INACTIVE_WITH_USAGE => '#EF4444',
            self::ASSIGNED_INACTIVE => '#8B5CF6',
            self::ACTIVE_WITHOUT_USAGE => '#06B6D4',

            default => '#64748B',
        };
    }
}