<?php

namespace App\Repository;

use App\Entity\Challenge;
use App\Entity\Ctf;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Challenge> */
class ChallengeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Challenge::class);
    }

    /** @return list<Challenge> */
    public function findActifs(): array
    {
        return $this->findBy(['actif' => true], ['id' => 'ASC']);
    }

    public function countActifs(): int
    {
        return (int) $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->andWhere('c.actif = true')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /** @return list<Challenge> */
    public function findByCtf(Ctf $ctf): array
    {
        return $this->findBy(['ctf' => $ctf, 'actif' => true], ['id' => 'ASC']);
    }
}
