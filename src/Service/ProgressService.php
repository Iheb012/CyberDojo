<?php

namespace App\Service;

use App\Entity\Challenge;
use App\Entity\IndiceDebloque;
use App\Entity\Soumission;
use App\Entity\User;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** What each player solved, what they earned, and the hints they paid for. */
final class ProgressService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly FlagChecker $flagChecker,
        #[Autowire('%game.coins_per_point%')]
        private readonly int $coinsPerPoint,
    ) {
    }

    /** @return array<int, true> challenge id => true */
    public function solvedIds(User $user): array
    {
        $rows = $this->entityManager
            ->createQuery('SELECT IDENTITY(s.challenge) AS cid FROM App\Entity\Soumission s WHERE s.user = :user AND s.correct = true')
            ->setParameter('user', $user)
            ->getScalarResult();

        $ids = [];
        foreach ($rows as $row) {
            $ids[(int) $row['cid']] = true;
        }

        return $ids;
    }

    public function isSolved(User $user, Challenge $challenge): bool
    {
        return (int) $this->entityManager
            ->createQuery('SELECT COUNT(s.id) FROM App\Entity\Soumission s WHERE s.user = :user AND s.challenge = :challenge AND s.correct = true')
            ->setParameter('user', $user)
            ->setParameter('challenge', $challenge)
            ->getSingleScalarResult() > 0;
    }

    public function hasUnlockedHint(User $user, Challenge $challenge): bool
    {
        return null !== $this->entityManager
            ->getRepository(IndiceDebloque::class)
            ->findOneBy(['user' => $user, 'challenge' => $challenge]);
    }

    /**
     * Checks a flag. Points and coins are awarded once per challenge and player.
     *
     * @return array{correct: bool, message: string, gagne: array{points: int, pieces: int}|null}
     */
    public function submit(User $user, Challenge $challenge, string $flag): array
    {
        $correct = $this->flagChecker->check($challenge, $flag);

        return $this->entityManager->wrapInTransaction(function () use ($user, $challenge, $flag, $correct): array {
            // Lock the player's row: two simultaneous submissions must not both pay out.
            $this->entityManager->refresh($user, LockMode::PESSIMISTIC_WRITE);

            $already = $correct && $this->isSolved($user, $challenge);

            if (!$already) {
                $submission = (new Soumission())
                    ->setUser($user)
                    ->setChallenge($challenge)
                    ->setCorrect($correct)
                    // A correct flag is never stored; wrong attempts are kept for the admin.
                    ->setFlagSoumis($correct ? null : mb_substr($flag, 0, 200));
                $this->entityManager->persist($submission);
            }

            if (!$correct) {
                return ['correct' => false, 'message' => 'Mauvais flag.', 'gagne' => null];
            }
            if ($already) {
                return ['correct' => true, 'message' => 'Flag correct, mais ce challenge est déjà résolu.', 'gagne' => null];
            }

            $points = max(0, $challenge->getPoints());
            $coins = $points * max(0, $this->coinsPerPoint);
            $user->setPoints($user->getPoints() + $points);
            $user->addCoins($coins);

            return [
                'correct' => true,
                'message' => sprintf('Flag correct ! +%d pts, +%d pièces.', $points, $coins),
                'gagne' => ['points' => $points, 'pieces' => $coins],
            ];
        });
    }

    /**
     * Returns the hint. Its cost (in points) is taken once per challenge and player.
     *
     * @return array{ok: bool, status: int, error?: string, indice?: string, coutIndice?: int}
     */
    public function unlockHint(User $user, Challenge $challenge): array
    {
        $hint = $challenge->getIndice();
        if (null === $hint) {
            return ['ok' => false, 'status' => 404, 'error' => 'Pas d\'indice.'];
        }

        return $this->entityManager->wrapInTransaction(function () use ($user, $challenge, $hint): array {
            $this->entityManager->refresh($user, LockMode::PESSIMISTIC_WRITE);

            $paid = null !== $this->entityManager
                ->getRepository(IndiceDebloque::class)
                ->findOneBy(['user' => $user, 'challenge' => $challenge]);
            $cost = max(0, $challenge->getCoutIndice());

            if (!$paid) {
                if ($user->getPoints() < $cost) {
                    return ['ok' => false, 'status' => 403, 'error' => 'Points insuffisants pour cet indice.'];
                }
                $user->setPoints($user->getPoints() - $cost);
                $this->entityManager->persist((new IndiceDebloque())->setUser($user)->setChallenge($challenge));
            }

            return ['ok' => true, 'status' => 200, 'indice' => $hint, 'coutIndice' => $cost];
        });
    }
}
