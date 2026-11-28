<?php

namespace App\Repository;

use App\Entity\Challenge;
use App\Entity\Soumission;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Soumission> */
class SoumissionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Soumission::class);
    }

    public function aResolu(User $user, Challenge $challenge): bool
    {
        return $this->count([
            'user' => $user,
            'challenge' => $challenge,
            'correct' => true,
        ]) > 0;
    }

    /** @return list<int> */
    public function findIdsResolus(User $user): array
    {
        $rows = $this->createQueryBuilder('s')
            ->select('IDENTITY(s.challenge) AS challenge_id')
            ->andWhere('s.user = :user')
            ->andWhere('s.correct = true')
            ->setParameter('user', $user)
            ->getQuery()
            ->getScalarResult();

        return array_map(static fn (array $row): int => (int) $row['challenge_id'], $rows);
    }
}
