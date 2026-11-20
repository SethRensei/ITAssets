<?php

namespace App\DTO;

final class ImportAnalysis
{
    /**
     * @param array<string, ImportedUsageLine[]> $groups 
     * key "phoneNumber|Y-m" => occurrences 
     */
    public function __construct(public readonly array $groups ) { }

    /** @return array<string, ImportedUsageLine[]> groups that appear more than once in the file */
    public function duplicateGroups(): array
    {
        return array_filter($this->groups, fn(array $occurrences) => count($occurrences) > 1);
    }

    public function hasDuplicates(): bool
    {
        return $this->duplicateGroups() !== [];
    }

    // public function hasDuplicates(): bool
    // {
    //     foreach ($this->groups as $occurrences) {
    //         if (count($occurrences) > 1) {
    //             return true;
    //         }
    //     }
    //     return false;
    // }

    /** @return \DateTimeImmutable[] périodes distinctes, de la plus ancienne à la plus récente */
    public function periods(): array
    {
        $periods = [];
        foreach ($this->groups as $occurrences) {
            $period = $occurrences[0]->billingPeriod;
            $periods[$period->format('Y-m')] = $period;
        }
        ksort($periods);

        return array_values($periods);
    }

    /** Plain arrays: safe to store in the session and to display in Twig. */
    public function summarizeDuplicates(): array
    {
        $summary = [];

        foreach ($this->duplicateGroups() as $key => $occurrences) {
            $totals = array_map(fn(ImportedUsageLine $l) => round($l->getTotalCost(), 2), $occurrences);
            $identical = count(array_unique($totals)) === 1;

            $summary[] = [
                'key' => (string) $key,
                'phoneNumber' => $occurrences[0]->phoneNumber,
                'billingPeriod' => $occurrences[0]->billingPeriod->format('m/Y'),
                'occurrences' => array_map(fn(ImportedUsageLine $l) => [
                    'sheet' => $l->sheet,
                    'offerName' => $l->offerName,
                    'totalCost' => $l->getTotalCost(),
                ], $occurrences),
                'identical' => $identical,
                'cumulativeTotal' => array_sum($totals),
                'suggestion' => $identical ? 'ignore' : 'merge',
            ];
        }

        return $summary;
    }
    

    // public function summarizeDuplicates(): array
    // {
    //     $summary = [];

    //     foreach ($this->groups as  $key => $occurrences) {

    //         if (count($occurrences) < 2) {
    //             continue;
    //         }
    //         $first = $occurrences[0];
    //         $totals = array_map(fn(ImportedUsageLine $line) => round( $line->getTotalCost(), 2 ), $occurrences );
    //         $identical = count(array_unique($totals)) === 1;

    //         $summary[] = ['key' => $key,
    //             'phoneNumber' => (string) $first->phoneNumber, 
    //             'period' => $first->billingPeriod->format('m/Y'),
    //             'occurrences' => array_map(
    //                 fn(ImportedUsageLine $line) => [
    //                     'sheet' => $line->sheet,
    //                     'offerName' => $line->offerName,
    //                     'totalCost' => $line->getTotalCost(),
    //                 ], $occurrences ),
    //             'identical' => $identical,
    //             'cumulativeTotal' => array_sum($totals),
    //             'suggestion' => $identical ? 'ignore' : 'merge',  //Cumuler
    //         ];
    //     }

    //     return $summary;
    // }

}
