<?php

namespace App\Repository;

use App\Entity\Brand;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends BaseServiceRepository<Brand>
 */
class BrandRepository extends BaseServiceRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Brand::class);
    }
}
