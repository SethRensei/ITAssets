<?php

namespace App\Repository;

use App\Entity\SimCard;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SimCard>
 */
class SimCardRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SimCard::class);
    }

    public function findOneByNormalizedPhoneNumber( string $normalizedPhoneNumber): ?SimCard
     {
        $simCards = $this->createQueryBuilder('s')
            ->getQuery()
            ->getResult();

        foreach ($simCards as $simCard) {

            $digits = preg_replace( '/\D/', '', $simCard->getPhone() ?? ''  );

            $digits = substr($digits, -9);
            $digits = str_pad($digits, 9, '0', STR_PAD_LEFT);

            if ($digits === $normalizedPhoneNumber) {
                return $simCard;
            }
        }

        return null;
    }
}
