<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Challenge;
use App\Entity\Resolution;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Resolution> */
class ResolutionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Resolution::class);
    }

    public function findOneByUserAndChallenge(User $user, Challenge $challenge): ?Resolution
    {
        return $this->findOneBy(['utilisateur' => $user, 'challenge' => $challenge]);
    }

    /** @return list<int> */
    public function findSolvedChallengeIds(User $user): array
    {
        /** @var list<int|string> $ids */
        $ids = $this->createQueryBuilder('r')
            ->select('IDENTITY(r.challenge)')
            ->andWhere('r.utilisateur = :user')
            ->setParameter('user', $user)
            ->getQuery()
            ->getSingleColumnResult();

        return array_map(intval(...), $ids);
    }

    public function countForUser(User $user): int
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->andWhere('r.utilisateur = :user')
            ->setParameter('user', $user)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /** @return array<int, int> */
    public function countGroupedByUser(): array
    {
        /** @var list<array{userId: int|string, total: int|string}> $rows */
        $rows = $this->createQueryBuilder('r')
            ->select('IDENTITY(r.utilisateur) AS userId', 'COUNT(r.id) AS total')
            ->groupBy('r.utilisateur')
            ->getQuery()
            ->getArrayResult();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['userId']] = (int) $row['total'];
        }

        return $map;
    }
}
