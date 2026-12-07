<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\DefiSemaine;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<DefiSemaine> */
class DefiSemaineRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DefiSemaine::class);
    }

    public function findActiveAt(\DateTimeImmutable $at): ?DefiSemaine
    {
        /** @var DefiSemaine|null $defi */
        $defi = $this->createQueryBuilder('d')
            ->join('d.challenge', 'c')->addSelect('c')
            ->andWhere('d.debut <= :at')
            ->andWhere('d.fin >= :at')
            ->setParameter('at', $at)
            ->orderBy('d.debut', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $defi;
    }

    /** @return list<DefiSemaine> */
    public function findOverlapping(\DateTimeImmutable $start, \DateTimeImmutable $end, ?int $ignoreId): array
    {
        $qb = $this->createQueryBuilder('d')
            ->andWhere('d.debut < :end')
            ->andWhere('d.fin > :start')
            ->setParameter('start', $start)
            ->setParameter('end', $end);

        if ($ignoreId !== null) {
            $qb->andWhere('d.id != :id')->setParameter('id', $ignoreId);
        }

        /** @var list<DefiSemaine> $rows */
        $rows = $qb->getQuery()->getResult();

        return $rows;
    }

    /** @return list<DefiSemaine> */
    public function findRecent(): array
    {
        /** @var list<DefiSemaine> $rows */
        $rows = $this->createQueryBuilder('d')
            ->join('d.challenge', 'c')->addSelect('c')
            ->orderBy('d.debut', 'DESC')
            ->setMaxResults(20)
            ->getQuery()
            ->getResult();

        return $rows;
    }
}
