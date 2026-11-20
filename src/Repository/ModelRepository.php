<?php

namespace App\Repository;

use App\Entity\Model;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends BaseServiceRepository<Model>
 */
class ModelRepository extends BaseServiceRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Model::class);
    }
}
