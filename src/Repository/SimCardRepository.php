<?php

namespace App\Repository;

use App\Entity\{Assignment, MonthlyUsage};
use App\Entity\SimCard;
use App\Enum\{ReconciliationStatus, SimSituation, SimStatutEnum};
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SimCard>
 */
class SimCardRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SimCard::class);
    }

    public function findOneByNormalizedPhoneNumber( string $normalizedPhoneNumber): ?SimCard
     {
        $simCards = $this->createQueryBuilder('s')
            ->getQuery()
            ->getResult();

        foreach ($simCards as $simCard) {

            $digits = preg_replace( '/\D/', '', $simCard->getPhone() ?? ''  );

            $digits = substr($digits, -9);
            $digits = str_pad($digits, 9, '0', STR_PAD_LEFT);

            if ($digits === $normalizedPhoneNumber) {
                return $simCard;
            }
        }

        return null;
    }
    /** ======== FOR DASHBOARD  
     * liens de directions des cartes cliquables
     * ========== */

    /**
     * Restricts a SimCard query to one situation. Used for the dashboard counts
     * and for the SIM list filter, so both always agree.
     * "With usage" = a matched usage with a total > 0 in [$from, $to] (any month if null).
     */
    public function applySituation(QueryBuilder $qb, SimSituation $situation,
        ?\DateTimeImmutable $from = null, ?\DateTimeImmutable $to = null,
        string $alias = 's', ): QueryBuilder 
    {
        $assigned = sprintf('EXISTS (SELECT a_sit.id FROM %s a_sit WHERE IDENTITY(a_sit.simCard) = %s.id AND a_sit.returned_at IS NULL)',
            Assignment::class,
            $alias
        );

        $withUsage = sprintf(
            'EXISTS (SELECT u_sit.id FROM %s u_sit WHERE IDENTITY(u_sit.simCard) = %s.id AND u_sit.reconciliationStatus = :sit_matched AND (%s) > 0%s)',
            MonthlyUsage::class,
            $alias,
            MonthlyUsageRepository::total('u_sit'),
            ($from && $to) ? ' AND u_sit.billingPeriod BETWEEN :sit_from AND :sit_to' : ''
        );

        match ($situation) {
            SimSituation::ASSIGNED => $qb->andWhere($assigned),
            SimSituation::UNASSIGNED => $qb->andWhere('NOT ' . $assigned),
            SimSituation::UNASSIGNED_WITH_USAGE => $qb->andWhere('NOT ' . $assigned)->andWhere($withUsage),
            SimSituation::INACTIVE_WITH_USAGE => $qb->andWhere($alias . '.sim_status = :sit_inactive')->andWhere($withUsage),
            SimSituation::ASSIGNED_INACTIVE => $qb->andWhere($assigned)->andWhere($alias . '.sim_status = :sit_inactive'),
            SimSituation::ACTIVE_WITHOUT_USAGE => $qb->andWhere($alias . '.sim_status = :sit_active')->andWhere('NOT ' . $withUsage),
        };

        // Doctrine rejects parameters the query does not use: bind only what each case needs
        if (in_array($situation, [SimSituation::INACTIVE_WITH_USAGE, SimSituation::ASSIGNED_INACTIVE], true)) {
            $qb->setParameter('sit_inactive', SimStatutEnum::INACTIVE->value);
        }
        if ($situation === SimSituation::ACTIVE_WITHOUT_USAGE) {
            $qb->setParameter('sit_active', SimStatutEnum::ACTIVE->value);
        }
        if (in_array($situation, [SimSituation::UNASSIGNED_WITH_USAGE, SimSituation::INACTIVE_WITH_USAGE, SimSituation::ACTIVE_WITHOUT_USAGE], true)) {
            $qb->setParameter('sit_matched', ReconciliationStatus::MATCHED);
            if ($from && $to) {
                $qb->setParameter('sit_from', $from)->setParameter('sit_to', $to);
            }
        }

        return $qb;
    }

    public function countBySituation(SimSituation $situation, ?\DateTimeImmutable $from = null, ?\DateTimeImmutable $to = null): int
    {
        $qb = $this->createQueryBuilder('s')->select('COUNT(s.id)');
        $this->applySituation($qb, $situation, $from, $to);

        return (int) $qb->getQuery()->getSingleScalarResult();
    }
    /** ======== FOR Usage Monthly 
     * Rapprochement massif des Sims qu'avec status-code SIM = ATR
     * updated le 06.11.26
     * ========== */
    /** Query restricted to SIMs that can be reconciled (status ATR). Use it everywhere a SIM is proposed or linked. */
    public function createReconcilableQueryBuilder(string $alias = 's'): QueryBuilder
    {
        return $this->createQueryBuilder($alias)
            ->join($alias . '.status', 'rec_status')
            ->andWhere('rec_status.code = :rec_code')
            ->setParameter('rec_code', SimCard::RECONCILABLE_STATUS);
    }

    /** @return SimCard[] all SIMs with their status loaded (avoids one query per SIM during an import) */
    public function findAllWithStatus(): array
    {
        return $this->createQueryBuilder('s')
            ->leftJoin('s.status', 'st')->addSelect('st')
            ->getQuery()
            ->getResult();
    }

}
