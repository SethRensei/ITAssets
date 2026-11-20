<?php

namespace App\Repository;

use App\Entity\SimBundle;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends BaseServiceRepository<SimBundle>
 */
class SimBundleRepository extends BaseServiceRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SimBundle::class);
    }
}
