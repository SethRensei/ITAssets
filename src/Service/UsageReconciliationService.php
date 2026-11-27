<?php

namespace App\Service;

use App\Entity\SimCard;
use App\Enum\ReconciliationStatus;
use App\Repository\MonthlyUsageRepository;
use Doctrine\ORM\EntityManagerInterface;
class UsageReconciliationService
{
    public function __construct(
        private EntityManagerInterface $em,
        private MonthlyUsageRepository $usages,
    ) {
    }

    /**
     * @param iterable<SimCard> $sims already persisted SIMs (they need an id)
     *
     * @return array{linked: int, not_attributed: int, ambiguous: int, conflicts: int, messages: string[]}
     */
    public function reconcileSims(iterable $sims, bool $flush = true): array
    {
        $result = ['linked' => 0, 'not_attributed' => 0, 'ambiguous' => 0, 'conflicts' => 0, 'messages' => []];

        // 1. SIMs grouped by normalized number (two SIMs can share one)
        $byPhone = [];
        foreach ($sims as $sim) {
            $byPhone[LineTypeResolverService::normalize($sim->getPhone())][spl_object_id($sim)] = $sim;
        }
        if ($byPhone === []) {
            return $result;
        }

        // 2. Unmatched usages of these numbers, in one go
        $inexistent = $this->usages->findInexistentByPhones(array_map('strval', array_keys($byPhone)));
        if ($inexistent === []) {
            return $result;
        }

        // 3. One reconcilable SIM per number, otherwise the reason why not
        $resolved = [];
        foreach ($byPhone as $phone => $candidates) {
            $reconcilable = array_values(array_filter($candidates, fn(SimCard $s) => $s->isReconcilable()));

            $resolved[(string) $phone] = match (count($reconcilable)) {
                0 => ['sim' => null, 'reason' => 'not_attributed'],
                1 => ['sim' => $reconcilable[0], 'reason' => null],
                default => ['sim' => null, 'reason' => 'ambiguous'],
            };
        }

        $simIds = [];
        foreach ($resolved as $info) {
            if ($info['sim']?->getId() !== null) {
                $simIds[] = $info['sim']->getId();
            }
        }
        $used = $this->usages->findUsedSimPeriods($simIds);

        // 4. Linking
        foreach ($inexistent as $usage) {
            $info = $resolved[LineTypeResolverService::normalize($usage->getPhoneNumber())] ?? null;
            if ($info === null) {
                continue;
            }

            if ($info['sim'] === null) {
                $result[$info['reason']]++;
                continue;
            }

            $sim = $info['sim'];
            $key = $sim->getId() . '|' . $usage->getBillingPeriod()->format('Y-m');

            if (isset($used[$key])) {
                $result['conflicts']++;
                $result['messages'][] = sprintf(
                    'SIM %s : une consommation de %s est déjà rapprochée, la ligne reste à traiter.',
                    $sim->getPhone(),
                    $usage->getBillingPeriod()->format('m/Y')
                );
                continue;
            }

            $usage->setSimCard($sim);
            $usage->setReconciliationStatus(ReconciliationStatus::MATCHED);
            $used[$key] = true;   // also protects against two lines for the same month inside this batch
            $result['linked']++;
        }

        if ($flush && $result['linked'] > 0) {
            $this->em->flush();
        }

        return $result;
    }

    /**
     * Flash messages for a result, shared by every caller.
     *
     * @return array<array{0: string, 1: string}> pairs [flash type, message]
     */
    public static function describe(array $summary): array
    {
        $flashes = [];

        if ($summary['linked'] > 0) {
            $flashes[] = ['success', sprintf('%d consommation(s) non rapprochée(s) ont été liées automatiquement aux SIM attribuées.', $summary['linked'])];
        }
        if ($summary['conflicts'] > 0) {
            $flashes[] = ['warning', sprintf('%d numéro(s) laissée(s) en attente : la SIM a déjà une consommation pour le même mois.', $summary['conflicts'])];
        }
        if ($summary['ambiguous'] > 0) {
            $flashes[] = ['warning', sprintf('%d ligne(s) laissée(s) en attente : plusieurs SIM attribuées ont le même numéro.', $summary['ambiguous'])];
        }
        if ($summary['not_attributed'] > 0) {
            $flashes[] = ['warning', sprintf("%d ligne(s) laissée(s) en attente : la SIM n'est pas au statut Attribué.", $summary['not_attributed'])];
        }

        return $flashes;
    }
}
