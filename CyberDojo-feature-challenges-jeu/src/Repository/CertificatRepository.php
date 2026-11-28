<?php

namespace App\Repository;

use App\Entity\Certificat;
use App\Entity\Cours;
use App\Entity\Ctf;
use App\Entity\Equipe;
use App\Entity\User;
use App\Enum\TypeCertificat;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Certificat> */
class CertificatRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Certificat::class);
    }

    public function findForCours(User $user, Cours $cours): ?Certificat
    {
        return $this->findOneBy([
            'destinataire' => $user,
            'cours' => $cours,
            'type' => TypeCertificat::Cours,
        ]);
    }

    public function findForCtfSolo(User $user, Ctf $ctf): ?Certificat
    {
        return $this->findOneBy([
            'destinataire' => $user,
            'ctf' => $ctf,
            'equipe' => null,
            'type' => TypeCertificat::Ctf,
        ]);
    }

    public function findForCtfEquipe(Equipe $equipe, Ctf $ctf): ?Certificat
    {
        return $this->findOneBy([
            'equipe' => $equipe,
            'ctf' => $ctf,
            'type' => TypeCertificat::Ctf,
        ]);
    }

    /** @return list<Certificat> */
    public function findRecents(int $limit = 12): array
    {
        return $this->findBy([], ['delivreLe' => 'DESC'], $limit);
    }

    /**
     * Certificats consultables par un agent : les siens et ceux des équipes dont il est membre.
     * Le DISTINCT évite les doublons lorsque plusieurs membres d'une même équipe sont joint.
     *
     * @return list<Certificat>
     */
    public function findForUser(User $user): array
    {
        return $this->createQueryBuilder('c')
            ->distinct()
            ->leftJoin('c.equipe', 'e')
            ->leftJoin('e.membres', 'm')
            ->andWhere('c.destinataire = :user OR m = :user')
            ->setParameter('user', $user)
            ->addOrderBy('c.delivreLe', 'DESC')
            ->addOrderBy('c.code', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /** Certificat autorisé pour cet agent, ou null (contrôle d'accès par code). */
    public function findOneForUserByCode(User $user, string $code): ?Certificat
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.equipe', 'e')
            ->leftJoin('e.membres', 'm')
            ->andWhere('c.code = :code')
            ->andWhere('c.destinataire = :user OR m = :user')
            ->setParameter('code', $code)
            ->setParameter('user', $user)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
