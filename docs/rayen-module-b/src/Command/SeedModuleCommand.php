<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Badge;
use App\Entity\Challenge;
use App\Entity\DefiSemaine;
use App\Entity\User;
use App\Enum\BadgeConditionType;
use App\Enum\Difficulty;
use App\Repository\UserRepository;
use App\Service\FlagChecker;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\String\Slugger\AsciiSlugger;

#[AsCommand(name: 'app:module-b:seed', description: 'Jeu de données de démonstration du Module B')]
final class SeedModuleCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly UserRepository $users,
        private readonly FlagChecker $flags,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        if ($this->em->getRepository(Challenge::class)->count([]) > 0) {
            $io->warning('Des challenges existent déjà. Seed ignoré.');

            return Command::SUCCESS;
        }

        $admin = $this->user('admin@cyberdojo.local', 'sensei', 'CyberDojo!Admin', true);
        $player = $this->user('kenji@cyberdojo.local', 'kenji', 'CyberDojo!Player', false);

        foreach ([
            ['Premier sang', 'Premier joueur à valider un challenge.', BadgeConditionType::FirstBlood, null],
            ['Ceinture jaune', 'Atteindre 100 points.', BadgeConditionType::Points, 100],
            ['Ceinture orange', 'Atteindre 300 points.', BadgeConditionType::Points, 300],
            ['Ceinture verte', 'Atteindre 600 points.', BadgeConditionType::Points, 600],
            ['Ceinture bleue', 'Atteindre 1000 points.', BadgeConditionType::Points, 1000],
            ['Ceinture noire', 'Atteindre 1500 points.', BadgeConditionType::Points, 1500],
        ] as [$nom, $description, $type, $seuil]) {
            $badge = new Badge();
            $badge->setNom($nom);
            $badge->setDescription($description);
            $badge->setConditionType($type);
            $badge->setSeuilPoints($seuil);
            $this->em->persist($badge);
        }

        $definitions = [
            ['Le port discret', 'Quel numéro de port correspond à HTTPS ?', "Le protocole HTTPS est la version chiffrée de HTTP.\nIndique uniquement le numéro de port standard.", 'Réseau', Difficulty::Facile, 50, 'FLAG{443}', 'Pense au port bien connu, pas à un port alternatif.', 10, 'reseau', 'serveur', 4, 3],
            ['Empreinte courte', 'Reconnaître un condensat de 32 caractères hexadécimaux.', "Un condensat affiche 32 symboles hexadécimaux.\nQuel algorithme historique produit cette longueur ?", 'Crypto', Difficulty::Facile, 80, 'FLAG{md5}', 'La longueur est de 128 bits.', 15, 'crypto', 'coffre', 8, 5],
            ['En-tête manquant', 'Nommer l\'en-tête qui interdit le chargement cross-site.', "Une application web veut empêcher le navigateur d'interpréter une réponse comme un type MIME différent.\nQuel en-tête HTTP faut-il envoyer ?", 'Web', Difficulty::Moyen, 150, 'FLAG{x-content-type-options}', 'La valeur habituelle est nosniff.', 30, 'web', 'terminal', 6, 4],
            ['Journal figé', 'Identifier l\'objectif d\'un hash de fichier.', "Un analyste compare le condensat d'une image disque avant et après copie.\nQuel propriété cherche-t-il à vérifier ?", 'Forensics', Difficulty::Moyen, 180, 'FLAG{integrite}', 'Ce n\'est ni la confidentialité ni la disponibilité.', 40, 'forensic', 'terminal', 11, 7],
            ['Source ouverte', 'Citer la bonne pratique avant d\'ouvrir un outil inconnu.', "Tu trouves un binaire sur un forum.\nQuelle vérification minimale fais-tu avant de l'exécuter dans un labo isolé ?", 'OSINT', Difficulty::Difficile, 320, 'FLAG{verifier-la-source}', 'La provenance compte autant que le fichier.', 50, 'dojo', 'porte', 14, 2],
            ['Défi dojo', 'Challenge mis en avant cette semaine.', "Décode ce principe : les flags de CyberDojo ne sont jamais stockés en clair.\nQuel nom de fonction PHP les vérifie ?", 'Divers', Difficulty::Moyen, 200, 'FLAG{password_verify}', 'Elle compare une valeur et un hash.', 20, 'dojo', 'terminal', 10, 8],
        ];

        $slugger = new AsciiSlugger();
        $weeklyTarget = null;
        foreach ($definitions as $row) {
            [$titre, $short, $enonce, $categorie, $difficulte, $points, $flag, $indice, $cout, $salle, $typeObjet, $posX, $posY] = $row;
            $challenge = new Challenge();
            $challenge->setTitre($titre);
            $challenge->setSlug((string) $slugger->slug($titre)->lower());
            $challenge->setDescriptionCourte($short);
            $challenge->setEnonce($enonce);
            $challenge->setCategorie($categorie);
            $challenge->setDifficulte($difficulte);
            $challenge->setPoints($points);
            $hash = password_hash($flag, PASSWORD_DEFAULT);
            if ($hash === false) {
                throw new \RuntimeException('Hash impossible.');
            }
            $challenge->setFlagHash($hash);
            $challenge->setIndice($indice);
            $challenge->setCoutIndice($cout);
            $challenge->setSalle($salle);
            $challenge->setTypeObjet($typeObjet);
            $challenge->setPosX($posX);
            $challenge->setPosY($posY);
            $challenge->setActif(true);
            $this->em->persist($challenge);
            if ($titre === 'Défi dojo') {
                $weeklyTarget = $challenge;
            }
        }

        if ($weeklyTarget instanceof Challenge) {
            $defi = new DefiSemaine();
            $defi->setChallenge($weeklyTarget);
            $defi->setDebut(new \DateTimeImmutable('today'));
            $defi->setFin(new \DateTimeImmutable('+7 days'));
            $this->em->persist($defi);
        }

        $this->em->flush();

        $first = $this->em->getRepository(Challenge::class)->findOneBy(['slug' => 'le-port-discret']);
        if ($first instanceof Challenge) {
            $this->flags->submit($player, $first, 'FLAG{443}');
        }

        $io->success('Module B initialisé.');
        $io->listing([
            'Admin : admin@cyberdojo.local / CyberDojo!Admin (sensei)',
            'Joueur : kenji@cyberdojo.local / CyberDojo!Player (kenji)',
            'Flags de démo : FLAG{443}, FLAG{md5}, FLAG{x-content-type-options}, FLAG{integrite}, FLAG{verifier-la-source}, FLAG{password_verify}',
        ]);

        return Command::SUCCESS;
    }

    private function user(string $email, string $pseudo, string $password, bool $admin): User
    {
        $existing = $this->users->findOneBy(['email' => $email]);
        if ($existing instanceof User) {
            return $existing;
        }

        $user = new User();
        $user->setEmail($email);
        $user->setPseudo($pseudo);
        $user->setRoles($admin ? ['ROLE_ADMIN'] : []);
        $user->setPassword($this->hasher->hashPassword($user, $password));
        $this->em->persist($user);

        return $user;
    }
}
