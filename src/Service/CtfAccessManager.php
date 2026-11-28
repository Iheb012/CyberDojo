<?php

namespace App\Service;

use App\Entity\Ctf;
use App\Entity\ParticipationCtf;
use App\Entity\User;
use App\Repository\ParticipationCtfRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

/**
 * Gère l'accès à une CTF donnée.
 *
 * Un invité externe reçoit un token stocké en session et indexé par l'identifiant
 * de la CTF : ce token n'ouvre que cette mission-ci, jamais une autre.
 */
final class CtfAccessManager
{
    private const SESSION_KEY = 'ctf_guest_tokens';

    public function __construct(
        private readonly Security $security,
        private readonly RequestStack $requestStack,
        private readonly ParticipationCtfRepository $participations,
        private readonly CtfEligibility $eligibility,
    ) {
    }

    public function getParticipation(Ctf $ctf): ?ParticipationCtf
    {
        $user = $this->security->getUser();

        if ($user instanceof User) {
            $participation = $this->participations->findForUser($user, $ctf);
            if ($participation !== null) {
                return $participation;
            }

            foreach ($user->getEquipes() as $equipe) {
                $participation = $this->participations->findForEquipe($equipe, $ctf);
                if ($participation !== null) {
                    return $participation;
                }
            }
        }

        $token = $this->getGuestToken($ctf);
        if ($token !== null) {
            $participation = $this->participations->findByGuestToken($token);
            if ($participation !== null
                && $participation->getCtf() !== null
                && $participation->getCtf()->getId() === $ctf->getId()
            ) {
                return $participation;
            }
        }

        return null;
    }

    public function peutVoir(Ctf $ctf): bool
    {
        if (!$ctf->isActif()) {
            return false;
        }

        $user = $this->security->getUser();

        // Admin et agents ayant validé tout le parcours : accès aux missions actives.
        if ($user instanceof User && ($user->estAdmin() || $this->eligibility->peutCreer($user))) {
            return true;
        }

        // Un invité externe (même connecté comme simple membre) n'ouvre QUE la CTF
        // pour laquelle il détient un token de session : Trainee_02, sans invitation,
        // reste donc bloqué sur toutes les missions.
        $token = $this->getGuestToken($ctf);
        if ($token !== null) {
            $participation = $this->participations->findByGuestToken($token);
            if ($participation !== null
                && $participation->getCtf() !== null
                && $participation->getCtf()->getId() === $ctf->getId()
            ) {
                return true;
            }
        }

        return false;
    }

    /** Vrai si l'agent connecté est autorisé à jouer les CTF (admin ou parcours complet). */
    public function peutJouer(): bool
    {
        $user = $this->security->getUser();

        return $user instanceof User
            && ($user->estAdmin() || $this->eligibility->peutCreer($user));
    }

    public function getGuestToken(Ctf $ctf): ?string
    {
        $session = $this->getSession();
        if ($session === null || $ctf->getId() === null) {
            return null;
        }

        /** @var array<int, string> $tokens */
        $tokens = $session->get(self::SESSION_KEY, []);

        return $tokens[$ctf->getId()] ?? null;
    }

    public function setGuestToken(Ctf $ctf, string $token): void
    {
        $session = $this->getSession();
        if ($session === null || $ctf->getId() === null) {
            return;
        }

        /** @var array<int, string> $tokens */
        $tokens = $session->get(self::SESSION_KEY, []);
        $tokens[$ctf->getId()] = $token;
        $session->set(self::SESSION_KEY, $tokens);
    }

    public function getCurrentUser(): ?User
    {
        $user = $this->security->getUser();

        return $user instanceof User ? $user : null;
    }

    private function getSession(): ?SessionInterface
    {
        $request = $this->requestStack->getCurrentRequest();

        return $request !== null && $request->hasSession() ? $request->getSession() : null;
    }
}
