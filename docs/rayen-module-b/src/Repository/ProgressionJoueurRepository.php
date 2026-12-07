<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ProgressionJoueur;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<ProgressionJoueur> */
class ProgressionJoueurRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ProgressionJoueur::class);
    }

    public function findForUser(User $user): ?ProgressionJoueur
    {
        return $this->findOneBy(['utilisateur' => $user]);
    }

    /** @return list<ProgressionJoueur> */
    public function findLeaderboard(): array
    {
        /** @var list<ProgressionJoueur> $rows */
        $rows = $this->createQueryBuilder('p')
            ->join('p.utilisateur', 'u')->addSelect('u')
            ->orderBy('p.points', 'DESC')
            ->addOrderBy('u.pseudo', 'ASC')
            ->getQuery()
            ->getResult();

        return $rows;
    }
}
