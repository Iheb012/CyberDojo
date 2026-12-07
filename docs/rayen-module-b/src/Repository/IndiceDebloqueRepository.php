<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Challenge;
use App\Entity\IndiceDebloque;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<IndiceDebloque> */
class IndiceDebloqueRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, IndiceDebloque::class);
    }

    public function findOneFor(User $user, Challenge $challenge): ?IndiceDebloque
    {
        return $this->findOneBy(['utilisateur' => $user, 'challenge' => $challenge]);
    }
}
