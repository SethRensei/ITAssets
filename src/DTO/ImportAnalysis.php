<?php

namespace App\DTO;

final class ImportAnalysis
{
    /**
     * @param array<string, ImportedUsageLine[]> $groups 
     * key "phoneNumber|Y-m" => occurrences 
     */
    public function __construct(public readonly array $groups ) { }

    /** @return \DateTimeImmutable[] périodes distinctes, de la plus ancienne à la plus récente */
    public function periods(): array
    {
        $periods = [];
        foreach ($this->groups as $occurrences) {
            $p = $occurrences[0]->billingPeriod;
            $periods[$p->format('Y-m')] = $p;
        }
        ksort($periods);

        return array_values($periods);
    }

    public function hasDuplicates(): bool
    {
        foreach ($this->groups as $occurrences) {
            if (count($occurrences) > 1) {
                return true;
            }
        }
        return false;
    }

    public function summarizeDuplicates(): array
    {
        $summary = [];

        foreach ($this->groups as  $key => $occurrences) {

            if (count($occurrences) < 2) {
                continue;
            }
            $first = $occurrences[0];
            $totals = array_map(fn(ImportedUsageLine $line) => round( $line->getTotalCost(), 2 ), $occurrences );
            $identical = count(array_unique($totals)) === 1;

            $summary[] = ['key' => $key,
                'phoneNumber' => (string) $first->phoneNumber, 
                'period' => $first->billingPeriod->format('m/Y'),
                'occurrences' => array_map(
                    fn(ImportedUsageLine $line) => [
                        'sheet' => $line->sheet,
                        'offerName' => $line->offerName,
                        'totalCost' => $line->getTotalCost(),
                    ], $occurrences ),
                'identical' => $identical,
                'cumulativeTotal' => array_sum($totals),
                'suggestion' => $identical ? 'ignore' : 'merge',  //Cumuler
            ];
        }

        return $summary;
    }

}
