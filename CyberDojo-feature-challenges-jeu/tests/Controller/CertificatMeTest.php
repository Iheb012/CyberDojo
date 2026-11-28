<?php

namespace App\Tests\Controller;

use App\Entity\Certificat;
use App\Entity\Cours;
use App\Entity\User;
use App\Enum\TypeCertificat;
use App\Repository\CertificatRepository;
use App\Repository\CoursRepository;
use App\Service\CertificatService;
use App\Tests\CtfTestCase;

final class CertificatMeTest extends CtfTestCase
{
    public function testAnotherUsersCertificateIsInvisibleEverywhere(): void
    {
        $this->login('member@cyberdojo.local');

        $this->client->request('GET', '/mes-certificats/CD-COURS-FIXTURE01');
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/mes-certificats/CD-COURS-FIXTURE01/pdf');
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/certificats/CD-COURS-FIXTURE01');
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/certificats/CD-COURS-FIXTURE01/pdf');
        self::assertResponseStatusCodeSame(403);

        $crawler = $this->client->request('GET', '/mes-certificats');
        self::assertResponseIsSuccessful();
        self::assertStringNotContainsString('CD-COURS-FIXTURE01', $crawler->text());
    }

    public function testOwnerCanPreviewAndDownloadOnlyHisCertificates(): void
    {
        $this->login('elite@cyberdojo.local');

        /** @var CertificatRepository $repo */
        $repo = static::getContainer()->get(CertificatRepository::class);
        /** @var User $owner */
        $owner = $this->user('elite@cyberdojo.local');
        self::assertCount(2, $repo->findForUser($owner));

        $crawler = $this->client->request('GET', '/mes-certificats');
        self::assertResponseIsSuccessful();
        self::assertSame(2, $crawler->filter('input.cd-cert-check')->count());
        self::assertStringContainsString('CD-COURS-FIXTURE01', $crawler->text());

        $this->client->request('GET', '/mes-certificats/CD-COURS-FIXTURE01');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('CERTIFICAT DE RÉUSSITE', $this->client->getResponse()->getContent());
        self::assertStringContainsString('Rawen GHANMI', $this->client->getResponse()->getContent());

        $this->client->request('POST', '/mes-certificats/telecharger', ['codes' => ['CD-COURS-FIXTURE01']]);
        self::assertResponseIsSuccessful();
        self::assertStringStartsWith('%PDF', (string) $this->client->getResponse()->getContent());
        self::assertStringContainsString('attachment; filename="CD-COURS-FIXTURE01.pdf"', (string) $this->client->getResponse()->headers->get('Content-Disposition'));

        $this->client->request('POST', '/mes-certificats/telecharger', [
            'codes' => ['CD-COURS-FIXTURE01', 'CD-COURS-FIXTURE02'],
        ]);
        self::assertResponseIsSuccessful();
        self::assertSame('application/zip', $this->client->getResponse()->headers->get('Content-Type'));
        self::assertStringStartsWith('PK', (string) $this->client->getResponse()->getContent());

        $this->client->request('POST', '/mes-certificats/telecharger', ['codes' => ['CD-ETRANGER-TEST']]);
        self::assertResponseRedirects('/mes-certificats');
    }

    public function testCourseCertificateRequiresEveryModuleValidation(): void
    {
        /** @var CoursRepository $coursRepo */
        $coursRepo = static::getContainer()->get(CoursRepository::class);
        /** @var CertificatRepository $certificats */
        $certificats = static::getContainer()->get(CertificatRepository::class);
        /** @var User $member */
        $member = $this->user('member@cyberdojo.local');
        $cours = $coursRepo->findOneBy(['slug' => 'fondamentaux-web']);
        self::assertNotNull($cours);
        $module = $cours->getModulesOrdonnes()[0] ?? null;
        self::assertNotNull($module);
        self::assertNotNull($module->getId());

        /** @var CertificatService $service */
        $service = static::getContainer()->get(CertificatService::class);
        try {
            $service->delivrerPourCours($member, $cours, []);
            self::fail('Un certificat ne doit pas être délivré sans validation des modules.');
        } catch (\LogicException $exception) {
            self::assertStringContainsString('Tous les modules', $exception->getMessage());
        }
        self::assertNull($certificats->findForCours($member, $cours));

        $this->login('member@cyberdojo.local');
        $crawler = $this->client->request('GET', '/cours/'.$cours->getSlug());
        self::assertResponseIsSuccessful();
        $tokenModule = $crawler->filter('form[action$="/valider"] input[name="_token"]')->attr('value');
        self::assertNotNull($tokenModule);

        $this->client->request('POST', '/cours/'.$cours->getSlug().'/modules/'.$module->getId().'/valider', ['_token' => $tokenModule]);
        self::assertResponseRedirects('/cours/'.$cours->getSlug());

        $crawler = $this->client->request('GET', '/cours/'.$cours->getSlug());
        self::assertResponseIsSuccessful();
        $tokenCours = $crawler->filter('form[action$="/terminer"] input[name="_token"]')->attr('value');
        self::assertNotNull($tokenCours);

        $this->client->request('POST', '/cours/'.$cours->getSlug().'/terminer', ['_token' => $tokenCours]);
        self::assertResponseRedirects();

        $certificat = $certificats->findForCours($member, $cours);
        self::assertNotNull($certificat);
        self::assertSame(TypeCertificat::Cours, $certificat->getType());
        self::assertNotNull($certificat->getFichierPdf());

        $chemin = \dirname(__DIR__, 2).'/public/'.$certificat->getFichierPdf();
        try {
            self::assertFileExists($chemin);
        } finally {
            if (is_file($chemin)) {
                unlink($chemin);
            }
        }
    }

    public function testRankingAndProfileUseRealUserData(): void
    {
        $this->login('elite@cyberdojo.local');

        $crawler = $this->client->request('GET', '/mon-classement');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Classement CTF', $crawler->text());
        self::assertStringContainsString('Rawen GHANMI', $crawler->text());

        $crawler = $this->client->request('GET', '/mon-profil');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('elite@cyberdojo.local', $crawler->text());
        self::assertStringContainsString('Certificats obtenus', $crawler->text());
        self::assertStringContainsString('CD-COURS-FIXTURE01', $crawler->text());

        $this->login('member@cyberdojo.local');
        $this->client->request('GET', '/mon-classement');
        self::assertResponseIsSuccessful();
        $this->client->request('GET', '/mon-profil');
        self::assertResponseIsSuccessful();
    }
}
