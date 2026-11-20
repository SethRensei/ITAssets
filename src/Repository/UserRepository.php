<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends BaseServiceRepository<User>
 */
class UserRepository extends BaseServiceRepository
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
