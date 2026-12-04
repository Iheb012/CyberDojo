<?php

namespace App\Repository;

use App\Entity\Ctf;
use App\Entity\CtfDefi;
use App\Entity\CtfSoumission;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<CtfSoumission> */
class CtfSoumissionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CtfSoumission::class);
    }

    /** @return array<int, true> id de défi => true, pour les défis déjà résolus par le joueur dans la mission */
    public function defisResolus(User $user, Ctf $ctf): array
    {
        $rows = $this->createQueryBuilder('s')
            ->select('IDENTITY(s.defi) AS did')
            ->join('s.defi', 'd')
            ->andWhere('s.user = :user')->andWhere('d.ctf = :ctf')->andWhere('s.correct = true')
            ->setParameter('user', $user)->setParameter('ctf', $ctf)
            ->getQuery()->getScalarResult();

        $ids = [];
        foreach ($rows as $row) {
            $ids[(int) $row['did']] = true;
        }

        return $ids;
    }

    public function estResolu(User $user, CtfDefi $defi): bool
    {
        return (int) $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->andWhere('s.user = :user')->andWhere('s.defi = :defi')->andWhere('s.correct = true')
            ->setParameter('user', $user)->setParameter('defi', $defi)
            ->getQuery()->getSingleScalarResult() > 0;
    }

    /** Nombre de joueurs différents ayant résolu le défi. */
    public function nombreResolutions(CtfDefi $defi): int
    {
        return (int) $this->createQueryBuilder('s')
            ->select('COUNT(DISTINCT s.user)')
            ->andWhere('s.defi = :defi')->andWhere('s.correct = true')
            ->setParameter('defi', $defi)
            ->getQuery()->getSingleScalarResult();
    }

    /**
     * Nombre de joueurs ayant résolu chaque défi de la mission, en une requête.
     *
     * @return array<int, int> id de défi => nombre de résolutions
     */
    public function resolutionsParDefi(Ctf $ctf): array
    {
        $rows = $this->createQueryBuilder('s')
            ->select('IDENTITY(s.defi) AS did', 'COUNT(DISTINCT s.user) AS n')
            ->join('s.defi', 'd')
            ->andWhere('d.ctf = :ctf')->andWhere('s.correct = true')
            ->groupBy('s.defi')
            ->setParameter('ctf', $ctf)
            ->getQuery()->getScalarResult();

        $comptes = [];
        foreach ($rows as $row) {
            $comptes[(int) $row['did']] = (int) $row['n'];
        }

        return $comptes;
    }

    /**
     * Défis de la mission résolus par au moins un des joueurs (progression d'une équipe).
     *
     * @param list<User> $users
     *
     * @return array<int, true>
     */
    public function defisResolusPar(array $users, Ctf $ctf): array
    {
        if ([] === $users) {
            return [];
        }
        $rows = $this->createQueryBuilder('s')
            ->select('DISTINCT IDENTITY(s.defi) AS did')
            ->join('s.defi', 'd')
            ->andWhere('s.user IN (:users)')->andWhere('d.ctf = :ctf')->andWhere('s.correct = true')
            ->setParameter('users', $users)->setParameter('ctf', $ctf)
            ->getQuery()->getScalarResult();

        $ids = [];
        foreach ($rows as $row) {
            $ids[(int) $row['did']] = true;
        }

        return $ids;
    }

    /**
     * Meilleurs joueurs depuis $depuis : points des défis résolus (une résolution par joueur et par défi).
     *
     * @return list<array{user: User, points: int, defis: int}>
     */
    public function classementDepuis(\DateTimeImmutable $depuis, int $limite = 6): array
    {
        $rows = $this->createQueryBuilder('s')
            ->select('IDENTITY(s.user) AS uid', 'SUM(d.points) AS pts', 'COUNT(s.id) AS n', 'MIN(s.createdAt) AS premier')
            ->join('s.defi', 'd')
            ->andWhere('s.correct = true')->andWhere('s.createdAt >= :depuis')
            ->setParameter('depuis', $depuis)
            ->groupBy('s.user')
            ->orderBy('pts', 'DESC')->addOrderBy('premier', 'ASC')
            ->setMaxResults($limite)
            ->getQuery()->getArrayResult();

        $em = $this->getEntityManager();
        $out = [];
        foreach ($rows as $row) {
            $user = $em->find(User::class, (int) $row['uid']);
            if (null !== $user) {
                $out[] = ['user' => $user, 'points' => (int) $row['pts'], 'defis' => (int) $row['n']];
            }
        }

        return $out;
    }
}
