<?php

namespace App\Repository;

use App\Entity\Status;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends BaseServiceRepository<Status>
 */
class StatusRepository extends BaseServiceRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Status::class);
    }
}
