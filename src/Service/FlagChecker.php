<?php

<<<<<<< HEAD
declare(strict_types=1);

namespace App\Service;

use App\Entity\Challenge;
use App\Entity\User;
use App\Model\FlagCheckResult;
use App\Repository\IndiceDebloqueRepository;
use App\Repository\PremierSangRepository;
use App\Repository\ResolutionRepository;
use App\Repository\SoumissionRepository;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\DBAL\LockMode;

final class FlagChecker
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ScoreService $scores,
        private readonly BadgeService $badges,
        private readonly WeeklyChallengeService $weekly,
        private readonly ResolutionRepository $resolutions,
        private readonly PremierSangRepository $premiers,
        private readonly SoumissionRepository $soumissions,
        private readonly IndiceDebloqueRepository $hints,
    ) {
    }

    public function hashFlag(string $plainFlag): string
    {
        $hash = password_hash(trim($plainFlag), PASSWORD_DEFAULT);
        if ($hash === false) {
            throw new \RuntimeException('Hachage du flag impossible.');
        }

        return $hash;
    }

    public function submit(User $user, Challenge $challenge, string $plainFlag): FlagCheckResult
    {
        if (!$challenge->isActif()) {
            return new FlagCheckResult(FlagCheckResult::INACTIVE);
        }

        $plainFlag = trim($plainFlag);
        $hash = $challenge->getFlagHash();
        $valid = $plainFlag !== '' && $hash !== '' && password_verify($plainFlag, $hash);

        return $this->em->wrapInTransaction(function () use ($user, $challenge, $plainFlag, $valid): FlagCheckResult {
            $this->lockChallenge($challenge);
            $progress = $this->scores->getOrCreate($user);
            $this->scores->lock($progress);

            if (!$valid) {
                $this->em->persist(\App\Entity\Soumission::incorrecte($user, $challenge, $plainFlag));

                return new FlagCheckResult(FlagCheckResult::INCORRECT);
            }

            if ($this->resolutions->findOneByUserAndChallenge($user, $challenge) !== null) {
                $this->em->persist(\App\Entity\Soumission::correcte($user, $challenge, 0));

                return new FlagCheckResult(FlagCheckResult::ALREADY);
            }

            $points = $this->weekly->awardedPoints($challenge);
            $hint = $this->hints->findOneFor($user, $challenge);
            if ($hint !== null) {
                $points = max(0, $points - $hint->getPointsDepenses());
            }
            $this->em->persist(\App\Entity\Soumission::correcte($user, $challenge, $points));
            $this->em->persist(new \App\Entity\Resolution($user, $challenge, $points));
            $progress->addPoints($points);

            $firstBlood = false;
            $badgeNames = [];
            if ($this->premiers->findOneBy(['challenge' => $challenge]) === null) {
                $this->em->persist(new \App\Entity\PremierSang($user, $challenge));
                $firstBlood = true;
                $badgeNames = $this->badges->awardFirstBlood($user);
            }

            $badgeNames = array_values(array_unique([
                ...$badgeNames,
                ...$this->badges->awardForPoints($user, $progress->getPoints()),
            ]));

            return new FlagCheckResult(FlagCheckResult::SOLVED, $points, $firstBlood, $badgeNames);
        });
    }

    public function revoke(User $user, Challenge $challenge): void
    {
        $this->em->wrapInTransaction(function () use ($user, $challenge): void {
            $resolution = $this->resolutions->findOneByUserAndChallenge($user, $challenge);
            if ($resolution === null) {
                return;
            }

            $progress = $this->scores->getOrCreate($user);
            $this->scores->lock($progress);
            $progress->retirerJusquaZero($resolution->getPointsAttribues());
            $this->em->remove($resolution);

            $sang = $this->premiers->findOneBy(['challenge' => $challenge]);
            if ($sang !== null && $sang->getUtilisateur()->getId() === $user->getId()) {
                $this->em->remove($sang);
            }

            foreach ($this->soumissions->findCorrectFor($user, $challenge) as $soumission) {
                $soumission->annuler();
            }

            $this->em->flush();
            $this->badges->syncAfterRevoke($user, $progress->getPoints());
        });
    }

    private function lockChallenge(Challenge $challenge): void
    {
        if ($this->em->getConnection()->getDatabasePlatform() instanceof SQLitePlatform) {
            return;
        }

        $this->em->lock($challenge, LockMode::PESSIMISTIC_WRITE);
    }
}
=======
namespace App\Service;

use App\Entity\Challenge;

final class FlagChecker
{
    /** Flags are stored hashed, never in clear text. */
    public function hash(string $flag): string
    {
        return password_hash($flag, PASSWORD_DEFAULT);
    }

    public function check(Challenge $challenge, string $submitted): bool
    {
        return password_verify(trim($submitted), $challenge->getFlagHash());
    }
}
>>>>>>> origin/feature/challange
