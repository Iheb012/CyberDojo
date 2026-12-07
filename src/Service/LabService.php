<?php

namespace App\Service;

use App\Entity\Lab;
use App\Entity\LabSession;
use App\Entity\User;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Timed labs. The deadline lives in the database, the browser only displays it.
 *
 * Simulated labs give each session its own flag (an HMAC of player, lab and
 * session), so a flag found by one player is useless to another one.
 */
final class LabService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly FlagChecker $flagChecker,
        #[Autowire('%kernel.secret%')]
        private readonly string $secret,
        #[Autowire('%game.coins_per_point%')]
        private readonly int $coinsPerPoint,
    ) {
    }

    public function latestSession(User $user, Lab $lab): ?LabSession
    {
        return $this->entityManager->getRepository(LabSession::class)
            ->findOneBy(['user' => $user, 'lab' => $lab], ['id' => 'DESC']);
    }

    /** The running session, if any. A session past its deadline is closed here. */
    public function runningSession(User $user, Lab $lab, ?\DateTimeImmutable $now = null): ?LabSession
    {
        $now ??= new \DateTimeImmutable();
        $session = $this->latestSession($user, $lab);
        if (null === $session || LabSession::RUNNING !== $session->getStatus()) {
            return null;
        }
        if (!$session->isRunning($now)) {
            $session->markExpired($now);
            $this->entityManager->flush();

            return null;
        }

        return $session;
    }

    public function isSolved(User $user, Lab $lab): bool
    {
        return (int) $this->entityManager
            ->createQuery('SELECT COUNT(s.id) FROM App\Entity\LabSession s WHERE s.user = :user AND s.lab = :lab AND s.status = :status')
            ->setParameter('user', $user)
            ->setParameter('lab', $lab)
            ->setParameter('status', LabSession::SOLVED)
            ->getSingleScalarResult() > 0;
    }

    /** Starts a session (or returns the running one). */
    public function start(User $user, Lab $lab, ?\DateTimeImmutable $now = null): LabSession
    {
        $now ??= new \DateTimeImmutable();
        $running = $this->runningSession($user, $lab, $now);
        if (null !== $running) {
            return $running;
        }

        $session = new LabSession($user, $lab, $now);
        $this->entityManager->persist($session);
        $this->entityManager->flush();

        return $session;
    }

    /** The flag hidden in a simulated lab for this session. */
    public function sessionFlag(LabSession $session): string
    {
        $data = sprintf('%d|%d|%d', $session->getUser()?->getId(), $session->getLab()?->getId(), $session->getId());

        return 'CYBERDOJO{lab_'.substr(hash_hmac('sha256', $data, $this->secret), 0, 16).'}';
    }

    /**
     * Scenario of a simulated lab, ready for the browser: "{{FLAG}}" is replaced
     * by the session flag. Never call this for a lab without a running session.
     *
     * @return array<string, mixed>
     */
    public function scenarioFor(LabSession $session): array
    {
        $lab = $session->getLab();
        $decoded = null !== $lab && null !== $lab->getScenario() ? json_decode($lab->getScenario(), true) : null;
        $scenario = is_array($decoded) ? $decoded : [];
        $flag = $this->sessionFlag($session);

        $replace = static function (mixed $value) use (&$replace, $flag): mixed {
            if (is_string($value)) {
                return str_replace('{{FLAG}}', $flag, $value);
            }
            if (is_array($value)) {
                return array_map($replace, $value);
            }

            return $value;
        };

        return $replace($scenario) + ['user' => 'student', 'hostname' => 'lab', 'files' => [], 'commands' => []];
    }

    /**
     * @return array{correct: bool, expired: bool, message: string, gagne: array{points: int, pieces: int}|null}
     */
    public function submit(User $user, Lab $lab, string $flag, ?\DateTimeImmutable $now = null): array
    {
        $now ??= new \DateTimeImmutable();
        $session = $this->runningSession($user, $lab, $now);
        if (null === $session) {
            return ['correct' => false, 'expired' => true, 'message' => 'Temps écoulé : relancez le lab pour une nouvelle tentative.', 'gagne' => null];
        }

        $expected = $lab->isSimulated()
            ? hash_equals($this->sessionFlag($session), trim($flag))
            : (null !== $lab->getFlagHash() && $this->flagChecker->matches($lab->getFlagHash(), $flag));

        if (!$expected) {
            return ['correct' => false, 'expired' => false, 'message' => 'Mauvais flag.', 'gagne' => null];
        }

        return $this->entityManager->wrapInTransaction(function () use ($user, $lab, $session, $now): array {
            // Same rule as ProgressService: one payout per player, even with two simultaneous requests.
            $this->entityManager->refresh($user, LockMode::PESSIMISTIC_WRITE);
            $already = $this->isSolved($user, $lab);
            $session->markSolved($now);

            if ($already) {
                return ['correct' => true, 'expired' => false, 'message' => 'Flag correct, mais ce lab est déjà réussi.', 'gagne' => null];
            }

            $points = max(0, $lab->getPoints());
            $coins = $points * max(0, $this->coinsPerPoint);
            $user->setPoints($user->getPoints() + $points);
            $user->addCoins($coins);

            return [
                'correct' => true,
                'expired' => false,
                'message' => sprintf('Lab réussi ! +%d pts, +%d pièces.', $points, $coins),
                'gagne' => ['points' => $points, 'pieces' => $coins],
            ];
        });
    }
}
