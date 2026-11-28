<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Challenge;
use App\Entity\Soumission;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Soumission> */
class SoumissionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Soumission::class);
    }

    /** @return list<Soumission> */
    public function findForUserAndChallenge(User $user, Challenge $challenge): array
    {
        /** @var list<Soumission> $rows */
        $rows = $this->createQueryBuilder('s')
            ->andWhere('s.utilisateur = :user')
            ->andWhere('s.challenge = :challenge')
            ->setParameter('user', $user)
            ->setParameter('challenge', $challenge)
            ->orderBy('s.creeeLe', 'DESC')
            ->setMaxResults(30)
            ->getQuery()
            ->getResult();

        return $rows;
    }

    /** @return list<Soumission> */
    public function search(?string $pseudo, ?int $challengeId): array
    {
        $qb = $this->createQueryBuilder('s')
            ->join('s.utilisateur', 'u')->addSelect('u')
            ->join('s.challenge', 'c')->addSelect('c')
            ->orderBy('s.creeeLe', 'DESC')
            ->setMaxResults(200);

        if ($pseudo !== null && $pseudo !== '') {
            $qb->andWhere('LOWER(u.pseudo) LIKE :pseudo')
                ->setParameter('pseudo', '%'.addcslashes(mb_strtolower($pseudo), '%_\\').'%');
        }

        if ($challengeId !== null) {
            $qb->andWhere('c.id = :cid')->setParameter('cid', $challengeId);
        }

        /** @var list<Soumission> $rows */
        $rows = $qb->getQuery()->getResult();

        return $rows;
    }

    /** @return list<Soumission> */
    public function findSince(\DateTimeImmutable $since): array
    {
        /** @var list<Soumission> $rows */
        $rows = $this->createQueryBuilder('s')
            ->andWhere('s.creeeLe >= :since')
            ->setParameter('since', $since)
            ->orderBy('s.creeeLe', 'ASC')
            ->getQuery()
            ->getResult();

        return $rows;
    }

    /** @return list<Soumission> */
    public function findCorrectFor(User $user, Challenge $challenge): array
    {
        /** @var list<Soumission> $rows */
        $rows = $this->createQueryBuilder('s')
            ->andWhere('s.utilisateur = :user')
            ->andWhere('s.challenge = :challenge')
            ->andWhere('s.correcte = true')
            ->andWhere('s.annulee = false')
            ->setParameter('user', $user)
            ->setParameter('challenge', $challenge)
            ->getQuery()
            ->getResult();

        return $rows;
    }
}
