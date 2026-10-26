<?php

namespace App\Repository;

use App\Entity\Supplier;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Supplier>
 */
class SupplierRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Supplier::class);
    }

    //Opérateur téléphonique Uniquement
    
    public function findTelecomSuppliers(): array
    {
        return $this->createQueryBuilder('s')
            ->andWhere(
                'UPPER(s.name) LIKE :airtel
             OR UPPER(s.name) LIKE :mtn'
            )
            ->setParameter('airtel', '%AIRTEL%')
            ->setParameter('mtn', '%MTN%')
            ->orderBy('s.name', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
