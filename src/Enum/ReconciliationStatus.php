<?php

namespace App\Enum;

enum ReconciliationStatus: string
{
    case MATCHED = 'matched';
    case INEXISTENT = 'inexistent';
    case REJECTED = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::MATCHED => '✅ Matched',
            self::INEXISTENT => '❓ Inexistent',
            self::REJECTED => '❌ Rejected',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::MATCHED => 'bg-success-300',
            self::INEXISTENT => 'bg-primary-200',
            self::REJECTED => 'bg-desctructive-300',
        };
    }
}