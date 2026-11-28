<?php

namespace App\Tests\Controller;

use App\Entity\InvitationEquipe;
use App\Entity\ParticipationCtf;
use App\Enum\StatutInvitation;
use App\Tests\CtfTestCase;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Nouveau parcours d'acceptation : /invitation/accept?token=... sans saisie
 * d'adresse e-mail, avec jeton CSRF, consommation du token et verrouillage
 * de l'invitation sur son destinataire.
 */
final class InvitationNoEmailTest extends CtfTestCase
{
    public function testAcceptPageShowsCtfTitleAndInvitedEmailWithoutEmailInput(): void
    {
        $invitation = $this->invitation();
        $ctf = $invitation->getCtf();
        self::assertNotNull($ctf);

        $crawler = $this->client->request('GET', $this->acceptUrl($invitation));

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1.cd-heading', $ctf->getTitre());
        self::assertStringContainsString($invitation->getEmail(), $crawler->text());
        self::assertSame(0, $crawler->filter('input[type="email"]')->count());
    }

    public function testPostWithValidCsrfAndNoEmailAcceptsInvitation(): void
    {
        $invitation = $this->invitation();
        $ctf = $invitation->getCtf();
        self::assertNotNull($ctf);

        $crawler = $this->client->request('GET', $this->acceptUrl($invitation));
        self::assertResponseIsSuccessful();
        self::assertSame(0, $crawler->filter('input[type="email"]')->count());

        // Le formulaire ne contient que le jeton CSRF : aucune adresse à ressaisir.
        $form = $crawler->filter('form')->first()->form();
        $this->client->submit($form);

        self::assertResponseRedirects('/ctf/'.$ctf->getSlug());
        self::assertSame(StatutInvitation::Acceptee, $this->statut($invitation));
    }

    public function testAcceptedTokenCannotBeUsedTwice(): void
    {
        $invitation = $this->invitation();
        $email = $invitation->getEmail();
        $url = $this->acceptUrl($invitation);

        $crawler = $this->client->request('GET', $url);
        $csrf = (string) $crawler->filter('form input[name="_token"]')->attr('value');
        $this->client->submit($crawler->filter('form')->first()->form());
        self::assertResponseRedirects();

        $this->client->request('GET', $url);
        self::assertContains($this->client->getResponse()->getStatusCode(), [403, 410]);

        $this->client->request('POST', $url, ['_token' => $csrf]);
        self::assertContains($this->client->getResponse()->getStatusCode(), [403, 410]);

        self::assertSame(StatutInvitation::Acceptee, $this->statut($invitation));

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        self::assertCount(1, $em->getRepository(ParticipationCtf::class)->findByEmailInvite($email));
    }

    public function testLoggedInMemberCannotAcceptInvitationSentToAnotherEmail(): void
    {
        $invitation = $this->invitation();
        $url = $this->acceptUrl($invitation);

        // La fenêtre d'invitation reste consultable avant la connexion : c'est
        // le clic qui déclenche le contrôle d'identité.
        $crawler = $this->client->request('GET', $url);
        $csrf = (string) $crawler->filter('form input[name="_token"]')->attr('value');

        $this->login('member@cyberdojo.local');
        $crawler = $this->client->request('GET', $url);

        self::assertResponseIsSuccessful();
        self::assertStringContainsString($invitation->getEmail(), $crawler->text());
        self::assertSame(0, $crawler->filter('input[type="email"]')->count());
        self::assertSame(2, $crawler->filter('form[action*="/invitation/accept"]')->count());
        self::assertSame(StatutInvitation::EnAttente, $this->statut($invitation));

        $this->client->request('POST', $url, ['_token' => $csrf]);
        self::assertResponseRedirects('/connexion');
        self::assertSame(StatutInvitation::EnAttente, $this->statut($invitation));
    }

    /** Invitation de la fixture (adresse invite@example.com, token de 64 caractères). */
    private function invitation(): InvitationEquipe
    {
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        /** @var InvitationEquipe|null $invitation */
        $invitation = $em->getRepository(InvitationEquipe::class)->findOneBy(['email' => 'invite@example.com']);
        self::assertNotNull($invitation, 'Invitation de test introuvable.');

        return $invitation;
    }

    private function acceptUrl(InvitationEquipe $invitation): string
    {
        return '/invitation/accept?token='.rawurlencode($invitation->getToken());
    }

    private function statut(InvitationEquipe $invitation): StatutInvitation
    {
        $id = $invitation->getId();
        self::assertNotNull($id);

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->clear();
        /** @var InvitationEquipe|null $frais */
        $frais = $em->find(InvitationEquipe::class, $id);
        self::assertNotNull($frais);

        return $frais->getStatut();
    }
}
