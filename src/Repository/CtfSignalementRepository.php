<?php

namespace App\Repository;

use App\Entity\CtfSignalement;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<CtfSignalement> */
class CtfSignalementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CtfSignalement::class);
    }

    /** @return list<CtfSignalement> */
    public function deLAuteur(User $auteur, int $limite = 10): array
    {
        return $this->findBy(['auteur' => $auteur], ['createdAt' => 'DESC', 'id' => 'DESC'], $limite);
    }

    /** @return list<CtfSignalement> */
    public function recents(int $limite = 30): array
    {
        return $this->findBy([], ['createdAt' => 'DESC', 'id' => 'DESC'], $limite);
    }

    /** Tickets créés par ce joueur depuis $depuis (anti-spam). */
    public function nombreDepuis(User $auteur, \DateTimeImmutable $depuis): int
    {
        return (int) $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->andWhere('s.auteur = :a')->andWhere('s.createdAt >= :d')
            ->setParameter('a', $auteur)->setParameter('d', $depuis)
            ->getQuery()->getSingleScalarResult();
    }
}
