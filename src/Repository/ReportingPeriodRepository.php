<?php

namespace App\Repository;

use App\Entity\ReportingPeriod;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ReportingPeriodRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ReportingPeriod::class);
    }

    /**
     * Toutes les périodes.
     */
    public function findAllOrdered(): array
    {
        return $this->createQueryBuilder('rp')
            ->orderBy('rp.year', 'DESC')
            ->addOrderBy('rp.month', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Recherche une période.
     *
     * month = null => période annuelle.
     */
    public function findByPeriod(
        int $year,
        ?int $month = null
    ): ?ReportingPeriod {
        $qb = $this->createQueryBuilder('rp')
            ->andWhere('rp.year = :year')
            ->setParameter('year', $year)
            ->setMaxResults(1);

        if ($month === null) {
            $qb->andWhere('rp.month IS NULL');
        } else {
            $qb
                ->andWhere('rp.month = :month')
                ->setParameter('month', $month);
        }

        return $qb
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Toutes les périodes d'une année.
     */
    public function findByYear(int $year): array
    {
        return $this->createQueryBuilder('rp')
            ->andWhere('rp.year = :year')
            ->setParameter('year', $year)
            ->orderBy('rp.month', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Vérifie si une période existe.
     */
    public function existsForPeriod(
        int $year,
        ?int $month = null
    ): bool {
        $qb = $this->createQueryBuilder('rp')
            ->select('COUNT(rp.id)')
            ->andWhere('rp.year = :year')
            ->setParameter('year', $year);

        if ($month === null) {
            $qb->andWhere('rp.month IS NULL');
        } else {
            $qb
                ->andWhere('rp.month = :month')
                ->setParameter('month', $month);
        }

        return (int) $qb
            ->getQuery()
            ->getSingleScalarResult() > 0;
    }

    /**
     * Dernière période.
     */
    public function findLatest(): ?ReportingPeriod
    {
        return $this->createQueryBuilder('rp')
            ->orderBy('rp.year', 'DESC')
            ->addOrderBy('rp.month', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}

