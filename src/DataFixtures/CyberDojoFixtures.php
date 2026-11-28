<?php

namespace App\DataFixtures;

use App\Entity\Categorie;
use App\Entity\Certificat;
use App\Entity\Challenge;
use App\Entity\Cours;
use App\Entity\Ctf;
use App\Entity\Equipe;
use App\Entity\InvitationEquipe;
use App\Entity\Lab;
use App\Entity\LabSession;
use App\Entity\Module;
use App\Entity\ParticipationCtf;
use App\Entity\Soumission;
use App\Entity\User;
use App\Enum\StatutInvitation;
use App\Enum\TypeCertificat;
use App\Service\FlagChecker;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\AbstractFixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** Jeu de données complet : membre éligible, cours certifiés, CTF prêtes et invitations. */
class CyberDojoFixtures extends AbstractFixture implements DependentFixtureInterface
{
    public function __construct(
        private readonly UserPasswordHasherInterface $hasher,
        private readonly FlagChecker $flags,
    ) {
    }

    public function getDependencies(): array
    {
        return [ChallengeFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        $admin = $this->makeUser($manager, 'admin@cyberdojo.local', 'Commandant', ['ROLE_ADMIN']);
        $eligible = $this->makeUser($manager, 'elite@cyberdojo.local', 'Trainee_01', []);
        $member = $this->makeUser($manager, 'member@cyberdojo.local', 'Trainee_02', []);
        $eligible->setBadge('BLACK_BADGE');

        $categorie = (new Categorie())->setNom('Fondamentaux')->setDescription('Bases de la cybersécurité.');
        $manager->persist($categorie);

        $coursWeb = $this->makeCours($manager, $categorie, 'Fondamentaux Web', 'fondamentaux-web', 'debutant', 1,
            "Comprenez le fonctionnement du Web et ses failles les plus courantes.");
        $coursCrypto = $this->makeCours($manager, $categorie, 'Cryptographie appliquée', 'cryptographie-appliquee', 'intermediaire', 2,
            "Chiffrement, hachage et gestion des clés.");

        foreach ([$coursWeb, $coursCrypto] as $index => $cours) {
            $module = (new Module())
                ->setTitre($index === 0 ? 'HTTP et navigateur' : 'Hachage et signatures')
                ->setDescription('Module interactif du Dojo.')
                ->setContenu("Étudiez les concepts, puis validez le cours pour obtenir votre certificat.")
                ->setOrdre(1)
                ->setCours($cours);
            $cours->addModule($module);
            $manager->persist($module);

            $certificat = (new Certificat())
                ->setType(TypeCertificat::Cours)
                ->setCode(sprintf('CD-COURS-FIXTURE%02d', $index + 1))
                ->setNomAffiche($eligible->getPseudo())
                ->setDestinataire($eligible)
                ->setCours($cours);
            $manager->persist($certificat);
        }

        /** @var array<string, Challenge> $challenges */
        $challenges = [
            'xss' => $this->getReference('challenge-xss', Challenge::class),
            'cookies' => $this->getReference('challenge-cookies', Challenge::class),
            'sql' => $this->getReference('challenge-sql', Challenge::class),
            'csrf' => $this->getReference('challenge-csrf', Challenge::class),
            'recon' => $this->makeChallenge($manager, 'Badge Recon', 'facile', 15, 'CYBERDOJO{badge_recon}',
                "Énumérez les services exposés par le serveur final et retrouvez le badge caché."),
            'pwn' => $this->makeChallenge($manager, 'Badge Exploit', 'difficile', 100, 'CYBERDOJO{badge_pwn}',
                "Chaînez les vulnérabilités appris au Dojo pour obtenir le dernier badge."),
        ];

        // Trainee_01 a résolu tous les challenges : les points ne sont attribués qu'une fois.
        foreach ($challenges as $key => $challenge) {
            $soumission = (new Soumission())
                ->setUser($eligible)
                ->setChallenge($challenge)
                ->setFlagSoumis('CYBERDOJO{fixture_'.$key.'}')
                ->setCorrect(true);
            $manager->persist($soumission);
            $eligible->ajouterPoints($challenge->getPoints());
        }

        // Chaque épreuve appartient à une seule CTF (relation ManyToOne du modèle).
        $htb = $this->makeCtf($manager, $admin, 'Hack The Box — Starter', 'hack-the-box-starter', '🕵️', 'facile', Ctf::MODE_SOLO, [$challenges['xss'], $challenges['cookies']],
            'Première mission de penetration testing : exploitez le terminal XSS et le coffre à cookies.');
        $thm = $this->makeCtf($manager, $admin, 'TryHackMe — Intro', 'tryhackme-intro', '🎯', 'facile', Ctf::MODE_SOLO, [$challenges['csrf']],
            'Découvrez les jetons CSRF et apprenez à repérer une action sensible non protégée.');
        $vuln = $this->makeCtf($manager, $eligible, 'VulnHub — Dojo Lab', 'vulnhub-dojo-lab', '💻', 'difficile', Ctf::MODE_EQUIPE, [$challenges['sql']],
            'Mission coopérative : injection SQL en équipe de deux agents minimum.');
        $final = $this->makeCtf($manager, $admin, 'Black Badge Final', 'black-badge-final', '🏆', 'difficile', Ctf::MODE_EQUIPE, [$challenges['recon'], $challenges['pwn']],
            'Épreuve finale : toutes les compétences du Dojo sont mobilisées.');

        // Labs : deux sessions confirmées maximum en parallèle dans le lab web.
        $lab = (new Lab())->setNom('Lab Web')->setDescription('Environnement de pratique HTTP.')->setCapacite(2);
        $manager->persist($lab);
        $sessionA = (new LabSession())->setLab($lab)->setUser($eligible)->setCtf($htb);
        $sessionB = (new LabSession())->setLab($lab)->setUser($admin)->setCtf($htb);
        $lab->addSession($sessionA)->addSession($sessionB);
        $eligible->addSessionLab($sessionA);
        $admin->addSessionLab($sessionB);
        $sessionA->confirmer();
        $sessionB->confirmer();
        $manager->persist($sessionA);
        $manager->persist($sessionB);

        $labFinal = (new Lab())->setNom('Lab Black Badge')->setCapacite(1);
        $manager->persist($labFinal);
        $sessionFinale = (new LabSession())->setLab($labFinal)->setUser($eligible)->setCtf($final);
        $labFinal->addSession($sessionFinale);
        $eligible->addSessionLab($sessionFinale);
        $sessionFinale->confirmer()->terminer(0.95);
        $manager->persist($sessionFinale);

        $participation = (new ParticipationCtf())->setUser($eligible);
        $htb->addParticipation($participation);
        $manager->persist($participation);

        $equipe = (new Equipe())
            ->setNom('Les Penguins')
            ->setDescription('Équipe de démonstration pour la CTF VulnHub.')
            ->setCreateur($eligible)
            ->setCtf($vuln);
        // Trainee_02 n'est volontairement dans aucune équipe : aucun accès CTF.
        $equipe->addMembre($eligible);
        $participationEquipe = (new ParticipationCtf())->setEquipe($equipe);
        $vuln->addParticipation($participationEquipe);
        $manager->persist($equipe);
        $manager->persist($participationEquipe);

        $invitation = (new InvitationEquipe())
            ->setEmail('invite@example.com')
            ->setToken(str_pad('fixture-invitation-token', 64, '0', STR_PAD_RIGHT))
            ->setEquipe($equipe)
            ->setCtf($vuln)
            ->setInvitedBy($eligible)
            ->setExpireLe(new \DateTimeImmutable('+7 days'))
            ->setStatut(StatutInvitation::EnAttente);
        $manager->persist($invitation);

        $manager->flush();
    }

    private function makeUser(ObjectManager $manager, string $email, string $pseudo, array $roles): User
    {
        $user = (new User())
            ->setEmail($email)
            ->setPseudo($pseudo)
            ->setRoles($roles)
            ->setIsVerified(true);
        $user->setPassword($this->hasher->hashPassword($user, 'CyberDojo!2026'));
        $manager->persist($user);

        return $user;
    }

    private function makeChallenge(
        ObjectManager $manager, string $titre, string $difficulte, int $points, string $flag, string $enonce,
    ): Challenge {
        $challenge = (new Challenge())
            ->setTitre($titre)
            ->setDifficulte($difficulte)
            ->setPoints($points)
            ->setTypeObjet('serveur')
            ->setSalle('lab-web')
            ->setEnonce($enonce)
            ->setFlagHash($this->flags->hash($flag));
        $manager->persist($challenge);

        return $challenge;
    }

    private function makeCours(
        ObjectManager $manager, Categorie $categorie, string $titre, string $slug, string $niveau,
        int $ordre, string $description,
    ): Cours {
        $cours = (new Cours())
            ->setTitre($titre)
            ->setSlug($slug)
            ->setDescription($description)
            ->setNiveau($niveau)
            ->setOrdre($ordre)
            ->setPublie(true)
            ->setCategorie($categorie);
        $manager->persist($cours);

        return $cours;
    }

    /** @param list<Challenge> $challenges */
    private function makeCtf(
        ObjectManager $manager, User $createur, string $titre, string $slug, string $icone,
        string $difficulte, string $mode, array $challenges, string $description,
    ): Ctf {
        $ctf = (new Ctf())
            ->setTitre($titre)
            ->setSlug($slug)
            ->setIcone($icone)
            ->setDifficulte($difficulte)
            ->setMode($mode)
            ->setDescription($description)
            ->setPointsRequis(0)
            ->setActif(true)
            ->setCreatedBy($createur);
        foreach ($challenges as $challenge) {
            $ctf->addChallenge($challenge);
        }
        $manager->persist($ctf);

        return $ctf;
    }
}
