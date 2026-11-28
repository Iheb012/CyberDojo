<?php

namespace App\Tests\Controller;

use App\Entity\Certificat;
use App\Entity\Cours;
use App\Entity\User;
use App\Enum\TypeCertificat;
use App\Tests\CtfTestCase;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * Espace personnel des certificats (/mes-certificats) : liste, téléchargement
 * groupé ou individuel, et refus d'accès aux certificats d'un autre agent.
 *
 * Les certificats des fixtures appartiennent à elite@cyberdojo.local :
 * CD-COURS-FIXTURE01 et CD-COURS-FIXTURE02.
 */
final class CertificateWorkspaceTest extends CtfTestCase
{
    private const CODE_COURS_1 = 'CD-COURS-FIXTURE01';
    private const CODE_COURS_2 = 'CD-COURS-FIXTURE02';

    public function testWorkspaceListsOwnCertificatesWithSelectionCheckboxes(): void
    {
        $this->login('elite@cyberdojo.local');

        $crawler = $this->client->request('GET', '/mes-certificats');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1.cd-heading', 'Mes certificats');
        self::assertGreaterThanOrEqual(2, $crawler->filter('.cd-card')->count());
        self::assertStringContainsString(self::CODE_COURS_1, $crawler->text());
        self::assertStringContainsString(self::CODE_COURS_2, $crawler->text());

        $codes = $crawler->filter('input.cd-cert-check[type="checkbox"]')->each(
            static fn ($checkbox): string => (string) $checkbox->attr('value'),
        );
        self::assertContains(self::CODE_COURS_1, $codes);
        self::assertContains(self::CODE_COURS_2, $codes);
    }

    public function testDownloadingTwoOwnCertificatesReturnsPdfOrZipArchive(): void
    {
        $this->login('elite@cyberdojo.local');

        $this->client->request('POST', '/mes-certificats/telecharger', [
            'codes' => [self::CODE_COURS_1, self::CODE_COURS_2],
        ]);

        self::assertResponseIsSuccessful();
        $response = $this->client->getResponse();
        $contentType = (string) $response->headers->get('Content-Type');
        self::assertTrue(
            str_contains($contentType, 'application/pdf') || str_contains($contentType, 'application/zip'),
            sprintf('Type de téléchargement inattendu : %s', $contentType),
        );

        $contenu = (string) $response->getContent();
        self::assertGreaterThan(100, strlen($contenu));
        self::assertTrue(
            str_starts_with($contenu, '%PDF') || str_starts_with($contenu, 'PK'),
            'La réponse doit être un PDF ou une archive ZIP exploitable.',
        );
    }

    public function testDownloadingOneOwnCertificateReturnsPdf(): void
    {
        $this->login('elite@cyberdojo.local');

        $this->client->request('POST', '/mes-certificats/telecharger', [
            'codes' => [self::CODE_COURS_1],
        ]);

        self::assertResponseIsSuccessful();
        $response = $this->client->getResponse();
        self::assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        self::assertStringStartsWith('%PDF', (string) $response->getContent());
    }

    public function testCertificatePdfEndpointServesApplicationPdf(): void
    {
        $this->login('elite@cyberdojo.local');

        $this->client->request('GET', '/mes-certificats/'.self::CODE_COURS_1.'/pdf');

        self::assertResponseIsSuccessful();
        $response = $this->client->getResponse();
        self::assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        self::assertStringContainsString(self::CODE_COURS_1, (string) $response->headers->get('Content-Disposition'));
        self::assertStringStartsWith('%PDF', (string) $response->getContent());
    }

    public function testAnotherUsersCertificateIsForbidden(): void
    {
        $this->login('elite@cyberdojo.local');
        $codeEtranger = $this->createCertificateFor('member@cyberdojo.local', 'CD-TEST-AUTRE-001');

        $this->client->request('GET', '/mes-certificats/'.$codeEtranger.'/pdf');
        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);

        $this->client->request('GET', '/mes-certificats/'.$codeEtranger);
        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    public function testLeaderboardAndProfileUseRealFixtureData(): void
    {
        $this->login('elite@cyberdojo.local');
        $points = $this->user('elite@cyberdojo.local')->getPoints();
        self::assertGreaterThan(0, $points);

        $crawler = $this->client->request('GET', '/mon-classement');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1.cd-heading', 'Classement CTF');
        self::assertStringContainsString('Rawen GHANMI', $crawler->text());
        self::assertStringContainsString('Commandant', $crawler->text());
        $ligne = $crawler->filterXPath('//tbody/tr[contains(., "Rawen GHANMI")]');
        self::assertCount(1, $ligne);
        self::assertStringContainsString((string) $points, $ligne->text());

        $crawler = $this->client->request('GET', '/mon-profil');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1.cd-heading', 'Rawen GHANMI');
        self::assertGreaterThanOrEqual(5, $crawler->filter('article.cd-card')->count());
        $texte = $crawler->text();
        self::assertStringContainsString('elite@cyberdojo.local', $texte);
        self::assertStringContainsString('Points CyberDojo', $texte);
        self::assertStringContainsString((string) $points, $texte);
        self::assertStringContainsString(self::CODE_COURS_1, $texte);
        self::assertStringContainsString(self::CODE_COURS_2, $texte);
    }

    /** Crée un certificat possédé par un autre agent que celui connecté. */
    private function createCertificateFor(string $email, string $code): string
    {
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        /** @var Cours|null $cours */
        $cours = $em->getRepository(Cours::class)->findOneBy(['slug' => 'fondamentaux-web']);
        self::assertNotNull($cours);

        $destinataire = $this->user($email);
        self::assertInstanceOf(User::class, $destinataire);

        $certificat = (new Certificat())
            ->setType(TypeCertificat::Cours)
            ->setCode($code)
            ->setNomAffiche($destinataire->getPseudo())
            ->setDestinataire($destinataire)
            ->setCours($cours);
        $em->persist($certificat);
        $em->flush();
        $em->clear();

        return $code;
    }
}
