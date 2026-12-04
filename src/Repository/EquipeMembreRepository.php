<?php

namespace App\Repository;

use App\Entity\EquipeMembre;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<EquipeMembre> */
class EquipeMembreRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EquipeMembre::class);
    }

    /** L'appartenance en cours du joueur (un joueur est dans une seule équipe à la fois). */
    public function findActif(User $user): ?EquipeMembre
    {
        return $this->createQueryBuilder('m')
            ->andWhere('m.user = :user')->andWhere('m.quitteLe IS NULL')
            ->setParameter('user', $user)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Noms des équipes rejointes, de la plus ancienne à la plus récente, sans doublon.
     *
     * @return list<string>
     */
    public function nomsEquipesRejointes(User $user): array
    {
        $rows = $this->createQueryBuilder('m')
            ->select('e.nom AS nom')
            ->join('m.equipe', 'e')
            ->andWhere('m.user = :user')->setParameter('user', $user)
            ->orderBy('m.rejointLe', 'ASC')
            ->getQuery()
            ->getScalarResult();

        return array_values(array_unique(array_column($rows, 'nom')));
    }

    public function estCapitaine(User $user): bool
    {
        return (int) $this->createQueryBuilder('m')
            ->select('COUNT(m.id)')
            ->andWhere('m.user = :user')->andWhere("m.role = 'capitaine'")
            ->setParameter('user', $user)
            ->getQuery()
            ->getSingleScalarResult() > 0;
    }
}
