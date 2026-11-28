<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\User;
use App\Model\TeamRanking;
use App\Repository\ProgressionJoueurRepository;
use App\Repository\ResolutionRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Lecture seule du classement équipes.
 * N'implémente aucune règle métier du module Équipe : il agrège les points
 * du Module B si l'entité App\Entity\Equipe est présente.
 */
final class TeamScoreboardProvider
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ProgressionJoueurRepository $progressions,
        private readonly ResolutionRepository $resolutions,
    ) {
    }

    public function isAvailable(): bool
    {
        return class_exists(\App\Entity\Equipe::class)
            && !$this->em->getMetadataFactory()->isTransient(\App\Entity\Equipe::class);
    }

    /** @return list<TeamRanking> */
    public function ranking(): array
    {
        if (!$this->isAvailable()) {
            return [];
        }

        $metadata = $this->em->getClassMetadata(\App\Entity\Equipe::class);
        $nameField = null;
        foreach (['nom', 'name', 'titre'] as $candidate) {
            if ($metadata->hasField($candidate)) {
                $nameField = $candidate;
                break;
            }
        }

        $membersField = null;
        foreach ($metadata->getAssociationMappings() as $field => $mapping) {
            if ($mapping->targetEntity !== User::class) {
                continue;
            }
            if ($metadata->isCollectionValuedAssociation($field)) {
                $membersField = $field;
                break;
            }
        }

        if ($nameField === null || $membersField === null) {
            return [];
        }

        $pointsByUser = [];
        foreach ($this->progressions->findLeaderboard() as $progress) {
            $pointsByUser[(int) $progress->getUtilisateur()->getId()] = $progress->getPoints();
        }
        $solvesByUser = $this->resolutions->countGroupedByUser();

        /** @var list<object> $teams */
        $teams = $this->em->createQuery('SELECT e FROM App\Entity\Equipe e')->getResult();
        $rows = [];
        foreach ($teams as $team) {
            $members = $metadata->getFieldValue($team, $membersField);
            $points = 0;
            $solves = 0;
            $count = 0;
            if (is_iterable($members)) {
                foreach ($members as $member) {
                    if (!$member instanceof User || $member->getId() === null) {
                        continue;
                    }
                    ++$count;
                    $points += $pointsByUser[$member->getId()] ?? 0;
                    $solves += $solvesByUser[$member->getId()] ?? 0;
                }
            }

            $name = $metadata->getFieldValue($team, $nameField);
            $rows[] = [
                'name' => is_string($name) && $name !== '' ? $name : 'Équipe',
                'points' => $points,
                'members' => $count,
                'solves' => $solves,
            ];
        }

        usort($rows, static fn (array $a, array $b): int => [$b['points'], $b['solves'], $a['name']] <=> [$a['points'], $a['solves'], $b['name']]);

        $ranked = [];
        foreach ($rows as $index => $row) {
            $ranked[] = new TeamRanking($index + 1, $row['name'], $row['points'], $row['members'], $row['solves']);
        }

        return $ranked;
    }
}
