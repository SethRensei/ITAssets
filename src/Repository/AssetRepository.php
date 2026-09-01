<?php

namespace App\Repository;

use App\Entity\Asset;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Asset>
 */
class AssetRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Asset::class);
    }

    public function countAssetsByStatus(): array
    {
        $result = $this->createQueryBuilder('a')
            ->select('s.code, COUNT(a.id) as total')
            ->join('a.status', 's')
            ->groupBy('s.code')
            ->getQuery()
            ->getResult();

        $stats = [
            'ATR' => 0,      // Attribué (en usage)
            'NATR' => 0,     // Non Attribué (en stock)
            'LOST' => 0,     // Perdu
            'DISPOSED' => 0, // Aliénés (don, cassé)
        ];

        foreach($result as $r) {
            if (isset($stats[$r['code']])) {
                $stats[$r['code']] = (int)$r['total'];
            }
        }
        return $stats;
    }
}
