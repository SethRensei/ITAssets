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

    public function findAllPaginatedDesc(int $page, int $limit): array
    {
        return $this->createQueryBuilder('c')
            ->orderBy('c.billingPeriod', 'DESC')
            ->addOrderBy('c.id', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function countAll(): int
    {
        return (int) $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }
    /*Vérification données existantes de X période pour Y fournisseur
        pour éviter les doublons */
    public function existsImportedUsageForPeriodAndSupplier( \DateTimeImmutable $billingPeriod, Supplier $supplier ): bool
     {
        return (int) $this->createQueryBuilder('mu')
            ->select('COUNT(mu.id)')
            ->andWhere('mu.billingPeriod = :billingPeriod')
            ->andWhere('mu.supplier = :supplier')
            ->setParameter('billingPeriod', $billingPeriod)
            ->setParameter('supplier', $supplier)
            ->getQuery()
            ->getSingleScalarResult() > 0;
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

    /*
        Rapprochement massif des phone number
    */
    public function findInexistentPaginated(int $page, int $limit, string $status): array
    {
        return $this->createQueryBuilder('mu')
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
            ->setParameter('status', 'reconciliationStatus::INEXISTENT')
            ->getQuery()
            ->getSingleScalarResult();
    }
    /* Repartition des coûts par département  */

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
