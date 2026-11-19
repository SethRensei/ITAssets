<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /**
     * @return list<User>
     */
    public function findAllWithAssignedRoles(): array
    {
        return $this->createQueryBuilder('u')
            ->leftJoin('u.assignedRoles', 'role')
            ->addSelect('role')
            ->orderBy('u.created_at', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
