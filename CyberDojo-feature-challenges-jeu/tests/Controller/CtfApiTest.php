<?php

namespace App\Tests\Controller;

use App\Entity\Challenge;
use App\Entity\Certificat;
use App\Entity\Ctf;
use App\Entity\ParticipationCtf;
use App\Enum\TypeCertificat;
use App\Tests\CtfTestCase;
use Doctrine\ORM\EntityManagerInterface;

final class CtfApiTest extends CtfTestCase
{
    public function testFlagSubmissionCompletesCtfAndDeliversCertificate(): void
    {
        $this->login('elite@cyberdojo.local');

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        /** @var Ctf $ctf */
        $ctf = $em->getRepository(Ctf::class)->findOneBy(['slug' => 'hack-the-box-starter']);
        self::assertNotNull($ctf);

        $crawler = $this->client->request('GET', '/ctf/'.$ctf->getSlug());
        self::assertResponseIsSuccessful();
        $csrf = $crawler->filter('[data-controller="ctf"]')->attr('data-ctf-csrf-value');
        self::assertNotEmpty($csrf);

        $flags = [];
        foreach ($ctf->getChallenges() as $challenge) {
            $flags[$challenge->getTitre()] = match ($challenge->getTitre()) {
                'Terminal XSS' => 'CYBERDOJO{xss_is_fun}',
                'Coffre Cookies' => 'CYBERDOJO{cookie_monster}',
                default => null,
            };
        }

        foreach ($flags as $titre => $flag) {
            /** @var Challenge $challenge */
            $challenge = $em->getRepository(Challenge::class)->findOneBy(['titre' => $titre]);
            self::assertNotNull($challenge);

            $this->client->request(
                'POST',
                sprintf('/api/ctf/%s/challenges/%d/flag', $ctf->getSlug(), $challenge->getId()),
                server: ['CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => $csrf],
                content: json_encode(['flag' => $flag], JSON_THROW_ON_ERROR),
            );
            self::assertResponseIsSuccessful();
            self::assertSame(true, json_decode((string) $this->client->getResponse()->getContent(), true)['correct']);
        }

        $em->clear();
        /** @var ParticipationCtf $participation */
        $participation = $em->getRepository(ParticipationCtf::class)->findOneBy(['ctf' => $ctf, 'user' => $this->user('elite@cyberdojo.local')]);
        self::assertNotNull($participation);
        self::assertSame('terminee', $participation->getStatut()->value);

        /** @var Certificat|null $certificat */
        $certificat = $em->getRepository(Certificat::class)->findOneBy(['ctf' => $ctf, 'type' => TypeCertificat::Ctf]);
        self::assertNotNull($certificat);
        self::assertStringContainsString('Rawen GHANMI', $certificat->getNomAffiche());
        self::assertNotNull($certificat->getFichierPdf());
        self::assertFileExists(\dirname(__DIR__, 2).'/public/'.$certificat->getFichierPdf());

        // Envoi répété : le flag est déjà validé, aucun nouveau certificat n'est créé.
        $challenge = $em->getRepository(Challenge::class)->findOneBy(['titre' => 'Terminal XSS']);
        $this->client->request(
            'POST',
            sprintf('/api/ctf/%s/challenges/%d/flag', $ctf->getSlug(), $challenge->getId()),
            server: ['CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => $csrf],
            content: json_encode(['flag' => 'CYBERDOJO{xss_is_fun}'], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        self::assertTrue($data['dejaResolu']);
        self::assertSame(1, (int) $em->getRepository(Certificat::class)->count(['ctf' => $ctf]));

        unlink(\dirname(__DIR__, 2).'/public/'.$certificat->getFichierPdf());
    }

    public function testWrongFlagIsRejected(): void
    {
        $this->login('elite@cyberdojo.local');

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        /** @var Challenge $challenge */
        $challenge = $em->getRepository(Challenge::class)->findOneBy(['titre' => 'Terminal XSS']);
        $ctf = $em->getRepository(Ctf::class)->findOneBy(['slug' => 'hack-the-box-starter']);
        self::assertNotNull($challenge);
        self::assertNotNull($ctf);

        $crawler = $this->client->request('GET', '/ctf/'.$ctf->getSlug());
        $csrf = $crawler->filter('[data-controller="ctf"]')->attr('data-ctf-csrf-value');

        $this->client->request(
            'POST',
            sprintf('/api/ctf/%s/challenges/%d/flag', $ctf->getSlug(), $challenge->getId()),
            server: ['CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => $csrf],
            content: json_encode(['flag' => 'CYBERDOJO{nope}'], JSON_THROW_ON_ERROR),
        );

        self::assertResponseIsSuccessful();
        self::assertSame(false, json_decode((string) $this->client->getResponse()->getContent(), true)['correct']);
    }
}
