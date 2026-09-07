<?php

namespace App\Repository;

use App\Entity\Report;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ReportRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Report::class);
    }

    /**
     * Retourne tous les rapports triés du plus récent au plus ancien.
     */
    public function findAllOrdered(): array
    {
        return $this->createQueryBuilder('r')
            ->orderBy('r.year', 'DESC')
            ->addOrderBy('r.month', 'DESC')
            ->addOrderBy('r.generatedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Recherche un rapport pour une période donnée.
     */
    public function findByPeriod(
        int $year,
        ?int $month = null
    ): ?Report {
        $qb = $this->createQueryBuilder('r')
            ->andWhere('r.year = :year')
            ->setParameter('year', $year)
            ->orderBy('r.generatedAt', 'DESC')
            ->setMaxResults(1);

        if ($month !== null) {
            $qb
                ->andWhere('r.month = :month')
                ->setParameter('month', $month);
        }

        return $qb
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Retourne tous les rapports d'une année.
     */
    public function findByYear(int $year): array
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.year = :year')
            ->setParameter('year', $year)
            ->orderBy('r.month', 'ASC')
            ->addOrderBy('r.generatedAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne tous les rapports d'un mois donné.
     */
    public function findByMonth(
        int $year,
        int $month
    ): array {
        return $this->createQueryBuilder('r')
            ->andWhere('r.year = :year')
            ->andWhere('r.month = :month')
            ->setParameter('year', $year)
            ->setParameter('month', $month)
            ->orderBy('r.generatedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Vérifie si un rapport existe pour une période.
     */
    public function existsForPeriod(
        int $year,
        ?int $month = null
    ): bool {
        $qb = $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->andWhere('r.year = :year')
            ->setParameter('year', $year);

        if ($month !== null) {
            $qb
                ->andWhere('r.month = :month')
                ->setParameter('month', $month);
        }

        return (int) $qb
            ->getQuery()
            ->getSingleScalarResult() > 0;
    }

    /**
     * Retourne le dernier rapport généré.
     */
    public function findLatest(): ?Report
    {
        return $this->createQueryBuilder('r')
            ->orderBy('r.year', 'DESC')
            ->addOrderBy('r.month', 'DESC')
            ->addOrderBy('r.generatedAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}

