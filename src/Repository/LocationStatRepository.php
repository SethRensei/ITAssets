<?php

namespace App\Repository;

use App\Entity\LocationStat;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class LocationStatRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, LocationStat::class);
    }

    /**
     * Toutes les statistiques, de la plus récente à la plus ancienne.
     */
    public function findAllOrdered(): array
    {
        return $this->createQueryBuilder('ls')
            ->orderBy('ls.year', 'DESC')
            ->addOrderBy('ls.month', 'DESC')
            ->addOrderBy('ls.locationId', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Recherche une statistique par location et période.
     */
    public function findOneByPeriod(
        int $locationId,
        int $year,
        int $month
    ): ?LocationStat {
        return $this->createQueryBuilder('ls')
            ->andWhere('ls.locationId = :locationId')
            ->andWhere('ls.year = :year')
            ->andWhere('ls.month = :month')
            ->setParameter('locationId', $locationId)
            ->setParameter('year', $year)
            ->setParameter('month', $month)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Statistiques d'une période.
     */
    public function findByPeriod(
        int $year,
        int $month
    ): array {
        return $this->createQueryBuilder('ls')
            ->andWhere('ls.year = :year')
            ->andWhere('ls.month = :month')
            ->setParameter('year', $year)
            ->setParameter('month', $month)
            ->orderBy('ls.locationId', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Statistiques d'une location.
     */
    public function findByLocationId(int $locationId): array
    {
        return $this->createQueryBuilder('ls')
            ->andWhere('ls.locationId = :locationId')
            ->setParameter('locationId', $locationId)
            ->orderBy('ls.year', 'DESC')
            ->addOrderBy('ls.month', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Toutes les statistiques d'une année.
     */
    public function findByYear(int $year): array
    {
        return $this->createQueryBuilder('ls')
            ->andWhere('ls.year = :year')
            ->setParameter('year', $year)
            ->orderBy('ls.month', 'ASC')
            ->addOrderBy('ls.locationId', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Vérifie si une ligne existe déjà.
     */
    public function existsForPeriod(
        int $locationId,
        int $year,
        int $month
    ): bool {
        $count = $this->createQueryBuilder('ls')
            ->select('COUNT(ls.id)')
            ->andWhere('ls.locationId = :locationId')
            ->andWhere('ls.year = :year')
            ->andWhere('ls.month = :month')
            ->setParameter('locationId', $locationId)
            ->setParameter('year', $year)
            ->setParameter('month', $month)
            ->getQuery()
            ->getSingleScalarResult();

        return (int) $count > 0;
    }
}

