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

    /** @return array<int, int> poste => id du joueur, pour les missions en cours et non expirées */
    public function postesOccupes(): array
    {
        $rows = $this->createQueryBuilder('p')
            ->select('p.poste AS poste', 'IDENTITY(p.user) AS uid')
            ->join('p.ctf', 'c')
            ->andWhere('p.poste IS NOT NULL')->andWhere('p.statut = :statut')
            ->andWhere('c.finLe IS NULL OR c.finLe > :now')
            ->setParameter('statut', CtfStatut::EnCours->value)->setParameter('now', new \DateTimeImmutable())
            ->getQuery()->getArrayResult();

        $occupes = [];
        foreach ($rows as $row) {
            $occupes[(int) $row['poste']] = (int) $row['uid'];
        }

        return $occupes;
    }

    /** Participation en cours du joueur sur ce poste (même si la mission vient d'expirer : l'arène affiche alors « Time is up »). */
    public function enCoursSurPoste(User $user, int $poste): ?CtfParticipation
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.user = :u')->andWhere('p.poste = :poste')->andWhere('p.statut = :statut')
            ->setParameter('u', $user)->setParameter('poste', $poste)->setParameter('statut', CtfStatut::EnCours->value)
            ->orderBy('p.id', 'DESC')->setMaxResults(1)->getQuery()->getOneOrNullResult();
    }

    /** @return list<int> postes du joueur dans des missions en cours et non expirées */
    public function postesDuJoueur(User $user): array
    {
        $rows = $this->createQueryBuilder('p')
            ->select('p.poste AS poste')
            ->join('p.ctf', 'c')
            ->andWhere('p.user = :u')->andWhere('p.poste IS NOT NULL')->andWhere('p.statut = :statut')
            ->andWhere('c.finLe IS NULL OR c.finLe > :now')
            ->setParameter('u', $user)->setParameter('statut', CtfStatut::EnCours->value)->setParameter('now', new \DateTimeImmutable())
            ->orderBy('p.poste', 'ASC')->getQuery()->getArrayResult();

        return array_map(static fn (array $r): int => (int) $r['poste'], $rows);
    }

    /** Plus petit id parmi les participations actives qui occupent ce poste (départage deux attributions simultanées). */
    public function premierOccupant(int $poste): ?int
    {
        $id = $this->createQueryBuilder('p')
            ->select('MIN(p.id)')
            ->join('p.ctf', 'c')
            ->andWhere('p.poste = :poste')->andWhere('p.statut = :statut')
            ->andWhere('c.finLe IS NULL OR c.finLe > :now')
            ->setParameter('poste', $poste)->setParameter('statut', CtfStatut::EnCours->value)->setParameter('now', new \DateTimeImmutable())
            ->getQuery()->getSingleScalarResult();

        return null === $id ? null : (int) $id;
    }
}
