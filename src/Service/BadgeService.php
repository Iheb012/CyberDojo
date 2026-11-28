<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\User;
use App\Enum\BadgeConditionType;
use App\Repository\BadgeRepository;
use App\Repository\BadgeUtilisateurRepository;
use App\Repository\PremierSangRepository;
use Doctrine\ORM\EntityManagerInterface;

final class BadgeService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly BadgeRepository $badges,
        private readonly BadgeUtilisateurRepository $owned,
        private readonly PremierSangRepository $premiers,
    ) {
    }

    /** @return list<string> */
    public function awardForPoints(User $user, int $points): array
    {
        $ownedIds = $this->owned->findBadgeIdsForUser($user);
        $awarded = [];

        foreach ($this->badges->findByType(BadgeConditionType::Points) as $badge) {
            $threshold = $badge->getSeuilPoints();
            if ($threshold === null || $points < $threshold) {
                continue;
            }
            if (in_array((int) $badge->getId(), $ownedIds, true)) {
                continue;
            }

            $this->em->persist(new \App\Entity\BadgeUtilisateur($user, $badge));
            $ownedIds[] = (int) $badge->getId();
            $awarded[] = $badge->getNom();
        }

        return $awarded;
    }

    /** @return list<string> */
    public function awardFirstBlood(User $user): array
    {
        $ownedIds = $this->owned->findBadgeIdsForUser($user);
        $awarded = [];

        foreach ($this->badges->findByType(BadgeConditionType::FirstBlood) as $badge) {
            if (in_array((int) $badge->getId(), $ownedIds, true)) {
                continue;
            }

            $this->em->persist(new \App\Entity\BadgeUtilisateur($user, $badge));
            $awarded[] = $badge->getNom();
        }

        return $awarded;
    }

    public function syncAfterRevoke(User $user, int $points): void
    {
        $ownedIds = $this->owned->findBadgeIdsForUser($user);

        foreach ($this->badges->findByType(BadgeConditionType::Points) as $badge) {
            $threshold = $badge->getSeuilPoints() ?? 0;
            if ($points < $threshold && in_array((int) $badge->getId(), $ownedIds, true)) {
                $this->owned->removeFor($user, $badge);
            }
        }

        if ($this->premiers->countForUser($user) === 0) {
            foreach ($this->badges->findByType(BadgeConditionType::FirstBlood) as $badge) {
                if (in_array((int) $badge->getId(), $ownedIds, true)) {
                    $this->owned->removeFor($user, $badge);
                }
            }
        }
    }
}
