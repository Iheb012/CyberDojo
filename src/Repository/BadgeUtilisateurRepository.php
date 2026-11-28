<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Badge;
use App\Entity\BadgeUtilisateur;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<BadgeUtilisateur> */
class BadgeUtilisateurRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BadgeUtilisateur::class);
    }

    /** @return list<int> */
    public function findBadgeIdsForUser(User $user): array
    {
        /** @var list<int|string> $ids */
        $ids = $this->createQueryBuilder('b')
            ->select('IDENTITY(b.badge)')
            ->andWhere('b.utilisateur = :user')
            ->setParameter('user', $user)
            ->getQuery()
            ->getSingleColumnResult();

        return array_map(intval(...), $ids);
    }

    /** @return list<BadgeUtilisateur> */
    public function findForUser(User $user): array
    {
        /** @var list<BadgeUtilisateur> $rows */
        $rows = $this->createQueryBuilder('b')
            ->join('b.badge', 'badge')->addSelect('badge')
            ->andWhere('b.utilisateur = :user')
            ->setParameter('user', $user)
            ->orderBy('b.obtenuLe', 'DESC')
            ->getQuery()
            ->getResult();

        return $rows;
    }

    public function removeFor(User $user, Badge $badge): void
    {
        $this->createQueryBuilder('b')
            ->delete()
            ->andWhere('b.utilisateur = :user')
            ->andWhere('b.badge = :badge')
            ->setParameter('user', $user)
            ->setParameter('badge', $badge)
            ->getQuery()
            ->execute();
    }
}
