<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Tests\CtfTestCase;
use Doctrine\ORM\EntityManagerInterface;

final class PublicPagesTest extends CtfTestCase
{
    public function testDashboardUsesModernDarkStyleAndMobileViewport(): void
    {
        $crawler = $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1.cd-heading', 'Bienvenue');
        self::assertSelectorTextContains('.cd-window-title', 'Mon bureau');
        self::assertSelectorTextContains('.cd-footer', 'Learn');
        self::assertSelectorExists('.cd-statusstrip');
        self::assertStringContainsString('width=device-width', (string) $crawler->filter('meta[name="viewport"]')->attr('content'));

        $texte = $crawler->text();
        foreach (['SYSTEM ONLINE', 'LIEN CHIFFRÉ', 'CYBERDOJO OS', 'whoami', 'MAILER_DSN', '.env.local'] as $detailTechnique) {
            self::assertStringNotContainsString($detailTechnique, $texte);
        }
    }

    public function testCtfListShowsReadyMissionsWithSvgIcons(): void
    {
        $crawler = $this->client->request('GET', '/ctf');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1.cd-heading', 'CTF Arena');
        self::assertGreaterThanOrEqual(4, $crawler->filter('.cd-card')->count());
        self::assertGreaterThanOrEqual(4, $crawler->filter('.cd-card-icon svg')->count());
        self::assertSelectorTextContains('.cd-window-bar', 'Missions CTF');
    }

    public function testLoginAndRegistrationPagesArePublic(): void
    {
        $this->client->request('GET', '/connexion');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('input[name="_username"]');
        self::assertSelectorExists('input[name="_csrf_token"]');

        $crawler = $this->client->request('GET', '/inscription');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('form[name="registration_form"]');
        self::assertGreaterThan(0, $crawler->filter('input[type="email"]')->count());
        self::assertStringNotContainsString('Plain password', $crawler->text());
    }

    public function testRegistrationCreatesANewMemberAccount(): void
    {
        $crawler = $this->client->request('GET', '/inscription');
        $form = $crawler->selectButton('Créer mon compte')->form();
        $form['registration_form[email]'] = 'nouveau@cyberdojo.test';
        $form['registration_form[pseudo]'] = 'NouveauAgent';
        $form['registration_form[plainPassword][first]'] = 'MotDePasse!2026';
        $form['registration_form[plainPassword][second]'] = 'MotDePasse!2026';
        $form['registration_form[agreeTerms]']->tick();

        $this->client->submit($form);
        self::assertResponseRedirects('/connexion');

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        /** @var User|null $user */
        $user = $em->getRepository(User::class)->findOneBy(['email' => 'nouveau@cyberdojo.test']);
        self::assertNotNull($user);
        self::assertSame('NouveauAgent', $user->getPseudo());
        self::assertNotSame('MotDePasse!2026', $user->getPassword());
        self::assertTrue($user->isVerified());
    }

    public function testUnauthorizedVisitorCannotOpenCtfBuilder(): void
    {
        $this->client->request('GET', '/ctf/nouveau');

        self::assertResponseRedirects('/connexion');
    }

    public function testNonCertifiedMemberHasEveryCtfButtonDisabled(): void
    {
        $this->login('member@cyberdojo.local');
        $crawler = $this->client->request('GET', '/ctf');

        self::assertResponseIsSuccessful();
        self::assertSame(5, $crawler->filter('button[disabled]')->count());
        self::assertSelectorTextContains('.cd-lock-note', 'Accès réservé aux agents certifiés');

        $this->client->request('GET', '/ctf/hack-the-box-starter');
        self::assertResponseStatusCodeSame(403);

        // Le simple membre ne peut pas non plus soumettre de flag via l'API.
        $this->client->request('POST', '/api/ctf/hack-the-box-starter/challenges/1/flag',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: '{"flag":"CYBERDOJO{test}"}',
        );
        self::assertResponseStatusCodeSame(403);
    }

    public function testLocalMailboxListsSentMessages(): void
    {
        $this->login('elite@cyberdojo.local');

        $directory = \dirname(__DIR__, 2).'/var/mail';
        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }
        $file = $directory.'/'.date('Ymd-His').'-test.eml';
        file_put_contents($file, "From: dojo@cyberdojo.test\r\nTo: elite@cyberdojo.local\r\nSubject: Test boîte locale\r\n\r\nCorps du message");

        try {
            $crawler = $this->client->request('GET', '/courrier');
            self::assertResponseIsSuccessful();
            self::assertSelectorTextContains('h1.cd-heading', 'Messages envoyés');
            self::assertSelectorTextContains('.cd-list-item', 'Test boîte locale');

            $texte = $crawler->text();
            foreach (['MAILER_DSN', '.env.local', 'cyberdojo://mailbox', 'mail --list', '.eml'] as $detailTechnique) {
                self::assertStringNotContainsString($detailTechnique, $texte);
            }
        } finally {
            unlink($file);
        }
    }
}
