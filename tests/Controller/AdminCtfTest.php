<?php

namespace App\Tests\Controller;

use App\Tests\CtfTestCase;

/** La console d'administration est réservée au commandant et affiche des données réelles. */
final class AdminCtfTest extends CtfTestCase
{
    public function testAdminConsoleListsCtfAgentsInvitationsAndCertificates(): void
    {
        $this->login('admin@cyberdojo.local');
        $crawler = $this->client->request('GET', '/admin/ctf');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1.cd-heading', 'Console CTF');
        $html = $this->client->getResponse()->getContent();
        self::assertStringContainsString('Missions CTF', $html);
        self::assertStringContainsString('Invitations et états d’envoi', $html);
        self::assertStringContainsString('Agents et progression', $html);
        self::assertStringContainsString('invite@example.com', $html);
        self::assertStringContainsString('CD-COURS-FIXTURE01', $html);
    }

    public function testPlayerCannotOpenAdminConsole(): void
    {
        $this->login('elite@cyberdojo.local');
        $this->client->request('GET', '/admin/ctf');

        self::assertResponseStatusCodeSame(403);
    }
}
