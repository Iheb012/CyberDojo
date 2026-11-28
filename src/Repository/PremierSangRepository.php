<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\PremierSang;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<PremierSang> */
class PremierSangRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PremierSang::class);
    }

    public function countForUser(User $user): int
    {
        return (int) $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->andWhere('p.utilisateur = :user')
            ->setParameter('user', $user)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /** @return list<int> */
    public function userIds(): array
    {
        /** @var list<int|string> $ids */
        $ids = $this->createQueryBuilder('p')
            ->select('DISTINCT IDENTITY(p.utilisateur)')
            ->getQuery()
            ->getSingleColumnResult();

        return array_map(intval(...), $ids);
    }
}
