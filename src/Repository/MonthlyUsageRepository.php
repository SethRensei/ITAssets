<?php

namespace App\Repository;

use App\Entity\MonthlyUsage;
use App\Entity\Supplier;
use App\Enum\ReconciliationStatus;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends BaseServiceRepository<MonthlyUsage>
 */
class MonthlyUsageRepository extends BaseServiceRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MonthlyUsage::class);
    }

      public function findAllPaginatedDesc(?\DateTimeImmutable $period = null, ?Supplier $supplier = null, ?string $phone = null): QueryBuilder
    {
        $qb = $this->createQueryBuilder('c')
            ->orderBy('c.billingPeriod', 'DESC')
            ->addOrderBy('c.id', 'DESC');

            if($period) {

                $qb->andWhere('c.billingPeriod = :period')
                 ->setParameter('period', $period);
            }

            if($supplier){
                $qb->andWhere('c.supplier = :supplier')
                ->setParameter('supplier', $supplier);
            }

             if($phone){
                $qb->andWhere('c.phoneNumber = :phone')
                ->setParameter('phone', $phone);
            }
           return $qb;
    }

    public function countAll(?\DateTimeImmutable $period = null, ?Supplier $supplier = null): int
    {
        $qb = $this->createQueryBuilder('c')->select('COUNT(c.id)');

        if ($period) {
            $qb->andWhere('c.billingPeriod = :period')
                ->setParameter('period', $period);
        }

        if ($supplier) {
            $qb->andWhere('c.supplier = :supplier')
                ->setParameter('supplier', $supplier);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }
    /*Vérification données existantes de X période pour chaque feuille du classeur pour Y fournisseur
        pour éviter les doublons */

    public function existsImportedUsageForPeriodAndSupplier( array $billingPeriods, Supplier $supplier ):array
    {
        if ($billingPeriods === []) {
             return [];
        }
        $qb = $this->createQueryBuilder('mu')
            ->andWhere('mu.supplier = :supplier')
            ->setParameter('supplier', $supplier);

        $orX = $qb->expr()->orX();

        foreach ($billingPeriods as $index => $billingPeriod) {

            $orX->add("mu.billingPeriod = :period_$index");

            $qb->setParameter( "period_$index", $billingPeriod );
        }

        $qb->andWhere($orX);

        $existingUsages = $qb
            ->getQuery()
            ->getResult();

        return array_values(
            array_unique(
                array_map(
                    static fn(MonthlyUsage $usage) =>
                        $usage
                            ->getBillingPeriod()
                            ->format('Y-m'),
                    $existingUsages
                )
            )
        );
        // $existingUsages = $this->createQueryBuilder('mu')
        //     ->andWhere('mu.billingPeriod IN (:periods)')
        //     ->andWhere('mu.supplier = :supplier')
        //     ->setParameter('periods', $billingPeriod)
        //     ->setParameter('supplier', $supplier)
        //     ->getQuery()
        //     ->getResult();

        // return array_values(array_unique(
        //     array_map(static fn(MonthlyUsage $usage) => $usage->getBillingPeriod()->format('Y-m'), $existingUsages)
        //     ) );
    }

    public function findUsageForYear(int $year): array
    {
        $start = new \DateTimeImmutable("{$year}-01-01");
        $end = new \DateTimeImmutable("{$year}-12-31");

        return $this->createQueryBuilder('mu')
            ->select('mu', 's')
            ->leftJoin('mu.supplier', 's')
            ->andWhere('mu.billingPeriod BETWEEN :start AND :end')
            ->andWhere('mu.reconciliationStatus != :rejected')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->setParameter( 'rejected', 'reconciliationStatus::REJECTED')
            ->getQuery()
            ->getResult();
    }

    //======Pour rapprochement massif
    public function findInexistentPaginated(?string $status): QueryBuilder
    {
        $qb =  $this->createQueryBuilder('mu')
            ->andWhere('mu.reconciliationStatus = :status')
             ->setParameter('status', $status)
            ->orderBy('mu.billingPeriod', 'DESC');

            return $qb;

    }
    // public function findInexistentPaginated1(string $status): array 
    // {
    //    return  $this->createQueryBuilder('mu')
    //         ->andWhere('mu.reconciliationStatus = :status')
    //          ->setParameter('status', $status)
    //         ->orderBy('mu.billingPeriod', 'DESC')
    //         ->getQuery()
    //         ->getResult();

    // }

    public function countInexistent(): int
    {
        return (int) $this->createQueryBuilder('mu')
            ->select('COUNT(mu.id)')
            ->andWhere('mu.reconciliationStatus = :status')
            ->setParameter('status','reconciliationStatus::INEXISTENT' )
            ->getQuery()
            ->getSingleScalarResult();
    }
    public function findUsageWithAssignmentForYear(int $year): array
    {
        $start = new \DateTimeImmutable("{$year}-01-01");
        $end = new \DateTimeImmutable("{$year}-12-31");

        return $this->createQueryBuilder('mu')
            ->select('mu', 'sc', 'a')
            ->join('mu.simCard', 'sc')
            ->leftJoin('sc.assignments', 'a')
            ->andWhere('mu.billingPeriod BETWEEN :start AND :end')
            ->andWhere('mu.reconciliationStatus = :status')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->setParameter('status', ReconciliationStatus::MATCHED)
            ->getQuery()
            ->getResult();
        

    }

        /**
         * Nouvelles méthodes pour la rapprochement automatique lors de l'assignation/importation massive de SIM
        */

        /**
     * Unmatched usages for these phone numbers. The phone is stored normalized on unmatched usages.
     * Chunks of 1000: SQL Server accepts at most 2100 parameters per query.
     *
     * @param string[] $phones 
     * @return MonthlyUsage[]
     */
        public function findInexistentByPhones(array $phones): array
        {
            $usages = [];

            foreach (array_chunk($phones, 1000) as $chunk) {
                $found = $this->createQueryBuilder('u')
                    ->leftJoin('u.supplier', 's')->addSelect('s')   // no query per usage when the template shows the operator
                    ->andWhere('u.reconciliationStatus = :status')
                    ->andWhere('u.phoneNumber IN (:phones)')
                    ->setParameter('status', ReconciliationStatus::INEXISTENT->value)
                    ->setParameter('phones', $chunk)
                    ->orderBy('u.billingPeriod', 'ASC')
                    ->getQuery()
                    ->getResult();

                array_push($usages, ...$found);
            }

            return $usages;
        }

    /**
     * Distinct phone numbers of unmatched usages, most expensive first.
     *
     * @return array<int, array{phone: string, total: string}>
     */
    public function findInexistentPhones(int $page, int $limit): array
    {
        return $this->createQueryBuilder('u')
            ->select('u.phoneNumber AS phone', 'SUM(u.bundleCost + u.otherCost) AS total')
            ->andWhere('u.reconciliationStatus = :status')
            ->andWhere('u.phoneNumber IS NOT NULL')
            ->setParameter('status', ReconciliationStatus::INEXISTENT->value)
            ->groupBy('u.phoneNumber')
            ->orderBy('total', 'DESC')
            ->addOrderBy('u.phoneNumber', 'ASC')   // stable pagination when two totals are equal
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getScalarResult();
    }

    public function countInexistentPhones(): int
    {
        return (int) $this->createQueryBuilder('u')
            ->select('COUNT(DISTINCT u.phoneNumber)')
            ->andWhere('u.reconciliationStatus = :status')
            ->andWhere('u.phoneNumber IS NOT NULL')
            ->setParameter('status', ReconciliationStatus::INEXISTENT->value)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countInexistentUsages(): int
    {
        return (int) $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->andWhere('u.reconciliationStatus = :status')
            ->setParameter('status', ReconciliationStatus::INEXISTENT->value)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Months already used by these SIMs: a SIM can only have one usage per month.
     *
     * @param int[] $simIds
     * @return array<string, true> keys "simId|Y-m"
     */
    public function findUsedSimPeriods(array $simIds): array
    {
        $used = [];

        foreach (array_chunk($simIds, 1000) as $chunk) {
            $rows = $this->createQueryBuilder('u')
                ->select('IDENTITY(u.simCard) AS sim_id', 'u.billingPeriod AS period')
                ->andWhere('IDENTITY(u.simCard) IN (:ids)')
                ->setParameter('ids', $chunk)
                ->getQuery()
                ->getScalarResult();

            foreach ($rows as $row) {
                $date = $row['period'] instanceof \DateTimeInterface ? $row['period'] : new \DateTimeImmutable((string) $row['period']);
                $used[$row['sim_id'] . '|' . $date->format('Y-m')] = true;
            }
        }

        return $used;
    }


/* ========== METHODES POUR LE DASHBOARD ============= */
     public function latestPeriod(\DateTimeImmutable $from, \DateTimeImmutable $to): mixed
    {
        return $this->createQueryBuilder('u')
            ->select('MAX(u.billingPeriod)')
            ->andWhere('u.billingPeriod BETWEEN :from AND :to')
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /** Total par opérateur et par mois (le mois est extrait en PHP : DQL n'a pas MONTH()). */
    public const TOTAL = 'u.bundleCost + u.otherCost';
    public static function total(string $alias): string
    {
        return sprintf('%1$s.bundleCost + %1$s.otherCost', $alias);
    }
    public function totalsBySupplierAndMonth(\DateTimeImmutable $from, \DateTimeImmutable $to, string $ignored): array
    {
        return $this->createQueryBuilder('u')
            ->select('s.name AS supplier', 'u.billingPeriod AS period', 'SUM('.self::TOTAL.') AS total')
            ->join('u.supplier', 's')
            ->andWhere('u.billingPeriod BETWEEN :from AND :to')
            ->andWhere('u.reconciliationStatus != :rejected')
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->setParameter('rejected', $ignored)
            ->groupBy('s.id, s.name, u.billingPeriod')   
            ->getQuery()
            ->getResult();
    }

    public function topExtraCost(\DateTimeImmutable $period, string $ignored, int $limit = 10): array
    {
        return $this->createQueryBuilder('u')
            ->select('sc.phone AS phone', 's.name AS supplier', 'u.otherCost AS extra', '(u.bundleCost + u.otherCost) AS total')
            ->join('u.simCard', 'sc')
            ->join('u.supplier', 's')
            ->andWhere('u.billingPeriod = :period')
            ->andWhere('u.reconciliationStatus != :rejected')
            ->setParameter('period', $period)
            ->setParameter('rejected', $ignored)
            // ->groupBy('sc.phone')
            // ->addGroupBy('s.name')
            ->orderBy('total', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getArrayResult();
    }

    /**
     * Ligne PABX & lignes mobiles
     * Une ligne par consommation non ignorée : numéro de la SIM si rapprochée, sinon numéro de l'import.
     */
    public function findCostRows(\DateTimeImmutable $from, \DateTimeImmutable $to, string $ignored): array
    {
        return $this->createQueryBuilder('u')
            ->select(
                'u.billingPeriod AS period',
                's.name AS supplier',
                'sc.id AS sim_id',
                'sc.phone AS sim_phone',
                'u.phoneNumber AS raw_phone',
                'u.bundleCost AS bundle',
                'u.otherCost AS extra'
            )
            ->leftJoin('u.supplier', 's')
            ->leftJoin('u.simCard', 'sc')
            ->andWhere('u.billingPeriod BETWEEN :from AND :to')
            ->andWhere('u.reconciliationStatus != :rejected')
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->setParameter('rejected', $ignored)
            ->getQuery()
            ->getResult();
    }
/* =========== METHODES POUR LE DASHBOARD ================== */

 

}
