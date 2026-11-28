<?php

namespace App\Security\Voter;

use App\Entity\Ctf;
use App\Service\CtfAccessManager;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/** Contrôle l'accès à une CTF : créateur, membre inscrit ou invité muni du token de cette CTF. */
final class CtfVoter extends Voter
{
    public const VIEW = 'CTF_VIEW';
    public const PARTICIPATE = 'CTF_PARTICIPATE';

    public function __construct(private readonly CtfAccessManager $access)
    {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::PARTICIPATE], true) && $subject instanceof Ctf;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $ctf = $subject;
        if (!$ctf instanceof Ctf || !$this->access->peutVoir($ctf)) {
            return false;
        }

        if ($attribute === self::VIEW) {
            return true;
        }

        return $this->access->getParticipation($ctf) !== null;
    }
}
