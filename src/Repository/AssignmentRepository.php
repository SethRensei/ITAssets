<?php

namespace App\Repository;

use App\Entity\Assignment;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Assignment>
 */
class AssignmentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Assignment::class);
    }

    public function findActiveAssetAssignments(): array
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.asset IS NOT NULL')
            ->orderBy('a.created_at', 'DESC')
            ->getQuery()
            ->getResult();
    }
    
    public function findActiveSimAssignments(): array
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.simCard IS NOT NULL')
            ->orderBy('a.created_at', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
