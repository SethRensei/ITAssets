<?php

namespace App\DTO;

final class ImportedUsageLine
{
    public function __construct(
        public readonly string $phoneNumber,
        public readonly float $bundleCost,
        public readonly float $extraCost,
        public readonly \DateTimeImmutable $billingPeriod,
        public readonly ?string $offerName = null,
        public readonly ?string $sheet = null,
        public readonly float $discount = 0.0,
        
    ) {}

    public function getTotalCost(): float
    {
        return $this->bundleCost + $this->extraCost - $this->discount;
    }

}