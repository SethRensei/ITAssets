<?php

namespace App\Repository;

use App\Entity\ImportFile;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ImportFileRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ImportFile::class);
    }

    /**
     * Tous les imports, du plus récent au plus ancien.
     */
    public function findAllOrdered(): array
    {
        return $this->createQueryBuilder('i')
            ->orderBy('i.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Les derniers imports.
     */
    public function findRecent(int $limit = 20): array
    {
        return $this->createQueryBuilder('i')
            ->orderBy('i.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Imports d'une période.
     */
    public function findByPeriod(
        int $year,
        int $month
    ): array {
        return $this->createQueryBuilder('i')
            ->andWhere('i.year = :year')
            ->andWhere('i.month = :month')
            ->setParameter('year', $year)
            ->setParameter('month', $month)
            ->orderBy('i.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Dernier import réussi d'une période.
     */
    public function findLastSuccessfulImport(
        int $year,
        int $month
    ): ?ImportFile {
        return $this->createQueryBuilder('i')
            ->andWhere('i.year = :year')
            ->andWhere('i.month = :month')
            ->andWhere('i.status = :status')
            ->setParameter('year', $year)
            ->setParameter('month', $month)
            ->setParameter('status', 'SUCCESS')
            ->orderBy('i.createdAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Vérifie si un import existe pour une période.
     */
    public function existsForPeriod(
        int $year,
        int $month
    ): bool {
        $count = $this->createQueryBuilder('i')
            ->select('COUNT(i.id)')
            ->andWhere('i.year = :year')
            ->andWhere('i.month = :month')
            ->andWhere('i.status != :failed')
            ->setParameter('year', $year)
            ->setParameter('month', $month)
            ->setParameter('failed', 'FAILED')
            ->getQuery()
            ->getSingleScalarResult();

        return (int) $count > 0;
    }
}
