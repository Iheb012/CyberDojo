<?php

namespace App\Tests\Controller;

use App\Entity\InvitationEquipe;
use App\Enum\StatutInvitation;
use App\Tests\CtfTestCase;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DomCrawler\Crawler;

/** Contrôles de sécurité du parcours d'acceptation des invitations CTF. */
final class InvitationSecurityTest extends CtfTestCase
{
    public function testAcceptancePageHasNoEmailInput(): void
    {
        $invitation = $this->invitation();

        $crawler = $this->acceptation($invitation);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1.cd-heading', 'Invitation à la CTF');

        $formulaires = $crawler->filter('form[action*="/invitation/accept"]');
        self::assertCount(2, $formulaires, 'Un bouton accepter et un bouton refuser.');
        self::assertSame(0, $formulaires->filter('input[type="email"]')->count());
        $accepter = $formulaires->first();
        self::assertSame(1, $accepter->filter('input[type="hidden"][name="_token"]')->count());
        self::assertStringContainsString('Accepter et rejoindre le CTF', $accepter->text());
        self::assertStringContainsString('Refuser l’invitation', $formulaires->last()->text());
        self::assertStringContainsString('invite@example.com', $crawler->text());

        // Le lien d'inscription est pré-rempli avec l'adresse de l'invitation.
        $register = $crawler->filter('.cd-help a[href*="/inscription"]');
        self::assertStringContainsString('email=invite', (string) $register->attr('href'));
    }

    public function testAcceptanceTokenCannotBeReused(): void
    {
        $invitation = $this->invitation();
        $crawler = $this->acceptation($invitation);
        $csrf = $this->jetonCsrf($crawler);

        $this->client->submit($crawler->selectButton('Accepter et rejoindre le CTF')->form());
        self::assertResponseRedirects();
        self::assertSame(StatutInvitation::Acceptee, $this->invitation()->getStatut());

        $this->client->request('GET', '/invitation/accept?token='.$invitation->getToken());
        self::assertResponseStatusCodeSame(410);
        self::assertSelectorTextContains('.cd-alert-error', 'déjà été traitée');

        $this->client->request('POST', '/invitation/accept?token='.$invitation->getToken(), [
            '_token' => $csrf,
        ]);
        self::assertResponseStatusCodeSame(410);
        self::assertSame(StatutInvitation::Acceptee, $this->invitation()->getStatut());
    }

    public function testExpiredTokenIsRefused(): void
    {
        $invitation = $this->invitation();
        $csrf = $this->jetonCsrf($this->acceptation($invitation));

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $invitation->setExpireLe(new \DateTimeImmutable('-1 day'));
        $em->flush();
        $em->clear();

        $this->client->request('GET', '/invitation/accept?token='.$invitation->getToken());
        self::assertResponseStatusCodeSame(410);
        self::assertSelectorTextContains('.cd-alert-error', 'expiré');

        $this->client->request('POST', '/invitation/accept?token='.$invitation->getToken(), [
            '_token' => $csrf,
        ]);
        self::assertResponseStatusCodeSame(410);
        self::assertSame(StatutInvitation::Expiree, $this->invitation()->getStatut());
    }

    public function testWrongLoggedInUserCannotAccept(): void
    {
        $invitation = $this->invitation();
        $csrf = $this->jetonCsrf($this->acceptation($invitation));
        $this->login('member@cyberdojo.local');

        $crawler = $this->client->request('GET', '/invitation/accept?token='.$invitation->getToken());
        // La fenêtre d'invitation reste lisible : plus de page « indisponible ».
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.cd-alert-warning', 'liée à l’adresse');
        self::assertStringContainsString($invitation->getCtf()->getTitre(), $crawler->text());
        self::assertStringContainsString($invitation->getEquipe()->getNom(), $crawler->text());
        self::assertSame(2, $crawler->filter('form[action*="/invitation/accept"]')->count());

        $this->client->request('POST', '/invitation/accept?token='.$invitation->getToken(), [
            '_token' => $csrf,
        ]);
        self::assertResponseRedirects('/connexion');
        self::assertSame(StatutInvitation::EnAttente, $this->invitation()->getStatut());
    }

    public function testUnauthorizedVisitorCannotOpenCtfPage(): void
    {
        $this->login('member@cyberdojo.local');
        $ctf = $this->invitation()->getCtf();
        self::assertNotNull($ctf);

        $this->client->request('GET', '/ctf/'.$ctf->getSlug());
        self::assertResponseStatusCodeSame(403);
    }

    private function acceptation(InvitationEquipe $invitation): Crawler
    {
        return $this->client->request('GET', '/invitation/accept?token='.$invitation->getToken());
    }

    private function jetonCsrf(Crawler $crawler): string
    {
        return (string) $crawler->filter('form[action*="/invitation/accept"] input[name="_token"]')->attr('value');
    }

    private function invitation(): InvitationEquipe
    {
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        /** @var InvitationEquipe|null $invitation */
        $invitation = $em->getRepository(InvitationEquipe::class)->findOneBy(['email' => 'invite@example.com']);
        self::assertNotNull($invitation);

        return $invitation;
    }
}
