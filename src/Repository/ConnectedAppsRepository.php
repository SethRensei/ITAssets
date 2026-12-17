<?php

namespace App\Repository;

use App\Entity\ConnectedApps;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ConnectedApps>
 */
class ConnectedAppsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ConnectedApps::class);
    }

    /**
     * @return list<ConnectedApps>
     */
    public function findAllWithUsers(): array
    {
        return $this->createQueryBuilder('application')
            ->leftJoin('application.userAppAccesses', 'access')
            ->leftJoin('access.account', 'account')
            ->addSelect('access')
            ->addSelect('account')
            ->orderBy('application.created_at', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
