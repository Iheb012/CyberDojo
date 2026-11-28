<?php

namespace App\Tests\Controller;

use App\Entity\Equipe;
use App\Entity\ParticipationCtf;
use App\Entity\User;
use App\Enum\StatutParticipation;
use App\Tests\CtfTestCase;
use Doctrine\ORM\EntityManagerInterface;

/** Page « Mes équipes » : vrais noms, statuts CTF et droits séparés capitaine / membre. */
final class EquipesPageTest extends CtfTestCase
{
    public function testCaptainSeesHisTeamsRealNamesAndOngoingStatus(): void
    {
        $this->login('elite@cyberdojo.local');
        $crawler = $this->client->request('GET', '/equipes');

        self::assertResponseIsSuccessful();
        $texte = $crawler->text();
        self::assertStringContainsString('Mes équipes', $texte);
        self::assertStringContainsString('Les Penguins', $texte);
        self::assertStringContainsString('VulnHub — Dojo Lab', $texte);
        self::assertStringContainsString('Rawen GHANMI', $texte);
        self::assertStringContainsString('En cours', $texte);
        self::assertStringNotContainsString('Trainee_01', $texte);
        self::assertSame(0, $crawler->filter('button:contains("Accepter et rejoindre le CTF")')->count());
        self::assertSame(0, $crawler->filter('form[action*="/invitation/accept"]')->count());
        foreach (['EmailJS', '.env.local', 'MAILER_DSN', 'Jeton CSRF'] as $detail) {
            self::assertStringNotContainsString($detail, $texte);
        }
    }

    public function testCaptainHasManagementInterfaceWithoutAcceptanceButtons(): void
    {
        $this->login('elite@cyberdojo.local');
        $crawler = $this->client->request('GET', '/equipes');

        $texte = $crawler->text();
        self::assertStringContainsString('Espace capitaine', $texte);
        self::assertStringContainsString('Renvoyer', $texte);
        self::assertStringContainsString('Révoquer', $texte);
        self::assertStringNotContainsString('Accepter et rejoindre le CTF', $texte);
        self::assertStringNotContainsString('/invitation/accept?token=', (string) $this->client->getResponse()->getContent());
    }

    public function testInvitedMemberHasReadOnlyInterfaceWithoutManagement(): void
    {
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->clear();
        $equipe = $em->getRepository(Equipe::class)->findOneBy(['nom' => 'Les Penguins']);
        $sofia = $em->getRepository(User::class)->findOneBy(['email' => 'member@cyberdojo.local']);
        self::assertInstanceOf(Equipe::class, $equipe);
        self::assertInstanceOf(User::class, $sofia);
        $equipe->addMembre($sofia);
        $em->flush();

        $this->login('member@cyberdojo.local');
        $crawler = $this->client->request('GET', '/equipes');

        self::assertResponseIsSuccessful();
        $texte = $crawler->text();
        self::assertStringContainsString('Les Penguins', $texte);
        self::assertStringContainsString('Sofia BENALI', $texte);
        self::assertStringContainsString('Espace membre', $texte);
        self::assertStringNotContainsString('Espace capitaine', $texte);
        self::assertStringNotContainsString('Renvoyer', $texte);
        self::assertStringNotContainsString('Révoquer', $texte);
        self::assertSame(0, $crawler->filter('form[action*="/invitation/accept"]')->count());
    }

    public function testWonAndNotWonStatusesAreReadable(): void
    {
        $this->changerStatut('Les Penguins', StatutParticipation::Terminee);
        $this->login('elite@cyberdojo.local');
        $crawler = $this->client->request('GET', '/equipes');
        $carte = $crawler->filter('.cd-team-card')->reduce(static fn ($node): bool => str_contains($node->text(), 'Les Penguins'));

        self::assertCount(1, $carte);
        self::assertStringContainsString('Gagnée', $carte->text());
        self::assertStringContainsString('CTF gagnées', $crawler->text());

        $this->changerStatut('Les Penguins', StatutParticipation::Abandonnee);
        $crawler = $this->client->request('GET', '/equipes');
        $carte = $crawler->filter('.cd-team-card')->reduce(static fn ($node): bool => str_contains($node->text(), 'Les Penguins'));
        self::assertStringContainsString('Pas gagnée', $carte->text());
    }

    public function testInviteurLinkShowsManagementAndNeverAcceptance(): void
    {
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->clear();
        $invitation = $em->getRepository(\App\Entity\InvitationEquipe::class)
            ->findOneBy(['email' => 'invite@example.com']);
        self::assertNotNull($invitation);

        $this->login('elite@cyberdojo.local');
        $crawler = $this->client->request('GET', '/invitation/accept?token='.$invitation->getToken());

        self::assertResponseStatusCodeSame(403);
        $texte = $crawler->text();
        self::assertStringContainsString('Espace inviteur', $texte);
        self::assertStringContainsString('ne peut ni l’accepter ni la refuser', $texte);
        self::assertStringContainsString('Renvoyer l’invitation', $texte);
        self::assertStringNotContainsString('Accepter et rejoindre le CTF', $texte);
        self::assertSame(0, $crawler->filter('form[action*="/invitation/accept"]')->count());
    }

    private function changerStatut(string $nomEquipe, StatutParticipation $statut): void
    {
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->clear();
        $equipe = $em->getRepository(Equipe::class)->findOneBy(['nom' => $nomEquipe]);
        self::assertInstanceOf(Equipe::class, $equipe);

        /** @var list<ParticipationCtf> $participations */
        $participations = $em->getRepository(ParticipationCtf::class)->findBy(['equipe' => $equipe]);
        self::assertNotSame([], $participations);
        foreach ($participations as $participation) {
            $participation->setStatut($statut);
        }
        $em->flush();
    }
}
