<?php

namespace App\Service;

use App\Entity\Challenge;
use App\Entity\Course;
use App\Entity\Lab;
use App\Entity\LabSession;
use App\Entity\Module;
use App\Entity\ModuleProgress;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Course flow of a player:
 *
 *   module (read, then marked as done) -> its challenges -> its timed labs
 *
 * A module is open when it is the first of its course or when the previous one
 * is done. Challenges of a module open once the module is done; labs open once
 * every challenge of the module is solved.
 */
final class CourseProgressService
{
    public const LOCKED = 'verrouille';
    public const AVAILABLE = 'disponible';
    public const DONE = 'resolu';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ProgressService $progress,
    ) {
    }

    /** @return array<int, true> module id => true */
    public function completedModuleIds(User $user): array
    {
        $rows = $this->entityManager
            ->createQuery('SELECT IDENTITY(p.module) AS mid FROM App\Entity\ModuleProgress p WHERE p.user = :user')
            ->setParameter('user', $user)
            ->getScalarResult();

        $ids = [];
        foreach ($rows as $row) {
            $ids[(int) $row['mid']] = true;
        }

        return $ids;
    }

    /** @return array<int, true> lab id => true */
    public function solvedLabIds(User $user): array
    {
        $rows = $this->entityManager
            ->createQuery('SELECT DISTINCT IDENTITY(s.lab) AS lid FROM App\Entity\LabSession s WHERE s.user = :user AND s.status = :status')
            ->setParameter('user', $user)
            ->setParameter('status', LabSession::SOLVED)
            ->getScalarResult();

        $ids = [];
        foreach ($rows as $row) {
            $ids[(int) $row['lid']] = true;
        }

        return $ids;
    }

    /** @return list<Module> the modules of a course, in teaching order */
    public function orderedModules(Course $course): array
    {
        $modules = $course->getModules()->toArray();
        usort($modules, static fn (Module $a, Module $b): int => [$a->getOrdre(), $a->getId()] <=> [$b->getOrdre(), $b->getId()]);

        return array_values($modules);
    }

    /** @return list<Challenge> */
    public function activeChallenges(Module $module): array
    {
        $challenges = array_filter($module->getChallenges()->toArray(), static fn (Challenge $c): bool => $c->isActif());
        usort($challenges, static fn (Challenge $a, Challenge $b): int => [$a->getPoints(), $a->getId()] <=> [$b->getPoints(), $b->getId()]);

        return array_values($challenges);
    }

    /** @return list<Lab> */
    public function activeLabs(Module $module): array
    {
        return array_values(array_filter($module->getLabs()->toArray(), static fn (Lab $l): bool => $l->isActif()));
    }

    public function isModuleCompleted(User $user, Module $module, ?array $completed = null): bool
    {
        $completed ??= $this->completedModuleIds($user);

        return isset($completed[$module->getId()]);
    }

    /** A module is open when it is the first of its course or the previous one is done. */
    public function isModuleUnlocked(User $user, Module $module, ?array $completed = null): bool
    {
        $course = $module->getCourse();
        if (null === $course) {
            return true;
        }
        $completed ??= $this->completedModuleIds($user);

        $previous = null;
        foreach ($this->orderedModules($course) as $candidate) {
            if ($candidate->getId() === $module->getId()) {
                return null === $previous || isset($completed[$previous->getId()]);
            }
            $previous = $candidate;
        }

        return true;
    }

    /** Marks the module as done. Returns false when it is still locked. */
    public function completeModule(User $user, Module $module): bool
    {
        $completed = $this->completedModuleIds($user);
        if (!$this->isModuleUnlocked($user, $module, $completed)) {
            return false;
        }
        if (!isset($completed[$module->getId()])) {
            $this->entityManager->persist(new ModuleProgress($user, $module));
            $this->entityManager->flush();
        }

        return true;
    }

    /** Challenges attached to a module open once the module is done. Others are not gated here. */
    public function isChallengeAvailable(User $user, Challenge $challenge): bool
    {
        $module = $challenge->getModule();
        if (null === $module) {
            return true;
        }
        $completed = $this->completedModuleIds($user);

        return $this->isModuleUnlocked($user, $module, $completed) && isset($completed[$module->getId()]);
    }

    public function areChallengesSolved(User $user, Module $module, ?array $solved = null): bool
    {
        $solved ??= $this->progress->solvedIds($user);
        foreach ($this->activeChallenges($module) as $challenge) {
            if (!isset($solved[$challenge->getId()])) {
                return false;
            }
        }

        return true;
    }

    /** Labs open once the module is done and every challenge of the module is solved. */
    public function isLabAvailable(User $user, Lab $lab): bool
    {
        $module = $lab->getModule();
        if (null === $module) {
            return false;
        }

        return $this->isModuleCompleted($user, $module) && $this->areChallengesSolved($user, $module);
    }

    /**
     * Where the player is in a module: "verrouille", "lire", "defis", "lab" or "fini".
     * Used to change the object drawn in the course room (M -> T -> L).
     *
     * @param array{state: string, completed: bool, challengesTotal: int, challengesSolved: int, labsTotal: int, labsSolved: int} $status
     */
    public static function phase(array $status): string
    {
        if (self::LOCKED === $status['state']) {
            return 'verrouille';
        }
        if (!$status['completed']) {
            return 'lire';
        }
        if ($status['challengesSolved'] < $status['challengesTotal']) {
            return 'defis';
        }
        if ($status['labsSolved'] < $status['labsTotal']) {
            return 'lab';
        }

        return 'fini';
    }

    /**
     * @return array{state: string, completed: bool, challengesTotal: int, challengesSolved: int, labsTotal: int, labsSolved: int}
     */
    public function moduleStatus(User $user, Module $module, array $completed, array $solvedChallenges, array $solvedLabs): array
    {
        $challenges = $this->activeChallenges($module);
        $labs = $this->activeLabs($module);
        $challengesSolved = count(array_filter($challenges, static fn (Challenge $c): bool => isset($solvedChallenges[$c->getId()])));
        $labsSolved = count(array_filter($labs, static fn (Lab $l): bool => isset($solvedLabs[$l->getId()])));
        $isDone = isset($completed[$module->getId()]);

        if (!$this->isModuleUnlocked($user, $module, $completed)) {
            $state = self::LOCKED;
        } elseif ($isDone && $challengesSolved === count($challenges) && $labsSolved === count($labs)) {
            $state = self::DONE;
        } else {
            $state = self::AVAILABLE;
        }

        return [
            'state' => $state,
            'completed' => $isDone,
            'challengesTotal' => count($challenges),
            'challengesSolved' => $challengesSolved,
            'labsTotal' => count($labs),
            'labsSolved' => $labsSolved,
        ];
    }
}
