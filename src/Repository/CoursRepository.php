<?php

namespace App\Repository;

use App\Entity\Cours;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Cours> */
class CoursRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Cours::class);
    }

    /** @return list<Cours> */
    public function findPublies(): array
    {
        return $this->findBy(['publie' => true], ['ordre' => 'ASC', 'id' => 'ASC']);
    }

    public function countPublies(): int
    {
        return (int) $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->andWhere('c.publie = true')
            ->getQuery()
            ->getSingleScalarResult();
    }
}
