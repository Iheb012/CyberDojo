<?php

namespace App\Repository;

use App\Entity\Ctf;
use App\Entity\Equipe;
use App\Entity\ParticipationCtf;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<ParticipationCtf> */
class ParticipationCtfRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ParticipationCtf::class);
    }

    public function findForUser(User $user, Ctf $ctf): ?ParticipationCtf
    {
        return $this->findOneBy(['user' => $user, 'ctf' => $ctf]);
    }

    public function findForEquipe(Equipe $equipe, Ctf $ctf): ?ParticipationCtf
    {
        return $this->findOneBy(['equipe' => $equipe, 'ctf' => $ctf]);
    }

    public function findByGuestToken(string $token): ?ParticipationCtf
    {
        return $this->findOneBy(['guestToken' => $token]);
    }

    public function findByEmailInvite(string $email): array
    {
        return $this->findBy(['emailInvite' => mb_strtolower(trim($email))]);
    }
}
