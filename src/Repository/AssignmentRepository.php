<?php

namespace App\Repository;

use App\Entity\Asset;
use App\Entity\Assignment;
use App\Entity\SimCard;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Assignment>
 */
class AssignmentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Assignment::class);
    }

    public function findActiveAssetAssignments(): array
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.asset IS NOT NULL')
            ->orderBy('a.created_at', 'DESC')
            ->getQuery()
            ->getResult();
    }
    
    public function findActiveSimAssignments(): array
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.simCard IS NOT NULL')
            ->orderBy('a.created_at', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<int|string>
     */
    public function findSimCardIdsWithOpenAssignments(): array
    {
        return $this->createQueryBuilder('a')
            ->select('IDENTITY(a.simCard)')
            ->andWhere('a.simCard IS NOT NULL')
            ->andWhere('a.returned_at IS NULL')
            ->getQuery()
            ->getSingleColumnResult();
    }

    /** @return array<int, string> */
    public function findLatestAssigneeNamesBySimCard(): array
    {
        $rows = $this->createQueryBuilder('a')
            ->select('IDENTITY(a.simCard) AS simCardId', 'a.assigned_to AS assignedTo')
            ->andWhere('a.simCard IS NOT NULL')
            ->orderBy('a.assigned_at', 'DESC')
            ->addOrderBy('a.id', 'DESC')
            ->getQuery()
            ->getScalarResult();

        $latestAssignees = [];
        foreach ($rows as $row) {
            $latestAssignees[(int) $row['simCardId']] ??= $row['assignedTo'];
        }

        return $latestAssignees;
    }

    /**
     * @return list<Assignment>
     */
    public function findAssetAssignmentHistory(Asset $asset): array
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.asset = :asset')
            ->setParameter('asset', $asset)
            ->orderBy('a.assigned_at', 'DESC')
            ->addOrderBy('a.created_at', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<Assignment>
     */
    public function findSimCardAssignmentHistory(SimCard $simCard): array
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.simCard = :simCard')
            ->setParameter('simCard', $simCard)
            ->orderBy('a.assigned_at', 'DESC')
            ->addOrderBy('a.created_at', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findLastReturnedAt(Asset|SimCard $asset): ?\DateTime
    {
        $field = $asset instanceof Asset ? 'asset' : 'simCard';

        $result = $this->createQueryBuilder('a')
            ->select('a.returned_at')
            ->where("a.$field = :entity")
            ->andWhere('a.returned_at IS NOT NULL')
            ->setParameter('entity', $asset)
            ->orderBy('a.returned_at', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        if ($result && isset($result['returnedAt'])) {
            return $result['returnedAt'] instanceof \DateTime
                ? $result['returnedAt']
                : new \DateTime($result['returnedAt']);
        }

        return null;
    }

    /**
     * @return list<Assignment>
     */
    public function findDueRecoveryAlerts(): array
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.planned_return_at IS NOT NULL')
            ->andWhere('a.returned_at IS NULL')
            ->andWhere('a.recipient_email IS NOT NULL')
            ->orderBy('a.planned_return_at', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
