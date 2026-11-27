<?php

namespace App\Service;

use App\Entity\{MonthlyUsage, SimCard};
use App\Repository\SimCardRepository;

/**
 * Explains why a phone number is not linked to a SIM yet, and proposes the SIM when exactly one
 * reconcilable (ATR) SIM matches.
 */
final class ReconciliationHintResolver
{
    public const SUGGESTION = 'suggestion';          // exactly one ATR SIM
    public const AMBIGUOUS = 'ambiguous';            // several ATR SIMs
    public const NOT_ATTRIBUTED = 'not_attributed';  // the number exists, but the SIM status is not ATR
    public const UNKNOWN = 'unknown';                // no such number in the park

    public function __construct(private SimCardRepository $simCardRepository)
    {
    }

     /**
     * @param iterable<MonthlyUsage> $usages
     *
     * @return array<int, array{type: string, sim: ?SimCard, count: int, exact: bool}> keyed by usage id
     */
    public function resolve(iterable $usages): array
    {
        $usages = is_array($usages) ? $usages : iterator_to_array($usages, false);
        $byPhone = $this->resolvePhones(array_map(fn(MonthlyUsage $u) => (string) $u->getPhoneNumber(), $usages));

        $hints = [];
        foreach ($usages as $usage) {
            $hints[$usage->getId()] = $byPhone[LineTypeResolverService::normalize($usage->getPhoneNumber())];
        }

        return $hints;
    }

    /**
     * @param iterable<MonthlyUsage> $usages
     *
     * @return array<int, array{type: string, sim: ?SimCard, count: int, exact: bool}> keyed by usage id
     */
    public function resolvePhones(iterable $phones): array
    {
        // One query for the whole page: SIMs indexed by full number and by their last 8 digits
        $byFull = [];
        $byTail = [];
        foreach ($this->simCardRepository->findAllWithStatus() as $sim) {
            $number = LineTypeResolverService::normalize($sim->getPhone());
            $byFull[$number][] = $sim;
            $byTail[substr($number, -8)][] = $sim;
        }

        $hints = [];
        foreach ($phones as $phone) {
            $number = LineTypeResolverService::normalize($phone);
            if (isset($hints[$number])) {
                continue;
            }

            // An identical number always wins over an approximate one
            $exact = $byFull[$number] ?? [];
            $candidates = $exact ?: ($byTail[substr($number, -8)] ?? []);
            $isExact = $exact !== [];

            $reconcilable = array_values(array_filter($candidates, fn(SimCard $s) => $s->isReconcilable()));
            $others = array_values(array_filter($candidates, fn(SimCard $s) => !$s->isReconcilable()));

            $hints[$number] = match (true) {
                count($reconcilable) === 1 => $this->hint(self::SUGGESTION, $reconcilable[0], 1, $isExact),
                count($reconcilable) > 1 => $this->hint(self::AMBIGUOUS, null, count($reconcilable), $isExact),
                $others !== [] => $this->hint(self::NOT_ATTRIBUTED, $others[0], count($others), $isExact),
                default => $this->hint(self::UNKNOWN, null, 0, false),
            };
        }

        return $hints;
    }

    private function hint(string $type, ?SimCard $sim, int $count, bool $exact): array
    {
        return ['type' => $type, 'sim' => $sim, 'count' => $count, 'exact' => $exact];
    }

    /** Last 9 digits, leading zero restored (Excel drops it on numeric cells). */
    private function normalize(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        return str_pad(substr($digits, -9), 9, '0', STR_PAD_LEFT);
    }
}