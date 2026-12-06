<?php

namespace App\Repository;

use App\Entity\Equipe;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Equipe> */
class EquipeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Equipe::class);
    }

    public function findOneByCode(string $code): ?Equipe
    {
        return $this->findOneBy(['codeInvitation' => strtoupper(trim($code))]);
    }

    /**
     * Équipes qui ont encore de la place, les plus récentes d'abord.
     *
     * @return list<Equipe>
     */
    public function findOuvertes(int $limite = 10): array
    {
        $equipes = $this->createQueryBuilder('e')
            ->orderBy('e.createdAt', 'DESC')
            ->setMaxResults(50)
            ->getQuery()
            ->getResult();

        return \array_slice(array_values(array_filter($equipes, static fn (Equipe $e): bool => !$e->estPleine() && $e->nombreMembres() > 0)), 0, $limite);
    }

    /**
     * Rang de l'équipe selon le total de points de ses membres actifs (1 = meilleure équipe).
     */
    public function rang(Equipe $equipe): int
    {
        $rows = $this->getEntityManager()->createQuery(
            'SELECT IDENTITY(m.equipe) AS eid, SUM(u.points) AS total
             FROM App\Entity\EquipeMembre m JOIN m.user u
             WHERE m.quitteLe IS NULL
             GROUP BY m.equipe
             ORDER BY total DESC, eid ASC',
        )->getScalarResult();

        foreach ($rows as $i => $row) {
            if ((int) $row['eid'] === $equipe->getId()) {
                return $i + 1;
            }
        }

        return \count($rows) + 1;
    }
}
