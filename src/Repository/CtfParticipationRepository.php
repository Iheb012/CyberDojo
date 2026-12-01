<?php

namespace App\Repository;

use App\Entity\Ctf;
use App\Entity\CtfParticipation;
use App\Entity\User;
use App\Enum\CtfStatut;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<CtfParticipation> */
class CtfParticipationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CtfParticipation::class);
    }

    public function findOneFor(User $user, Ctf $ctf): ?CtfParticipation
    {
        return $this->findOneBy(['user' => $user, 'ctf' => $ctf]);
    }

    /** @return array<int, CtfParticipation> participations du joueur, indexées par id de mission */
    public function indexeesParCtf(User $user): array
    {
        $index = [];
        foreach ($this->findBy(['user' => $user]) as $participation) {
            $index[(int) $participation->getCtf()?->getId()] = $participation;
        }

        return $index;
    }

    /**
     * Statistiques de la page « Mon bureau ».
     *
     * @return array{participes: int, victoires: int, rangMoyen: float|null, plusCourte: int|null}
     */
    public function statistiques(User $user): array
    {
        $rows = $this->findBy(['user' => $user]);
        $termines = array_filter($rows, static fn (CtfParticipation $p): bool => CtfStatut::Termine === $p->getStatut());
        $rangs = array_filter(array_map(static fn (CtfParticipation $p): ?int => $p->getRang(), $termines));
        $durees = array_filter(array_map(static fn (CtfParticipation $p): ?int => $p->dureeSecondes(), $termines), static fn (?int $d): bool => null !== $d);

        return [
            'participes' => \count($rows),
            'victoires' => \count(array_filter($termines, static fn (CtfParticipation $p): bool => 1 === $p->getRang())),
            'rangMoyen' => $rangs ? round(array_sum($rangs) / \count($rangs), 1) : null,
            'plusCourte' => $durees ? min($durees) : null,
        ];
    }

    public function nombreTermines(User $user): int
    {
        return (int) $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->andWhere('p.user = :user')->andWhere('p.statut = :statut')
            ->setParameter('user', $user)->setParameter('statut', CtfStatut::Termine)
            ->getQuery()->getSingleScalarResult();
    }

    public function nombreTerminesAvant(Ctf $ctf): int
    {
        return (int) $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->andWhere('p.ctf = :ctf')->andWhere('p.statut = :statut')
            ->setParameter('ctf', $ctf)->setParameter('statut', CtfStatut::Termine)
            ->getQuery()->getSingleScalarResult();
    }

    /**
     * Classement d'une mission : points décroissants, puis premier arrivé.
     *
     * @return list<CtfParticipation>
     */
    public function classement(Ctf $ctf): array
    {
        return $this->createQueryBuilder('p')
            ->addSelect('u')->join('p.user', 'u')
            ->andWhere('p.ctf = :ctf')->setParameter('ctf', $ctf)
            ->orderBy('p.points', 'DESC')->addOrderBy('p.debuteLe', 'ASC')
            ->getQuery()->getResult();
    }
}
