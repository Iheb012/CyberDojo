<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\ProgressionJoueur;
use App\Entity\User;
use App\Model\ScoreboardRow;
use App\Repository\PremierSangRepository;
use App\Repository\ProgressionJoueurRepository;
use App\Repository\ResolutionRepository;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\DBAL\LockMode;

final class ScoreService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ProgressionJoueurRepository $progressions,
        private readonly ResolutionRepository $resolutions,
        private readonly PremierSangRepository $premiers,
        private readonly BeltService $belts,
    ) {
    }

    public function getOrCreate(User $user): ProgressionJoueur
    {
        $progress = $this->progressions->findForUser($user);
        if ($progress instanceof ProgressionJoueur) {
            return $progress;
        }

        $progress = new ProgressionJoueur($user);
        $this->em->persist($progress);
        $this->em->flush();

        return $progress;
    }

    public function lock(ProgressionJoueur $progression): void
    {
        if ($this->em->getConnection()->getDatabasePlatform() instanceof SQLitePlatform) {
            return;
        }

        $this->em->lock($progression, LockMode::PESSIMISTIC_WRITE);
        $this->em->refresh($progression);
    }

    public function pointsOf(User $user): int
    {
        return $this->progressions->findForUser($user)?->getPoints() ?? 0;
    }

    public function solvedCount(User $user): int
    {
        return $this->resolutions->countForUser($user);
    }

    public function rankOf(User $user): ?int
    {
        foreach ($this->leaderboard() as $row) {
            if ($row->user->getId() === $user->getId()) {
                return $row->rank;
            }
        }

        return null;
    }

    /** @return list<ScoreboardRow> */
    public function leaderboard(): array
    {
        $solves = $this->resolutions->countGroupedByUser();
        $firstBloods = array_fill_keys($this->premiers->userIds(), true);
        $rows = [];

        foreach ($this->progressions->findLeaderboard() as $progress) {
            $user = $progress->getUtilisateur();
            $id = (int) $user->getId();
            $rows[] = [
                'user' => $user,
                'points' => $progress->getPoints(),
                'solves' => $solves[$id] ?? 0,
                'firstBlood' => isset($firstBloods[$id]),
            ];
        }

        usort($rows, static function (array $a, array $b): int {
            return [$b['points'], $b['solves'], $a['user']->getPseudo()]
                <=> [$a['points'], $a['solves'], $b['user']->getPseudo()];
        });

        $ranked = [];
        foreach ($rows as $index => $row) {
            $ranked[] = new ScoreboardRow(
                $index + 1,
                $row['user'],
                $row['points'],
                $row['solves'],
                $this->belts->forPoints($row['points']),
                $row['firstBlood'],
            );
        }

        return $ranked;
    }
}
