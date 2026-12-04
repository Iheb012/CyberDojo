<?php

namespace App\Repository;

use App\Entity\ProfilCtf;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<ProfilCtf> */
class ProfilCtfRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ProfilCtf::class);
    }

    public function findOneByUser(User $user): ?ProfilCtf
    {
        return $this->findOneBy(['user' => $user]);
    }
}
