<?php

namespace App\Repository;

use App\Entity\CtfFeedback;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<CtfFeedback> */
class CtfFeedbackRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CtfFeedback::class);
    }

    /** @return list<CtfFeedback> */
    public function deLAuteur(User $auteur, int $limite = 5): array
    {
        return $this->findBy(['auteur' => $auteur], ['createdAt' => 'DESC', 'id' => 'DESC'], $limite);
    }

    /** @return list<CtfFeedback> */
    public function recents(int $limite = 10): array
    {
        return $this->findBy([], ['createdAt' => 'DESC', 'id' => 'DESC'], $limite);
    }

    /** @return array{nombre: int, moyenne: float|null} */
    public function resume(): array
    {
        $row = $this->createQueryBuilder('f')->select('COUNT(f.id) AS n', 'AVG(f.note) AS m')->getQuery()->getSingleResult();

        return ['nombre' => (int) $row['n'], 'moyenne' => null === $row['m'] ? null : round((float) $row['m'], 1)];
    }

    public function nombreDepuis(User $auteur, \DateTimeImmutable $depuis): int
    {
        return (int) $this->createQueryBuilder('f')
            ->select('COUNT(f.id)')
            ->andWhere('f.auteur = :a')->andWhere('f.createdAt >= :d')
            ->setParameter('a', $auteur)->setParameter('d', $depuis)
            ->getQuery()->getSingleScalarResult();
    }
}
