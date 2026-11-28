<?php

namespace App\Tests\Controller;

use App\Tests\CtfTestCase;
use Symfony\Component\HttpFoundation\Response;

/** Contrôles d'accès : API du labyrinthe, cours et missions CTF. */
final class AccessControlTest extends CtfTestCase
{
    public function testAnonymousCannotReadGameApiChallenge(): void
    {
        $this->client->request('GET', '/api/jeu/challenges/1');

        self::assertContains(
            $this->client->getResponse()->getStatusCode(),
            [Response::HTTP_UNAUTHORIZED, Response::HTTP_FORBIDDEN],
            'Une requête anonyme sur l\'API du jeu doit être refusée en 401 ou 403.',
        );
    }

    public function testAnonymousCannotOpenCoursesPage(): void
    {
        $this->client->request('GET', '/cours');

        $statut = $this->client->getResponse()->getStatusCode();
        if (in_array($statut, [Response::HTTP_FOUND, Response::HTTP_SEE_OTHER], true)) {
            self::assertResponseRedirects('/connexion');

            return;
        }

        self::assertContains($statut, [Response::HTTP_UNAUTHORIZED, Response::HTTP_FORBIDDEN]);
    }

    public function testNonEligibleMemberCannotReadGameApiChallenge(): void
    {
        $this->login('member@cyberdojo.local');

        $this->client->request('GET', '/api/jeu/challenges/1');

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    public function testUnauthorizedMemberCannotOpenCtfPage(): void
    {
        $this->login('member@cyberdojo.local');

        $this->client->request('GET', '/ctf/hack-the-box-starter');

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }
}
