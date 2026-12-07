<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Challenge;
use App\Entity\IndiceDebloque;
use App\Entity\User;
use App\Repository\IndiceDebloqueRepository;
use App\Repository\ResolutionRepository;
use Doctrine\ORM\EntityManagerInterface;

final class HintService
{
    public const UNLOCKED = 'unlocked';
    public const ALREADY = 'already';
    public const INSUFFICIENT = 'insufficient';
    public const NONE = 'none';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly IndiceDebloqueRepository $hints,
        private readonly ResolutionRepository $resolutions,
    ) {
    }

    public function isUnlocked(User $user, Challenge $challenge): bool
    {
        return $this->hints->findOneFor($user, $challenge) instanceof IndiceDebloque;
    }

    public function spentCost(User $user, Challenge $challenge): int
    {
        return $this->hints->findOneFor($user, $challenge)?->getPointsDepenses() ?? 0;
    }

    public function visibleHint(User $user, Challenge $challenge): ?string
    {
        if (!$this->isUnlocked($user, $challenge)) {
            return null;
        }

        return $challenge->getIndice();
    }

    public function unlock(User $user, Challenge $challenge): string
    {
        if (!$challenge->hasIndice()) {
            return self::NONE;
        }

        if ($this->isUnlocked($user, $challenge)) {
            return self::ALREADY;
        }

        return $this->em->wrapInTransaction(function () use ($user, $challenge): string {
            if ($this->isUnlocked($user, $challenge)) {
                return self::ALREADY;
            }

            $alreadySolved = $this->resolutions->findOneByUserAndChallenge($user, $challenge) !== null;
            $cost = $alreadySolved ? 0 : $challenge->getCoutIndice();
            $this->em->persist(new IndiceDebloque($user, $challenge, $cost));

            return self::UNLOCKED;
        });
    }
}
