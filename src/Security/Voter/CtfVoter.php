<?php

namespace App\Security\Voter;

use App\Entity\Ctf;
use App\Entity\User;
use App\Repository\CtfParticipationRepository;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * CTF_CONSTRUIRE : construire une mission est réservé aux joueurs qui en ont terminé une
 * (« Vous avez validé le parcours ») et aux administrateurs.
 * CTF_JOUER : toute mission publiée est jouable par un joueur connecté.
 *
 * @extends Voter<string, Ctf|null>
 */
final class CtfVoter extends Voter
{
    public const CONSTRUIRE = 'CTF_CONSTRUIRE';
    public const JOUER = 'CTF_JOUER';

    public function __construct(private readonly CtfParticipationRepository $participations)
    {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::CONSTRUIRE === $attribute || (self::JOUER === $attribute && $subject instanceof Ctf);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        return match ($attribute) {
            self::JOUER => true,
            self::CONSTRUIRE => \in_array('ROLE_ADMIN', $user->getRoles(), true) || $this->participations->nombreTermines($user) > 0,
            default => false,
        };
    }
}
