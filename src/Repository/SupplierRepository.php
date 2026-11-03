<?php

namespace App\Repository;

use App\Entity\Supplier;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\QueryBuilder;

/**
 * @extends ServiceEntityRepository<Supplier>
 */
class SupplierRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Supplier::class);
    }

    //Opérateur téléphonique Uniquement : queryBuilder pour typeForm
    public function createTelecomSuppliersQueryBuilder(): QueryBuilder
    {
        return $this->createQueryBuilder('s')
            ->andWhere(
                'UPPER(s.name) LIKE :airtel
                OR UPPER(s.name) LIKE :mtn'
            )
            ->setParameter('airtel', '%AIRTEL%')
            ->setParameter('mtn', '%MTN%')
            ->andWhere('s.status = true')
            ->orderBy('s.name', 'ASC');
    }

    public function findTelecomSuppliers(): array
    {
        return $this->createTelecomSuppliersQueryBuilder()
            ->getQuery()
            ->getResult();
    }
}
