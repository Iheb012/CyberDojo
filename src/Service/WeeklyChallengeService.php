<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Challenge;
use App\Entity\DefiSemaine;
use App\Repository\DefiSemaineRepository;

final class WeeklyChallengeService
{
    public function __construct(private readonly DefiSemaineRepository $defis)
    {
    }

    public function current(?\DateTimeImmutable $at = null): ?DefiSemaine
    {
        return $this->defis->findActiveAt($at ?? new \DateTimeImmutable());
    }

    public function isWeekly(Challenge $challenge, ?\DateTimeImmutable $at = null): bool
    {
        $current = $this->current($at);
        $target = $current?->getChallenge();

        return $target !== null && $challenge->getId() !== null && $target->getId() === $challenge->getId();
    }

    public function awardedPoints(Challenge $challenge, ?\DateTimeImmutable $at = null): int
    {
        $points = $challenge->getPoints();

        return $this->isWeekly($challenge, $at) ? (int) round($points * 1.5) : $points;
    }

    public function overlaps(DefiSemaine $defi): bool
    {
        return $this->defis->findOverlapping($defi->getDebut(), $defi->getFin(), $defi->getId()) !== [];
    }
}
