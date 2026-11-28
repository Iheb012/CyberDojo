<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Challenge\ChallengeCategories;
use App\Entity\Badge;
use App\Entity\Challenge;
use App\Entity\DefiSemaine;
use App\Entity\User;
use App\Enum\BadgeConditionType;
use App\Enum\Difficulty;
use App\Model\FlagCheckResult;
use App\Repository\BadgeUtilisateurRepository;
use App\Repository\ChallengeRepository;
use App\Repository\IndiceDebloqueRepository;
use App\Repository\PremierSangRepository;
use App\Repository\SoumissionRepository;
use App\Service\BeltService;
use App\Service\ChessEngineService;
use App\Service\CtfCatalogSeeder;
use App\Service\FlagChecker;
use App\Service\HintService;
use App\Service\ScoreService;
use App\Service\SecureUploadService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ModuleBServiceTest extends KernelTestCase
{
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->em->getConfiguration()->setUseSchemaEditorApi(true);
        $meta = $this->em->getMetadataFactory()->getAllMetadata();
        $tool = new SchemaTool($this->em);
        $tool->dropSchema($meta);
        $tool->createSchema($meta);
    }

    public function testBeltThresholds(): void
    {
        $belts = self::getContainer()->get(BeltService::class);

        self::assertSame('Blanche', $belts->forPoints(0)->name);
        self::assertSame('Jaune', $belts->forPoints(100)->name);
        self::assertSame('Orange', $belts->forPoints(300)->name);
        self::assertSame('Verte', $belts->forPoints(600)->name);
        self::assertSame('Bleue', $belts->forPoints(1000)->name);
        $black = $belts->forPoints(1600);
        self::assertSame('Noire', $black->name);
        self::assertTrue($black->isMax());
    }

    public function testFlagSolveFirstBloodBadgesAndRevoke(): void
    {
        $checker = self::getContainer()->get(FlagChecker::class);
        $scores = self::getContainer()->get(ScoreService::class);
        $ownedBadges = self::getContainer()->get(BadgeUtilisateurRepository::class);
        $premiers = self::getContainer()->get(PremierSangRepository::class);
        $soumissions = self::getContainer()->get(SoumissionRepository::class);

        $alice = $this->makeUser('alice@dojo.test', 'alice');
        $bob = $this->makeUser('bob@dojo.test', 'bob');
        $challenge = $this->makeChallenge('Test Web', 'test-web', 120, 'FLAG{ok}', 'Indice secret', 30);

        $this->makeBadge('Premier sang', BadgeConditionType::FirstBlood, null);
        $this->makeBadge('Palier 100', BadgeConditionType::Points, 100);
        $this->em->flush();

        // Incorrect flag truncated to 100 chars
        $longWrong = str_repeat('X', 150);
        $wrong = $checker->submit($alice, $challenge, $longWrong);
        self::assertSame(FlagCheckResult::INCORRECT, $wrong->status);
        $history = $soumissions->findForUserAndChallenge($alice, $challenge);
        self::assertCount(1, $history);
        self::assertSame(100, mb_strlen((string) $history[0]->getFlagIncorrect()));

        // First solver gets points, first blood, and threshold badge
        $resAlice = $checker->submit($alice, $challenge, 'FLAG{ok}');
        self::assertSame(FlagCheckResult::SOLVED, $resAlice->status);
        self::assertSame(120, $resAlice->pointsAwarded);
        self::assertTrue($resAlice->firstBlood);
        self::assertEqualsCanonicalizing(['Premier sang', 'Palier 100'], $resAlice->badges);
        self::assertSame(120, $scores->pointsOf($alice));

        // Second submission by same user awards 0 points
        $repeat = $checker->submit($alice, $challenge, 'FLAG{ok}');
        self::assertSame(FlagCheckResult::ALREADY, $repeat->status);
        self::assertSame(120, $scores->pointsOf($alice));

        // Second solver gets points, NOT first blood
        $resBob = $checker->submit($bob, $challenge, 'FLAG{ok}');
        self::assertSame(FlagCheckResult::SOLVED, $resBob->status);
        self::assertFalse($resBob->firstBlood);
        self::assertSame(['Palier 100'], $resBob->badges);
        self::assertSame(1, $premiers->countForUser($alice));
        self::assertSame(0, $premiers->countForUser($bob));

        // Revoke removes points, first blood, and badges
        $checker->revoke($alice, $challenge);
        self::assertSame(0, $scores->pointsOf($alice));
        self::assertSame(0, $premiers->countForUser($alice));
        self::assertCount(0, $ownedBadges->findForUser($alice));
    }

    public function testHintDeductionAndWeeklyBonus(): void
    {
        $hints = self::getContainer()->get(HintService::class);
        $checker = self::getContainer()->get(FlagChecker::class);
        $scores = self::getContainer()->get(ScoreService::class);
        $hintRepo = self::getContainer()->get(IndiceDebloqueRepository::class);

        $player = $this->makeUser('kenji@dojo.test', 'kenji');
        $challenge = $this->makeChallenge('Weekly Crypto', 'weekly-crypto', 100, 'FLAG{weekly}', 'Indice utile', 40);

        $defi = new DefiSemaine();
        $defi->setChallenge($challenge);
        $defi->setDebut(new \DateTimeImmutable('-1 hour'));
        $defi->setFin(new \DateTimeImmutable('+1 day'));
        $this->em->persist($defi);
        $this->em->flush();

        // Hint cannot be seen before unlocking
        self::assertNull($hints->visibleHint($player, $challenge));

        // Unlocking once succeeds even with 0 points, second time returns ALREADY
        self::assertSame(HintService::UNLOCKED, $hints->unlock($player, $challenge));
        self::assertSame(HintService::ALREADY, $hints->unlock($player, $challenge));
        self::assertSame('Indice utile', $hints->visibleHint($player, $challenge));
        self::assertNotNull($hintRepo->findOneFor($player, $challenge));

        // Weekly +50% (150 pts) minus hint cost (40 pts) = 110 pts
        $result = $checker->submit($player, $challenge, 'FLAG{weekly}');
        self::assertSame(FlagCheckResult::SOLVED, $result->status);
        self::assertSame(110, $result->pointsAwarded);
        self::assertSame(110, $scores->pointsOf($player));
    }

    public function testCtfCatalogSeederCreates42BalancedChallengesIdempotently(): void
    {
        $seeder = self::getContainer()->get(CtfCatalogSeeder::class);
        $challengeRepo = self::getContainer()->get(ChallengeRepository::class);
        $uploads = self::getContainer()->get(SecureUploadService::class);

        $firstRun = $seeder->seed();
        self::assertSame(42, $firstRun['created']);
        self::assertSame(0, $firstRun['skipped']);
        self::assertSame(6, $firstRun['badgesCreated']);

        // Second run must be completely idempotent (no duplicates)
        $secondRun = $seeder->seed();
        self::assertSame(0, $secondRun['created']);
        self::assertSame(42, $secondRun['skipped']);
        self::assertSame(0, $secondRun['badgesCreated']);

        $all = $challengeRepo->findAll();
        self::assertCount(42, $all);

        $counts = [];
        try {
            foreach ($all as $challenge) {
                $cat = $challenge->getCategorie();
                $diff = $challenge->getDifficulte();
                $counts[$cat][$diff->value] = ($counts[$cat][$diff->value] ?? 0) + 1;

                $expectedPoints = match ($diff) {
                    Difficulty::Facile => 100,
                    Difficulty::Moyen => 250,
                    Difficulty::Difficile => 500,
                };
                self::assertSame($expectedPoints, $challenge->getPoints());
                self::assertNotEmpty($challenge->getFlagHash());
                self::assertNotEmpty($challenge->getSolution());
                self::assertNotEmpty($challenge->getIndice());
                self::assertNotNull($challenge->getFichier());
                self::assertFileExists($uploads->challengeAbsolutePath((string) $challenge->getFichier()));
            }

            foreach (ChallengeCategories::ALL as $category) {
                self::assertSame(2, $counts[$category]['facile'] ?? 0, $category);
                self::assertSame(2, $counts[$category]['moyen'] ?? 0, $category);
                self::assertSame(2, $counts[$category]['difficile'] ?? 0, $category);
            }
        } finally {
            foreach ($all as $challenge) {
                $uploads->deleteChallengeFile($challenge->getFichier());
            }
        }
    }

    public function testChessEngineRulesAndStrongAiMove(): void
    {
        $engine = self::getContainer()->get(ChessEngineService::class);

        $start = $engine->inspect(ChessEngineService::START_FEN);
        self::assertSame('w', $start['turn']);
        self::assertSame('playing', $start['status']);
        self::assertCount(20, $start['legalMoves']);

        // Jouer 1. e4 puis laisser l'IA répondre
        $afterWhite = $engine->applyMove(ChessEngineService::START_FEN, 'e2', 'e4');
        self::assertSame('b', $afterWhite['turn']);
        self::assertSame('e4', $afterWhite['san']);

        $afterAi = $engine->playBestMove($afterWhite['fen']);
        self::assertSame('w', $afterAi['turn']);
        self::assertSame('playing', $afterAi['status']);

        // Mat du berger sur les Blancs -> black_won
        $foolsMate = $engine->applyMove('rnbqkbnr/pppp1ppp/8/4p3/6P1/5P2/PPPPP2P/RNBQKBNR b KQkq - 0 2', 'd8', 'h4');
        self::assertSame('black_won', $foolsMate['status']);
        self::assertTrue($foolsMate['inCheck']);
    }

    private function makeUser(string $email, string $pseudo): User
    {
        $user = new User();
        $user->setEmail($email);
        $user->setPseudo($pseudo);
        $user->setPassword('hashed-password');
        $this->em->persist($user);

        return $user;
    }

    private function makeChallenge(
        string $titre,
        string $slug,
        int $points,
        string $plainFlag,
        ?string $indice,
        int $coutIndice,
    ): Challenge {
        $challenge = new Challenge();
        $challenge->setTitre($titre);
        $challenge->setSlug($slug);
        $challenge->setDescriptionCourte('Description courte');
        $challenge->setEnonce('Énoncé du challenge');
        $challenge->setCategorie('Web');
        $challenge->setDifficulte(Difficulty::Moyen);
        $challenge->setPoints($points);
        $challenge->setFlagHash((string) password_hash($plainFlag, PASSWORD_DEFAULT));
        $challenge->setIndice($indice);
        $challenge->setCoutIndice($coutIndice);
        $challenge->setActif(true);
        $this->em->persist($challenge);

        return $challenge;
    }

    private function makeBadge(string $nom, BadgeConditionType $type, ?int $seuil): void
    {
        $badge = new Badge();
        $badge->setNom($nom);
        $badge->setDescription('Description '.$nom);
        $badge->setConditionType($type);
        $badge->setSeuilPoints($seuil);
        $this->em->persist($badge);
    }
}
