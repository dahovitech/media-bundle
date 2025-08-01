<?php

declare(strict_types=1);

namespace DahoviTech\MediaBundle\Repository;

use DahoviTech\MediaBundle\Entity\Media;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Media>
 */
class MediaRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Media::class);
    }

    public function save(Media $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Media $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Trouve les médias par type
     */
    public function findByType(string $type): array
    {
        return $this->createQueryBuilder('m')
            ->andWhere('m.type = :type')
            ->setParameter('type', $type)
            ->orderBy('m.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les images uniquement
     */
    public function findImages(): array
    {
        return $this->findByType('image');
    }

    /**
     * Trouve les documents uniquement
     */
    public function findDocuments(): array
    {
        return $this->findByType('document');
    }

    /**
     * Recherche par nom ou description
     */
    public function search(string $query): array
    {
        return $this->createQueryBuilder('m')
            ->andWhere('m.name LIKE :query OR m.description LIKE :query OR m.originalFilename LIKE :query')
            ->setParameter('query', '%' . $query . '%')
            ->orderBy('m.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les médias publics
     */
    public function findPublic(): array
    {
        return $this->createQueryBuilder('m')
            ->andWhere('m.isPublic = :public')
            ->setParameter('public', true)
            ->orderBy('m.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les médias expirés
     */
    public function findExpired(): array
    {
        return $this->createQueryBuilder('m')
            ->andWhere('m.expiresAt IS NOT NULL')
            ->andWhere('m.expiresAt < :now')
            ->setParameter('now', new \DateTime())
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve par hash
     */
    public function findByHash(string $hash): ?Media
    {
        return $this->createQueryBuilder('m')
            ->andWhere('m.hash = :hash')
            ->setParameter('hash', $hash)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Statistiques des médias
     */
    public function getStatistics(): array
    {
        $qb = $this->createQueryBuilder('m');
        
        $total = $qb->select('COUNT(m.id)')
            ->getQuery()
            ->getSingleScalarResult();

        $byType = $this->createQueryBuilder('m')
            ->select('m.type, COUNT(m.id) as count')
            ->groupBy('m.type')
            ->getQuery()
            ->getResult();

        $totalSize = $this->createQueryBuilder('m')
            ->select('SUM(m.size)')
            ->getQuery()
            ->getSingleScalarResult();

        return [
            'total' => (int) $total,
            'by_type' => $byType,
            'total_size' => (int) $totalSize,
            'average_size' => $total > 0 ? round($totalSize / $total) : 0
        ];
    }

    /**
     * Crée un QueryBuilder avec filtres optionnels
     */
    public function createFilteredQueryBuilder(array $filters = []): QueryBuilder
    {
        $qb = $this->createQueryBuilder('m');

        if (isset($filters['type'])) {
            $qb->andWhere('m.type = :type')
               ->setParameter('type', $filters['type']);
        }

        if (isset($filters['mimeType'])) {
            $qb->andWhere('m.mimeType = :mimeType')
               ->setParameter('mimeType', $filters['mimeType']);
        }

        if (isset($filters['isPublic'])) {
            $qb->andWhere('m.isPublic = :isPublic')
               ->setParameter('isPublic', $filters['isPublic']);
        }

        if (isset($filters['search'])) {
            $qb->andWhere('m.name LIKE :search OR m.description LIKE :search OR m.originalFilename LIKE :search')
               ->setParameter('search', '%' . $filters['search'] . '%');
        }

        if (isset($filters['dateFrom'])) {
            $qb->andWhere('m.createdAt >= :dateFrom')
               ->setParameter('dateFrom', $filters['dateFrom']);
        }

        if (isset($filters['dateTo'])) {
            $qb->andWhere('m.createdAt <= :dateTo')
               ->setParameter('dateTo', $filters['dateTo']);
        }

        if (isset($filters['minSize'])) {
            $qb->andWhere('m.size >= :minSize')
               ->setParameter('minSize', $filters['minSize']);
        }

        if (isset($filters['maxSize'])) {
            $qb->andWhere('m.size <= :maxSize')
               ->setParameter('maxSize', $filters['maxSize']);
        }

        $qb->orderBy('m.createdAt', 'DESC');

        return $qb;
    }

    /**
     * Trouve les médias avec pagination
     */
    public function findWithPagination(array $filters = [], int $page = 1, int $limit = 20): array
    {
        $qb = $this->createFilteredQueryBuilder($filters);
        
        $qb->setFirstResult(($page - 1) * $limit)
           ->setMaxResults($limit);

        return $qb->getQuery()->getResult();
    }

    /**
     * Compte les médias avec filtres
     */
    public function countWithFilters(array $filters = []): int
    {
        $qb = $this->createFilteredQueryBuilder($filters);
        $qb->select('COUNT(m.id)');

        return (int) $qb->getQuery()->getSingleScalarResult();
    }
}
