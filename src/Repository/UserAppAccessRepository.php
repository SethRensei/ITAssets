<?php

namespace App\Repository;

use App\Entity\ConnectedApps;
use App\Entity\User;
use App\Entity\UserAppAccess;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<UserAppAccess>
 */
class UserAppAccessRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserAppAccess::class);
    }

    public function findOneByUserAndApplication(User $user, ConnectedApps $application): ?UserAppAccess
    {
        return $this->findOneBy([
            'account' => $user,
            'application' => $application,
        ]);
    }
}
