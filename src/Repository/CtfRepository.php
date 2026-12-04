<?php

namespace App\Repository;

use App\Entity\Ctf;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Ctf> */
class CtfRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Ctf::class);
    }

    /**
     * Toutes les missions publiées avec leurs défis (une seule requête, pas de N+1).
     *
     * @return list<Ctf>
     */
    public function findPubliees(): array
    {
        return $this->createQueryBuilder('c')
            ->addSelect('d')
            ->leftJoin('c.defis', 'd')
            ->orderBy('c.publieLe', 'ASC')->addOrderBy('c.id', 'ASC')->addOrderBy('d.position', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /** @return list<Ctf> dernières missions publiées (annonces) */
    public function dernieresPubliees(int $limite = 8): array
    {
        return $this->createQueryBuilder('c')
            ->orderBy('c.publieLe', 'DESC')->addOrderBy('c.id', 'DESC')
            ->setMaxResults($limite)->getQuery()->getResult();
    }
}
