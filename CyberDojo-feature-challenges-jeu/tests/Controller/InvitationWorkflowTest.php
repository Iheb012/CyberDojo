<?php

namespace App\Tests\Controller;

use App\Entity\InvitationEquipe;
use App\Enum\StatutInvitation;
use App\Tests\CtfTestCase;
use Doctrine\ORM\EntityManagerInterface;

/** La fenêtre d'invitation affiche tout, puis accepte ou refuse vers la connexion. */
final class InvitationWorkflowTest extends CtfTestCase
{
    public function testInvitationWindowShowsMissionTeamInviterAndExpiration(): void
    {
        $invitation = $this->invitation();
        $crawler = $this->client->request('GET', '/invitation/accept?token='.$invitation->getToken());

        self::assertResponseIsSuccessful();
        $texte = $crawler->text();
        self::assertStringContainsString('Voir', (string) $this->client->getResponse()->getContent());
        self::assertStringContainsString($invitation->getCtf()->getTitre(), $texte);
        self::assertStringContainsString($invitation->getEquipe()->getNom(), $texte);
        self::assertStringContainsString($invitation->getInvitedBy()->getPseudo(), $texte);
        self::assertStringContainsString($invitation->getExpireLe()->format('d/m/Y H:i'), $texte);
        self::assertStringContainsString($invitation->getDelaiExpiration(), $texte);
        self::assertStringNotContainsString($invitation->getInvitedBy()->getEmail(), $texte);
        self::assertStringNotContainsString($invitation->getToken(), $texte);
        self::assertStringContainsString('width=device-width', (string) $crawler->filter('meta[name="viewport"]')->attr('content'));
        foreach (['invitation --view', 'verify --invitation', 'MAILER_DSN', '.env.local'] as $detailTechnique) {
            self::assertStringNotContainsString($detailTechnique, $texte);
        }
        self::assertSame(1, $crawler->filter('button:contains("Accepter et rejoindre le CTF")')->count());
        self::assertSame(1, $crawler->filter('button:contains("Refuser l’invitation")')->count());
        self::assertSame(1, $crawler->filter('button.cd-button-primary')->count());
    }

    public function testRefusalMarksInvitationAndRedirectsToLogin(): void
    {
        $invitation = $this->invitation();
        $crawler = $this->client->request('GET', '/invitation/accept?token='.$invitation->getToken());
        $form = $crawler->selectButton('Refuser l’invitation')->form();

        $this->client->submit($form);

        self::assertResponseRedirects('/connexion');
        self::assertSame(StatutInvitation::Refusee, $this->invitation()->getStatut());

        $this->client->request('GET', '/invitation/accept?token='.$invitation->getToken());
        self::assertResponseStatusCodeSame(410);
        self::assertStringContainsString('déjà été traitée', (string) $this->client->getResponse()->getContent());
    }

    public function testAcceptanceStillOpensTheCtfWindow(): void
    {
        $invitation = $this->invitation();
        $crawler = $this->client->request('GET', '/invitation/accept?token='.$invitation->getToken());
        $form = $crawler->selectButton('Accepter et rejoindre le CTF')->form();

        $this->client->submit($form);

        self::assertResponseRedirects('/ctf/'.$invitation->getCtf()->getSlug());
        self::assertSame(StatutInvitation::Acceptee, $this->invitation()->getStatut());
    }

    private function invitation(): InvitationEquipe
    {
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->clear();
        $invitation = $em->getRepository(InvitationEquipe::class)->findOneBy(['email' => 'invite@example.com']);
        self::assertInstanceOf(InvitationEquipe::class, $invitation);

        return $invitation;
    }
}
