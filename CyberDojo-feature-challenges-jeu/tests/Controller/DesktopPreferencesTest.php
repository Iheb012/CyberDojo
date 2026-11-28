<?php

namespace App\Tests\Controller;

use App\Entity\InvitationEquipe;
use App\Enum\StatutInvitation;
use App\Tests\CtfTestCase;
use Doctrine\ORM\EntityManagerInterface;

/** Bureau épuré, cours certifiés seulement et aucune auto-acceptation par le capitaine. */
final class DesktopPreferencesTest extends CtfTestCase
{
    public function testDesktopHasNoChallengeShortcutAndOffersThemeSwitch(): void
    {
        $this->login('elite@cyberdojo.local');
        $crawler = $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertStringNotContainsString('Mes challenges', $crawler->text());
        self::assertSame(0, $crawler->filter('[data-desktop-window-id="challenges"]')->count());
        self::assertSame(1, $crawler->filter('.cd-theme-toggle[data-action="desktop#cycleTheme"]')->count());
        self::assertStringContainsString('Matrix', $crawler->text());
    }

    public function testCertifiedCoursesShowOnlyNameAndModules(): void
    {
        $this->login('elite@cyberdojo.local');
        $crawler = $this->client->request('GET', '/cours');

        self::assertResponseIsSuccessful();
        $cadre = $crawler->filter('turbo-frame#cd-frame-cours');
        self::assertSame(0, $cadre->filter('a, button')->count(), 'Aucun bouton de reprise de cours.');
        $texte = $cadre->text();
        self::assertStringContainsString('Fondamentaux Web', $texte);
        self::assertStringContainsString('HTTP et navigateur', $texte);
        self::assertStringContainsString('Cryptographie appliquée', $texte);
        self::assertStringNotContainsString('Ouvrir', $texte);
    }

    public function testNonCertifiedPlayerHasNoCourseListed(): void
    {
        $this->login('member@cyberdojo.local');
        $crawler = $this->client->request('GET', '/cours');

        self::assertResponseIsSuccessful();
        $texte = $crawler->filter('turbo-frame#cd-frame-cours')->text();
        self::assertStringContainsString('Aucun cours certifié', $texte);
        self::assertStringNotContainsString('Fondamentaux Web', $texte);
    }

    public function testCaptainCannotSeeAnAcceptButtonForTheInvitationHeSent(): void
    {
        $this->login('elite@cyberdojo.local');
        $crawler = $this->client->request('GET', '/ctf/vulnhub-dojo-lab');

        self::assertResponseIsSuccessful();
        $html = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('invite@example.com', $html);
        self::assertStringNotContainsString('Ouvrir le lien', $html);
        self::assertStringNotContainsString('/invitation/accept?token=', $html);
        self::assertStringNotContainsString('Accepter et rejoindre le CTF', $html);
    }

    public function testCaptainCannotAcceptHisOwnInvitationEvenWithTheDirectLink(): void
    {
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        /** @var InvitationEquipe|null $modele */
        $modele = $em->getRepository(InvitationEquipe::class)->findOneBy(['email' => 'invite@example.com']);
        self::assertNotNull($modele);

        $propre = (new InvitationEquipe())
            ->setEmail('elite@cyberdojo.local')
            ->setToken(bin2hex(random_bytes(32)))
            ->setCtf($modele->getCtf())
            ->setEquipe($modele->getEquipe())
            ->setInvitedBy($modele->getInvitedBy())
            ->setExpireLe(new \DateTimeImmutable('+7 days'))
            ->setStatut(StatutInvitation::EnAttente);
        $em->persist($propre);
        $em->flush();

        $this->login('elite@cyberdojo.local');
        $crawler = $this->client->request('GET', '/invitation/accept?token='.$propre->getToken());

        self::assertResponseStatusCodeSame(403);
        self::assertStringContainsString('ne peut ni l’accepter ni la refuser', $crawler->text());
        self::assertSame(0, $crawler->filter('form[action*="/invitation/accept"]')->count());
        self::assertSame(StatutInvitation::EnAttente, $propre->getStatut());
    }
}
