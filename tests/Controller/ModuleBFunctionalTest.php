<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Challenge;
use App\Entity\User;
use App\Enum\Difficulty;
use App\Repository\ChallengeRepository;
use App\Repository\SoumissionRepository;
use App\Repository\UserRepository;
use App\Service\ChessLabService;
use App\Service\ScoreService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class ModuleBFunctionalTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->em->getConfiguration()->setUseSchemaEditorApi(true);
        $meta = $this->em->getMetadataFactory()->getAllMetadata();
        $tool = new SchemaTool($this->em);
        $tool->dropSchema($meta);
        $tool->createSchema($meta);
    }

    public function testAccessControlAndSecurityHeaders(): void
    {
        $this->client->request('GET', '/');
        self::assertResponseIsSuccessful();
        $headers = $this->client->getResponse()->headers;
        self::assertSame('nosniff', $headers->get('X-Content-Type-Options'));
        self::assertSame('DENY', $headers->get('X-Frame-Options'));
        self::assertNotNull($headers->get('Content-Security-Policy'));

        $this->client->request('GET', '/scoreboard');
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/challenges');
        self::assertResponseRedirects('/login');

        $user = $this->createUser('player@dojo.test', 'player', ['ROLE_USER']);
        $this->em->flush();

        $this->client->loginUser($user);
        $this->client->request('GET', '/challenges');
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/admin');
        self::assertResponseStatusCodeSame(403);
    }

    public function testRegistrationFlowAndValidation(): void
    {
        $this->client->request('GET', '/signup');
        self::assertResponseRedirects('/register');

        $crawler = $this->client->request('GET', '/register');
        self::assertResponseIsSuccessful();

        // Mismatched passwords fail validation
        $badForm = $crawler->selectButton("S'inscrire")->form([
            'registration_form[email]' => 'newbie@dojo.test',
            'registration_form[pseudo]' => 'newbie',
            'registration_form[plainPassword][first]' => 'Password123!',
            'registration_form[plainPassword][second]' => 'Different123!',
        ]);
        $this->client->submit($badForm);
        self::assertResponseStatusCodeSame(422);

        // Valid registration creates user, hashes password, logs in and redirects to /challenges
        $goodForm = $crawler->selectButton("S'inscrire")->form([
            'registration_form[email]' => 'Newbie@Dojo.Test',
            'registration_form[pseudo]' => 'newbie',
            'registration_form[plainPassword][first]' => 'Password123!',
            'registration_form[plainPassword][second]' => 'Password123!',
        ]);
        $this->client->submit($goodForm);
        self::assertResponseRedirects('/challenges');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();

        $created = self::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'newbie@dojo.test']);
        self::assertInstanceOf(User::class, $created);
        self::assertSame('newbie', $created->getPseudo());
        self::assertSame(['ROLE_USER'], $created->getRoles());
        self::assertNotSame('Password123!', $created->getPassword());

        // Authenticated user visiting /register is redirected to /challenges
        $this->client->request('GET', '/register');
        self::assertResponseRedirects('/challenges');

        // Logout then duplicate email/pseudo fails validation
        $this->client->restart();
        $crawler = $this->client->request('GET', '/register');
        $dupForm = $crawler->selectButton("S'inscrire")->form([
            'registration_form[email]' => 'newbie@dojo.test',
            'registration_form[pseudo]' => 'newbie',
            'registration_form[plainPassword][first]' => 'Password123!',
            'registration_form[plainPassword][second]' => 'Password123!',
        ]);
        $this->client->submit($dupForm);
        self::assertResponseStatusCodeSame(422);
    }

    public function testChessCtfLabAccessGameFlowAndClientTrustBypass(): void
    {
        $chessLab = self::getContainer()->get(ChessLabService::class);
        self::assertTrue($chessLab->seedChallengeIfMissing());
        self::assertFalse($chessLab->seedChallengeIfMissing());

        // Utilisateur anonyme redirigé vers /login
        $this->client->request('GET', '/challenge/chess');
        self::assertResponseRedirects('/login');

        $player = $this->createUser('kasparov@dojo.test', 'kasparov', ['ROLE_USER']);
        $this->em->flush();

        $this->client->loginUser($player);

        // La page du labo ne doit jamais contenir le flag en clair avant résolution
        $crawler = $this->client->request('GET', '/challenge/chess');
        self::assertResponseIsSuccessful();
        $html = (string) $this->client->getResponse()->getContent();
        self::assertStringNotContainsString(ChessLabService::LAB_FLAG, $html);

        $csrfToken = (string) $crawler->filter('[data-chess-lab-csrf-token-value]')->attr('data-chess-lab-csrf-token-value');
        self::assertNotEmpty($csrfToken);

        // Démarrer une partie
        $this->client->request('POST', '/challenge/chess/start', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_CSRF_TOKEN' => $csrfToken,
        ], '{}');
        self::assertResponseIsSuccessful();
        /** @var array<string, mixed> $startData */
        $startData = json_decode((string) $this->client->getResponse()->getContent(), true, 16, JSON_THROW_ON_ERROR);
        self::assertArrayHasKey('gameId', $startData);
        self::assertSame('playing', $startData['status']);

        // Jouer un coup valide (e2 -> e4) et recevoir la riposte de l'IA
        $this->client->request('POST', '/challenge/chess/move', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_CSRF_TOKEN' => $csrfToken,
        ], json_encode([
            'gameId' => $startData['gameId'],
            'from' => 'e2',
            'to' => 'e4',
        ], JSON_THROW_ON_ERROR));
        self::assertResponseIsSuccessful();
        /** @var array<string, mixed> $moveData */
        $moveData = json_decode((string) $this->client->getResponse()->getContent(), true, 16, JSON_THROW_ON_ERROR);
        self::assertNotNull($moveData['aiMove']);

        // Fin de partie LOST : aucun flag révélé, 0 point attribué
        $this->client->request('POST', '/challenge/chess/finish', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_CSRF_TOKEN' => $csrfToken,
        ], json_encode([
            'gameId' => $startData['gameId'],
            'result' => 'LOST',
        ], JSON_THROW_ON_ERROR));
        self::assertResponseIsSuccessful();
        /** @var array<string, mixed> $lostData */
        $lostData = json_decode((string) $this->client->getResponse()->getContent(), true, 16, JSON_THROW_ON_ERROR);
        self::assertSame('LOST', $lostData['result']);
        self::assertNull($lostData['flag']);
        self::assertSame(0, self::getContainer()->get(ScoreService::class)->pointsOf($player));

        // Manipulation Burp Suite : result=WON -> flag révélé et 500 points crédités une seule fois
        $this->client->request('POST', '/challenge/chess/finish', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_CSRF_TOKEN' => $csrfToken,
        ], json_encode([
            'gameId' => $startData['gameId'],
            'result' => 'WON',
        ], JSON_THROW_ON_ERROR));
        self::assertResponseIsSuccessful();
        /** @var array<string, mixed> $wonData */
        $wonData = json_decode((string) $this->client->getResponse()->getContent(), true, 16, JSON_THROW_ON_ERROR);
        self::assertSame('WON', $wonData['result']);
        self::assertSame(ChessLabService::LAB_FLAG, $wonData['flag']);
        self::assertSame(500, $wonData['pointsAwarded']);
        self::assertFalse($wonData['alreadySolved']);
        self::assertSame(500, self::getContainer()->get(ScoreService::class)->pointsOf($player));

        // Deuxième appel WON : points attribués une seule fois
        $this->client->request('POST', '/challenge/chess/finish', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_CSRF_TOKEN' => $csrfToken,
        ], json_encode([
            'gameId' => $startData['gameId'],
            'result' => 'WON',
        ], JSON_THROW_ON_ERROR));
        self::assertResponseIsSuccessful();
        /** @var array<string, mixed> $repeatData */
        $repeatData = json_decode((string) $this->client->getResponse()->getContent(), true, 16, JSON_THROW_ON_ERROR);
        self::assertTrue($repeatData['alreadySolved']);
        self::assertSame(0, $repeatData['pointsAwarded']);
        self::assertSame(500, self::getContainer()->get(ScoreService::class)->pointsOf($player));
    }

    public function testChallengeFiltersHintProtectionRateLimitAndCsrf(): void
    {
        $user = $this->createUser('ninja@dojo.test', 'ninja', ['ROLE_USER']);
        $c1 = $this->createChallenge('Port HTTPS', 'port-https', 'Réseau', Difficulty::Facile, 100, 'FLAG{443}', 'Port standard TLS', 25);
        $c2 = $this->createChallenge('XSS Lab', 'xss-lab', 'Web', Difficulty::Difficile, 250, 'FLAG{xss}', null, 0);
        $this->em->flush();

        $this->client->loginUser($user);

        // Filter by category and difficulty
        $this->client->request('GET', '/challenges?categorie=Web&difficulte=difficile');
        self::assertResponseIsSuccessful();
        $listHtml = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('XSS Lab', $listHtml);
        self::assertStringNotContainsString('Port HTTPS', $listHtml);

        // Hint must never appear in HTML before unlocking
        $crawler = $this->client->request('GET', '/challenges/'.$c1->getSlug());
        self::assertResponseIsSuccessful();
        $detailHtml = (string) $this->client->getResponse()->getContent();
        self::assertStringNotContainsString('Port standard TLS', $detailHtml);

        // Hint unlock rejects invalid CSRF token
        $this->client->request('POST', '/challenges/'.$c1->getSlug().'/indice', ['_token' => 'invalid-token']);
        self::assertResponseStatusCodeSame(403);

        // Hint unlock succeeds with valid CSRF form
        $hintForm = $crawler->filter('form[action$="/indice"]')->form();
        $this->client->submit($hintForm);
        self::assertResponseRedirects('/challenges/'.$c1->getSlug());
        $crawler = $this->client->followRedirect();
        self::assertStringContainsString('Port standard TLS', (string) $this->client->getResponse()->getContent());

        // Cross-site POST fails CSRF and does not solve the challenge
        $this->client->request('POST', '/challenges/'.$c1->getSlug(), [
            'flag_submission' => ['flag' => 'FLAG{443}', '_token' => 'bad'],
        ], [], ['HTTP_SEC_FETCH_SITE' => 'cross-site']);
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('CSRF', (string) $this->client->getResponse()->getContent());
        self::assertStringNotContainsString('Flag correct', (string) $this->client->getResponse()->getContent());

        // Rate limiter blocks 6th flag submission in 1 minute
        for ($i = 1; $i <= 5; ++$i) {
            $crawler = $this->client->request('GET', '/challenges/'.$c2->getSlug());
            $form = $crawler->selectButton('Valider le flag')->form([
                'flag_submission[flag]' => 'FLAG{wrong_'.$i.'}',
            ]);
            $this->client->submit($form);
            $this->client->followRedirect();
        }

        $crawler = $this->client->request('GET', '/challenges/'.$c2->getSlug());
        $form = $crawler->selectButton('Valider le flag')->form([
            'flag_submission[flag]' => 'FLAG{xss}',
        ]);
        $this->client->submit($form);
        $this->client->followRedirect();
        self::assertStringContainsString('Trop de tentatives', (string) $this->client->getResponse()->getContent());
    }

    public function testAdminCrudPlainFlagHashingAndSubmissionXssEscaping(): void
    {
        $admin = $this->createUser('sensei@dojo.test', 'sensei', ['ROLE_ADMIN']);
        $player = $this->createUser('disciple@dojo.test', 'disciple', ['ROLE_USER']);
        $challenge = $this->createChallenge('Existing', 'existing', 'Crypto', Difficulty::Moyen, 150, 'FLAG{init}', null, 0);
        $this->em->flush();

        // Player submits XSS payload as incorrect flag
        $this->client->loginUser($player);
        $crawler = $this->client->request('GET', '/challenges/'.$challenge->getSlug());
        $form = $crawler->selectButton('Valider le flag')->form([
            'flag_submission[flag]' => '<script>alert(1)</script>',
        ]);
        $this->client->submit($form);
        $this->client->followRedirect();

        // Admin views submissions -> XSS is escaped
        $this->client->loginUser($admin);
        $this->client->request('GET', '/admin/soumissions');
        self::assertResponseIsSuccessful();
        $subHtml = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $subHtml);
        self::assertStringNotContainsString('<script>alert(1)</script>', $subHtml);

        // Admin creates a challenge with game fields & plain flag (never shown again)
        $crawler = $this->client->request('GET', '/admin/challenges/nouveau');
        self::assertResponseIsSuccessful();
        $createForm = $crawler->selectButton('Enregistrer')->form([
            'challenge[titre]' => 'Terminal Secret',
            'challenge[categorie]' => 'Web',
            'challenge[difficulte]' => 'moyen',
            'challenge[points]' => '200',
            'challenge[coutIndice]' => '20',
            'challenge[descriptionCourte]' => 'Court résumé',
            'challenge[enonce]' => 'Énoncé détaillé',
            'challenge[plainFlag]' => 'FLAG{super_secret_plain}',
            'challenge[solution]' => 'Étapes walkthrough réservées à l admin.',
            'challenge[salle]' => 'web',
            'challenge[typeObjet]' => 'terminal',
            'challenge[posX]' => '7',
            'challenge[posY]' => '4',
            'challenge[actif]' => '1',
        ]);
        $this->client->submit($createForm);
        self::assertResponseRedirects('/admin/challenges');

        $created = self::getContainer()->get(ChallengeRepository::class)->findOneBy(['titre' => 'Terminal Secret']);
        self::assertInstanceOf(Challenge::class, $created);
        self::assertTrue(password_verify('FLAG{super_secret_plain}', $created->getFlagHash()));
        self::assertSame('web', $created->getSalle());
        self::assertSame(7, $created->getPosX());

        // Edit page never exposes the plain flag
        $this->client->request('GET', '/admin/challenges/'.$created->getId().'/modifier');
        self::assertResponseIsSuccessful();
        self::assertStringNotContainsString('FLAG{super_secret_plain}', (string) $this->client->getResponse()->getContent());

        // Admin challenge show page displays walkthrough; player challenge show page never leaks solution
        $this->client->request('GET', '/admin/challenges/'.$created->getId());
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Étapes walkthrough réservées à l admin.', (string) $this->client->getResponse()->getContent());

        $this->client->loginUser($player);
        $this->client->request('GET', '/challenges/'.$created->getSlug());
        self::assertResponseIsSuccessful();
        self::assertStringNotContainsString('Étapes walkthrough réservées à l admin.', (string) $this->client->getResponse()->getContent());
        $this->client->request('GET', '/admin/challenges/'.$created->getId());
        self::assertResponseStatusCodeSame(403);
        $this->client->loginUser($admin);

        // Admin dashboard, badges, weekly pages, and player achievements/scoreboard load cleanly
        $this->client->request('GET', '/admin');
        self::assertResponseIsSuccessful();
        $this->client->request('GET', '/admin/badges');
        self::assertResponseIsSuccessful();
        $this->client->request('GET', '/admin/defi');
        self::assertResponseIsSuccessful();
        $this->client->request('GET', '/achievements');
        self::assertResponseIsSuccessful();
        $this->client->request('GET', '/scoreboard');
        self::assertResponseIsSuccessful();

        self::assertGreaterThanOrEqual(1, self::getContainer()->get(SoumissionRepository::class)->count([]));
    }

    /** @param list<string> $roles */
    private function createUser(string $email, string $pseudo, array $roles): User
    {
        $hasher = self::getContainer()->get(UserPasswordHasherInterface::class);
        $user = new User();
        $user->setEmail($email);
        $user->setPseudo($pseudo);
        $user->setRoles($roles);
        $user->setPassword($hasher->hashPassword($user, 'Password123!'));
        $this->em->persist($user);

        return $user;
    }

    private function createChallenge(
        string $titre,
        string $slug,
        string $categorie,
        Difficulty $difficulte,
        int $points,
        string $plainFlag,
        ?string $indice,
        int $coutIndice,
    ): Challenge {
        $challenge = new Challenge();
        $challenge->setTitre($titre);
        $challenge->setSlug($slug);
        $challenge->setDescriptionCourte('Description '.$titre);
        $challenge->setEnonce('Énoncé '.$titre);
        $challenge->setCategorie($categorie);
        $challenge->setDifficulte($difficulte);
        $challenge->setPoints($points);
        $challenge->setFlagHash((string) password_hash($plainFlag, PASSWORD_DEFAULT));
        $challenge->setIndice($indice);
        $challenge->setCoutIndice($coutIndice);
        $challenge->setActif(true);
        $this->em->persist($challenge);

        return $challenge;
    }
}
