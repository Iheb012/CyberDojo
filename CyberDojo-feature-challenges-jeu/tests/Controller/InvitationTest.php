<?php

namespace App\Tests\Controller;

use App\Entity\InvitationEquipe;
use App\Tests\CtfTestCase;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mailer\EventListener\MessageLoggerListener;

final class InvitationTest extends CtfTestCase
{
    public function testExternalGuestAcceptsInvitationAndGetsScopedAccess(): void
    {
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        /** @var InvitationEquipe $invitation */
        $invitation = $em->getRepository(InvitationEquipe::class)->findOneBy(['email' => 'invite@example.com']);
        self::assertNotNull($invitation);
        $ctf = $invitation->getCtf();
        self::assertNotNull($ctf);

        $crawler = $this->client->request('GET', '/invitation/accept?token='.$invitation->getToken());
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1.cd-heading', 'Invitation à la CTF');
        self::assertSame(0, $crawler->filter('input[type="email"]')->count());

        $form = $crawler->selectButton('Accepter et rejoindre le CTF')->form();
        $this->client->submit($form);

        self::assertResponseRedirects('/ctf/'.$ctf->getSlug());

        // Le listener est réinitialisé à chaque requête : lire le courriel avant le redirect.
        /** @var MessageLoggerListener $logger */
        $logger = static::getContainer()->get('mailer.message_logger_listener');
        $messages = $logger->getEvents()->getMessages();
        self::assertCount(1, $messages);
        self::assertSame('elite@cyberdojo.local', $messages[0]->getTo()[0]->getAddress());
        self::assertStringContainsString('Invitation acceptée', $messages[0]->getSubject());

        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1.cd-heading', $ctf->getTitre());

        // Le token de session n'autorise QUE cette CTF : toute autre mission est refusée
        // et renvoie le visiteur anonyme vers la connexion.
        $this->client->request('GET', '/ctf/black-badge-final');
        self::assertResponseRedirects('/connexion');
    }
}
