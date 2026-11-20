<?php

namespace App\Repository;

use App\Entity\Service;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Base repository with reusable queries scoped to the creator's service.
 *
 * Repositories can override these methods when their entity uses a different
 * creator or service mapping. Entities without a `created_by` association to
 * a user with a `service` association return no results from
 * findByCreatorService().
 *
 * @template TEntity of object
 * @extends ServiceEntityRepository<TEntity>
 */
abstract class BaseServiceRepository extends ServiceEntityRepository
{
    /** @param class-string<TEntity> $entityClass */
    public function __construct(ManagerRegistry $registry, string $entityClass)
    {
        parent::__construct($registry, $entityClass);
    }

    /**
     * Finds entities created by users belonging to the given service.
     * Results are ordered by `created_at` descending when that field exists.
     *
     * @return list<TEntity>
     */
    public function findByCreatorService(?Service $service): array
    {
        if ($service === null) {
            return [];
        }

        $entityMetadata = $this->getEntityManager()->getClassMetadata($this->getClassName());
        if (!$entityMetadata->hasAssociation('created_by')) {
            return [];
        }

        $creatorMetadata = $this->getEntityManager()->getClassMetadata(
            $entityMetadata->getAssociationTargetClass('created_by')
        );
        if (!$creatorMetadata->hasAssociation('service')) {
            return [];
        }

        $queryBuilder = $this->createQueryBuilder('resource');
        $this->applyCreatorServiceFilter($queryBuilder, $service);

        if ($entityMetadata->hasField('created_at')) {
            $queryBuilder->orderBy('resource.created_at', 'DESC');
        }

        return $queryBuilder->getQuery()->getResult();
    }

    /**
     * Adds the creator-service constraint to an existing query.
     *
     * Use only for entities with a `created_by` association to a user that has
     * a `service` association. Override this method for a different mapping.
     */
    public function applyCreatorServiceFilter(QueryBuilder $queryBuilder, ?Service $service, string $alias = 'resource'): QueryBuilder
    {
        if ($service === null) {
            return $queryBuilder->andWhere($alias . '.id IS NULL');
        }

        $creatorAlias = $alias . '_creator';

        return $queryBuilder
            ->innerJoin($alias . '.created_by', $creatorAlias)
            ->andWhere($creatorAlias . '.service = :creatorService')
            ->setParameter('creatorService', $service);
    }
}