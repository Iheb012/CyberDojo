<?php

<<<<<<< HEAD
declare(strict_types=1);

namespace App\Repository;

use App\Entity\Challenge;
use App\Enum\Difficulty;
=======
namespace App\Repository;

use App\Entity\Challenge;
>>>>>>> origin/feature/challange
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Challenge> */
class ChallengeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Challenge::class);
    }
<<<<<<< HEAD

    /**
     * @return list<Challenge>
     */
    public function findActiveFiltered(?string $categorie, ?Difficulty $difficulte, ?string $recherche): array
    {
        $qb = $this->createQueryBuilder('c')
            ->andWhere('c.actif = true')
            ->orderBy('c.creeLe', 'DESC');

        if ($categorie !== null && $categorie !== '') {
            $qb->andWhere('c.categorie = :categorie')->setParameter('categorie', $categorie);
        }

        if ($difficulte !== null) {
            $qb->andWhere('c.difficulte = :difficulte')->setParameter('difficulte', $difficulte);
        }

        if ($recherche !== null && $recherche !== '') {
            $qb->andWhere('LOWER(c.titre) LIKE :q')
                ->setParameter('q', '%'.$this->escapeLike(mb_strtolower($recherche)).'%');
        }

        /** @var list<Challenge> $result */
        $result = $qb->getQuery()->getResult();

        return $result;
    }

    /** @return list<string> */
    public function findActiveCategories(): array
    {
        /** @var list<string> $rows */
        $rows = $this->createQueryBuilder('c')
            ->select('DISTINCT c.categorie')
            ->andWhere('c.actif = true')
            ->orderBy('c.categorie', 'ASC')
            ->getQuery()
            ->getSingleColumnResult();

        return $rows;
    }

    public function countActive(): int
    {
        return (int) $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->andWhere('c.actif = true')
            ->getQuery()
            ->getSingleScalarResult();
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '%_\\');
    }
}
=======
}
>>>>>>> origin/feature/challange
