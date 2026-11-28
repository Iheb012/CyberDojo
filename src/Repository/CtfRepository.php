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

    /** @return list<Ctf> */
    public function findActives(): array
    {
        return $this->findBy(['actif' => true], ['createdAt' => 'DESC']);
    }
}
