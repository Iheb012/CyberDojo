<?php

namespace App\Tests\Controller;

use App\Entity\Ctf;
use App\Tests\CtfTestCase;
use Doctrine\ORM\EntityManagerInterface;

final class CtfBuilderTest extends CtfTestCase
{
    public function testNonEligibleMemberIsForbidden(): void
    {
        $this->login('member@cyberdojo.local');
        $this->client->request('GET', '/ctf/nouveau');

        self::assertResponseStatusCodeSame(403);
    }

    public function testEligibleUserCanBuildSoloCtf(): void
    {
        $this->login('elite@cyberdojo.local');
        $crawler = $this->client->request('GET', '/ctf/nouveau');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1.cd-heading', 'Construire une mission CTF');

        $form = $crawler->selectButton('Déployer la mission')->form();
        $form['ctf[titre]'] = 'Mission Test Terminal';
        $form['ctf[description]'] = 'CTF créée par un test fonctionnel.';
        $form['ctf[icone]'] = '🧪';
        $form['ctf[difficulte]'] = 'facile';
        $form['ctf[mode]'] = Ctf::MODE_SOLO;
        $form['ctf[pointsRequis]'] = '0';
        if ($form->has('ctf[challenges][0]')) {
            $form['ctf[challenges][0]']->tick();
        }

        $this->client->submit($form);

        self::assertResponseRedirects('/ctf/mission-test-terminal');
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $ctf = $em->getRepository(Ctf::class)->findOneBy(['slug' => 'mission-test-terminal']);
        self::assertNotNull($ctf);
        self::assertSame('🧪', $ctf->getIcone());
        self::assertTrue($ctf->estSolo());
        self::assertSame('elite@cyberdojo.local', $ctf->getCreatedBy()?->getEmail());

        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1.cd-heading', 'Mission Test Terminal');
    }
}
