<?php

namespace App\DTO;

final class ImportedUsageLine
{
    public function __construct(
        public readonly string $phoneNumber,
        public readonly float $bundleCost,
        public readonly float $extraCost,
        public readonly ?string $offerName = null,
    ) {
    }

    public function getTotalCost(): float
    {
        return $this->bundleCost + $this->extraCost;
    }

}