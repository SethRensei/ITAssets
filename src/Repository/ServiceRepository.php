<?php

namespace App\Repository;

use App\Entity\Service;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends BaseServiceRepository<Service>
 */
class ServiceRepository extends BaseServiceRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Service::class);
    }
}
