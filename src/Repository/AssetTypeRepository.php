<?php

namespace App\Repository;

use App\Entity\AssetType;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends BaseServiceRepository<AssetType>
 */
class AssetTypeRepository extends BaseServiceRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AssetType::class);
    }
}
