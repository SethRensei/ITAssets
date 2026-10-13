<?php

namespace App\Repository;

use App\Entity\MonthlyUsage;
use App\Entity\Supplier;
use App\Enum\ReconciliationStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<MonthlyUsage>
 */
class MonthlyUsageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MonthlyUsage::class);
    }

    public function findAllPaginatedDesc(int $page, int $limit, ?\DateTimeImmutable $period = null, ?Supplier $supplier = null): array
    {
        $qb = $this->createQueryBuilder('c')
            ->orderBy('c.billingPeriod', 'DESC')
            ->addOrderBy('c.id', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit);

            if($period) {

                $qb->andWhere('c.billingPeriod = :period')
                 ->setParameter('period', $period);
            }

            if($supplier){
                $qb->andWhere('c.supplier = :supplier')
                ->setParameter('supplier', $supplier);
            }
           return $qb->getQuery()->getResult();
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

    public function existsImportedUsageForPeriodAndSupplier( array $billingPeriod, Supplier $supplier ):array
    {
        if ($periods === []) {
             return [];
        }
        $existingUsages = $this->createQueryBuilder('mu')
            ->andWhere('mu.billingPeriod IN (:periods)')
            ->andWhere('mu.supplier = :supplier')
            ->setParameter('periods', $periods)
            ->setParameter('supplier', $supplier)
            ->getQuery()
            ->getResult();

        return array_values(array_unique(
            array_map(static fn(MonthlyUsage $usage) => $usage->getBillingPeriod()->format('Y-m'), $existingUsages)
            ) );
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

    //Pour rapprochement massif
    public function findInexistentPaginated(int $page, int $limit, string $status): array 
    {
       return  $this->createQueryBuilder('mu')
            ->andWhere('mu.reconciliationStatus = :status')
             ->setParameter('status', $status)
            ->orderBy('mu.billingPeriod', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
             ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

    }

    public function countInexistent(): int
    {
        return (int) $this->createQueryBuilder('mu')
            ->select('COUNT(mu.id)')
            ->andWhere('mu.reconciliationStatus = :status')
            ->setParameter('status','reconciliationStatus::INEXISTENT' )
            ->getQuery()
            ->getSingleScalarResult();
    }

    //Repartitions par centre de coûts

    // public function findUsageWithAssignment( \DateTimeImmutable $billingPeriod): array 
    //{
    //     return $this->createQueryBuilder('mu')
    //         ->select('mu', 'sc', 'a', 'cc')
    //         ->join('mu.simCard', 'sc')
    //         ->leftJoin( 'sc.assignments', 'a', 'WITH',
    //             'a.startDate <= :endPeriod
    //          AND (a.endDate IS NULL OR a.endDate >= :startPeriod)')
    //         ->leftJoin('a.costCenterAtAssignment', 'cc')
    //         ->andWhere('mu.billingPeriod = :billingPeriod')
    //         ->andWhere('mu.reconciliationStatus = :status')
    //         ->setParameter('billingPeriod', $billingPeriod)
    //         ->setParameter('startPeriod', $billingPeriod)
    //         ->setParameter( 'endPeriod',$billingPeriod->modify('last day of this month') )
    //         ->setParameter('status', 'reconciliationStatus::MATCHED')
    //         ->getQuery()
    //         ->getResult();
    // }

    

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
}
