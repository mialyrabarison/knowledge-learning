<?php

namespace App\Repository;

use App\Entity\Purchase;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Purchase>
 */
class PurchaseRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Purchase::class);
    }

    /**
     * Search purchases by date, customer and email address.
     *
     * @return Purchase[]
     */
    public function searchPurchases(
        ?\DateTimeImmutable $dateFrom = null,
        ?\DateTimeImmutable $dateTo = null,
        ?int $userId = null,
        string $email = ''
    ): array {
        $queryBuilder = $this->createFilteredQueryBuilder(
            $dateFrom,
            $dateTo,
            $userId,
            $email
        );

        // Retrieve purchases and their related entities.
        return $queryBuilder
            ->addSelect('u', 'c', 'l')
            ->leftJoin('p.cursus', 'c')
            ->leftJoin('p.lesson', 'l')
            ->orderBy('p.purchasedAt', 'DESC')
            ->addOrderBy('p.id', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Calculate the number and total amount of paid purchases.
     */
    public function getPaidStatistics(
        ?\DateTimeImmutable $dateFrom = null,
        ?\DateTimeImmutable $dateTo = null,
        ?int $userId = null,
        string $email = ''
    ): array {
        $queryBuilder = $this->createFilteredQueryBuilder(
            $dateFrom,
            $dateTo,
            $userId,
            $email
        );

        // Calculate statistics for completed payments only.
        $result = $queryBuilder
            ->select(
                'COUNT(p.id) AS paidCount',
                'COALESCE(SUM(p.amount), 0) AS totalSales'
            )
            ->andWhere('p.status = :paidStatus')
            ->setParameter('paidStatus', 'paid')
            ->getQuery()
            ->getSingleResult();

        return [
            'paidCount' => (int) $result['paidCount'],
            'totalSales' => (string) $result['totalSales']
        ];
    }

    /**
     * Retrieve users who have made at least one purchase.
     *
     * @return User[]
     */
    public function findPurchasingUsers(): array
    {
        return $this->getEntityManager()
            ->createQueryBuilder()
            ->select('DISTINCT u')
            ->from(User::class, 'u')
            ->innerJoin(
                Purchase::class,
                'p',
                'WITH',
                'p.user = u'
            )
            ->orderBy('u.email', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Retrieve the latest paid purchases for the admin dashboard.
     *
     * @return Purchase[]
     */
    public function findLatestPaidPurchases(
        int $limit = 5
    ): array {
        return $this->createQueryBuilder('p')
            ->addSelect('u', 'c', 'l')
            ->innerJoin('p.user', 'u')
            ->leftJoin('p.cursus', 'c')
            ->leftJoin('p.lesson', 'l')
            ->andWhere('p.status = :status')
            ->setParameter('status', 'paid')
            ->orderBy('p.purchasedAt', 'DESC')
            ->addOrderBy('p.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Build a shared query for purchase filters and statistics.
     */
    private function createFilteredQueryBuilder(
        ?\DateTimeImmutable $dateFrom,
        ?\DateTimeImmutable $dateTo,
        ?int $userId,
        string $email
    ): QueryBuilder {
        $queryBuilder = $this->createQueryBuilder('p')
            ->innerJoin('p.user', 'u');

        // Filter purchases from the selected start date.
        if ($dateFrom !== null) {
            $queryBuilder
                ->andWhere('p.purchasedAt >= :dateFrom')
                ->setParameter(
                    'dateFrom',
                    $dateFrom->setTime(0, 0, 0),
                    Types::DATETIME_IMMUTABLE
                );
        }

        // Include the entire selected end date.
        if ($dateTo !== null) {
            $queryBuilder
                ->andWhere('p.purchasedAt < :dateTo')
                ->setParameter(
                    'dateTo',
                    $dateTo
                        ->setTime(0, 0, 0)
                        ->modify('+1 day'),
                    Types::DATETIME_IMMUTABLE
                );
        }

        // Filter by the selected customer.
        if ($userId !== null) {
            $queryBuilder
                ->andWhere('u.id = :userId')
                ->setParameter('userId', $userId);
        }

        // Search by a complete or partial email address.
        if ($email !== '') {
            $queryBuilder
                ->andWhere('LOWER(u.email) LIKE :email')
                ->setParameter(
                    'email',
                    '%' . mb_strtolower($email) . '%'
                );
        }

        return $queryBuilder;
    }
}