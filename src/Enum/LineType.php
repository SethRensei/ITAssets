<?php
/** Typer le numéro selon la plage (PABX/Mobile) de configuration dans services.yaml section parameters */
namespace App\Enum;

enum LineType: string
{
    case MOBILE = 'mobile';
    case PABX = 'pabx'; // lignes fixes

    public function getLabel(): string
    {
        return match ($this) {
            self::MOBILE => 'Cellulaires',
            self::PABX => 'PABX',
        };
    }
}