<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /**
     * Used to upgrade (rehash) the user's password automatically over time.
     */
    public function upgradePassword(
        PasswordAuthenticatedUserInterface $user,
        string $newHashedPassword
    ): void {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(
                sprintf(
                    'Instances of "%s" are not supported.',
                    $user::class
                )
            );
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    /**
     * Search users by name, email, role, verification
     * and account status.
     *
     * @return User[]
     */
    public function searchUsers(
        string $search = '',
        string $role = '',
        string $status = '',
        string $activity = ''
    ): array {
        $queryBuilder = $this->createQueryBuilder('u');

        // Search by full name or email.
        if ($search !== '') {
            $queryBuilder
                ->andWhere(
                    'LOWER(u.fullName) LIKE :search
                    OR LOWER(u.email) LIKE :search'
                )
                ->setParameter(
                    'search',
                    '%' . mb_strtolower($search) . '%'
                );
        }

        // Filter by email verification status.
        if ($status === 'verified') {
            $queryBuilder
                ->andWhere('u.isVerified = :verified')
                ->setParameter('verified', true);
        } elseif ($status === 'unverified') {
            $queryBuilder
                ->andWhere('u.isVerified = :verified')
                ->setParameter('verified', false);
        }

        // Filter active and verified accounts.
        if ($activity === 'active') {
            $queryBuilder
                ->andWhere('u.isActive = true')
                ->andWhere('u.isVerified = true');
        }

        // Filter administratively deactivated accounts.
        elseif ($activity === 'inactive') {
            $queryBuilder
                ->andWhere('u.isActive = false');
        }

        // Filter accounts awaiting email confirmation.
        elseif ($activity === 'pending') {
            $queryBuilder
                ->andWhere('u.isActive = true')
                ->andWhere('u.isVerified = false');
        }

        // Retrieve users ordered by their full name.
        $users = $queryBuilder
            ->orderBy('u.fullName', 'ASC')
            ->addOrderBy('u.id', 'ASC')
            ->getQuery()
            ->getResult();

        // Filter administrators.
        if ($role === 'admin') {
            $users = array_filter(
                $users,
                fn (User $user): bool =>
                    in_array(
                        'ROLE_ADMIN',
                        $user->getRoles(),
                        true
                    )
            );
        }

        // Filter customers.
        elseif ($role === 'client') {
            $users = array_filter(
                $users,
                fn (User $user): bool =>
                    !in_array(
                        'ROLE_ADMIN',
                        $user->getRoles(),
                        true
                    )
            );
        }

        return array_values($users);
    }
}