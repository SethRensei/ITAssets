<?php

namespace App\Repository;

use App\Entity\ConnectedApps;
use App\Entity\User;
use App\Entity\UserAppAccess;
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

    /**
     * Returns users who do NOT yet have access to the given connected app.
     *
     * @return User[]
     */
    public function findGrantableUsers(ConnectedApps $application): array
    {
        return $this->createQueryBuilder('u')
            ->where(sprintf(
                'NOT EXISTS (SELECT 1 FROM %s uaa WHERE uaa.account = u AND uaa.application = :application)',
                UserAppAccess::class
            ))
            ->setParameter('application', $application)
            ->orderBy('u.fullname', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
