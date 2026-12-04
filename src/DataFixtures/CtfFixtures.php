<?php

namespace App\DataFixtures;

use App\Entity\Ctf;
use App\Entity\CtfDefi;
use App\Entity\CtfParticipation;
use App\Entity\CtfSoumission;
use App\Entity\Equipe;
use App\Entity\EquipeMembre;
use App\Entity\ProfilCtf;
use App\Entity\User;
use App\Enum\CtfCategorie;
use App\Enum\CtfDifficulte;
use App\Enum\EquipeRole;
use App\Service\Ctf\ArtifactFactory;
use App\Service\Ctf\FichierService;
use App\Service\FlagChecker;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Données de démonstration de la plateforme CTF (groupe « ctf »).
 *   php bin/console doctrine:fixtures:load --group=ctf
 * Compte de démo : agent@cyberdojo.test / password
 */
final class CtfFixtures extends Fixture implements FixtureGroupInterface
{
    public function __construct(
        private readonly UserPasswordHasherInterface $hasher,
        private readonly FlagChecker $flagChecker,
        private readonly FichierService $fichiers,
        private readonly ArtifactFactory $artefacts,
    ) {
    }

    public static function getGroups(): array
    {
        return ['ctf'];
    }

    public function load(ObjectManager $manager): void
    {
        $this->artefacts->construire();

        $agent = $this->utilisateur($manager, 'agent@cyberdojo.test', 'John', 'Cipher', 'cipher');
        $agent->setPoints(375);

        $joueurs = [
            'neomatrix@cyberdojo.test' => ['Maya', 'Nova', 'viper'],
            'cypherbyte@cyberdojo.test' => ['Elias', 'Byte', 'glacier'],
            'packetwhisper@cyberdojo.test' => ['Nora', 'Packet', 'phantom'],
            'kali_queen@cyberdojo.test' => ['Amina', 'Kali', 'crimson'],
            '0xlupin@cyberdojo.test' => ['Lucas', 'Lupin', 'gold'],
            'nullbyte@cyberdojo.test' => ['Sami', 'Null', 'shadow'],
            'packetfox@cyberdojo.test' => ['Lina', 'Fox', 'ember'],
            'sudosandwich@cyberdojo.test' => ['Théo', 'Sand', 'cipher'],
        ];
        $autres = [];
        foreach ($joueurs as $email => [$prenom, $nom, $avatar]) {
            $autres[$email] = $this->utilisateur($manager, $email, $prenom, $nom, $avatar);
        }

        $equipe = (new Equipe())->setNom('Code Crusaders')->setCodeInvitation('CRUSADER');
        $equipe->addMembre((new EquipeMembre())->setUser($autres['neomatrix@cyberdojo.test'])->setRole(EquipeRole::Capitaine));
        foreach ([$autres['cypherbyte@cyberdojo.test'], $autres['packetwhisper@cyberdojo.test'], $agent] as $membre) {
            $equipe->addMembre((new EquipeMembre())->setUser($membre));
        }
        $manager->persist($equipe);
        $manager->flush();

        $sas = $this->mission($manager, $autres['neomatrix@cyberdojo.test'], 'Sas de Décontamination', "Trois épreuves pour prendre en main le terminal : lecture de code source, décodage et analyse d'un scan réseau. Aucun prérequis, tout est dans les fichiers.", [
            [
                'titre' => 'Briefing de recrue',
                'categorie' => CtfCategorie::Web,
                'difficulte' => CtfDifficulte::Facile,
                'auteur' => 'CyberDojo',
                'enonce' => "Bienvenue, agent.\n\nLe terminal vient de vous remettre votre dossier de recrue sous la forme d'une page HTML. Le message d'accueil contient un identifiant caché dans le code source, invisible à l'écran.\n\nObjectif : retrouver cet identifiant et le soumettre comme flag.\n\nFichier fourni : briefing.html\nIndice : un éditeur de texte suffit ; cherchez les commentaires HTML.",
                'flag' => 'CyberDojo{w3lc0m3_4g3nt}',
                'fichiers' => ['briefing.html'],
            ],
            [
                'titre' => 'Le code d’accès',
                'categorie' => CtfCategorie::Crypto,
                'difficulte' => CtfDifficulte::Facile,
                'auteur' => 'CyberDojo',
                'enonce' => "Le sas de décontamination est verrouillé. Un message a été chiffré avec un chiffrement par rotation, comme au temps de Jules César.\n\nObjectif : déchiffrer le message et récupérer le code d'accès au format CyberDojo{...}.\n\nFichier fourni : code_acces.txt\nIndice : la rotation utilisée est ROT13 ; de nombreux outils en ligne ou la commande tr permettent de la retirer.",
                'flag' => 'CyberDojo{r0t13_p0ur_d3but3r}',
                'fichiers' => ['code_acces.txt'],
            ],
            [
                'titre' => 'Le port ouvert',
                'categorie' => CtfCategorie::Reseau,
                'difficulte' => CtfDifficulte::Facile,
                'auteur' => 'CyberDojo',
                'enonce' => "Un scan de ports a été réalisé sur le poste du technicien. Le rapport est joint à l'épreuve.\n\nObjectif : identifier le service laissé en maintenance avec un mot de passe par défaut, puis soumettre ce mot de passe comme flag.\n\nFichier fourni : scan_ports.txt\nIndice : lisez le rapport jusqu'aux notes du technicien.",
                'flag' => 'CyberDojo{p0rt_22_0uv3rt}',
                'fichiers' => ['scan_ports.txt'],
            ],
        ], new \DateTimeImmutable('+7 days'));

        $blackBadge = $this->mission($manager, $autres['neomatrix@cyberdojo.test'], 'Black Badge Final', "La finale du programme Black Badge. Dix épreuves couvrant le Web, la cryptographie, le réseau et le système. Chaque fichier contient une piste vérifiable ; aucun flag ne s'invente.", [
            [
                'titre' => 'Le cookie trop bavard',
                'categorie' => CtfCategorie::Web,
                'difficulte' => CtfDifficulte::Facile,
                'auteur' => 'Root',
                'enonce' => "Le portail de connexion des agents a été archivé par l'équipe d'audit. Un développeur y a laissé un cookie de débogage contenant un secret encodé en Base64.\n\nObjectif : analyser l'archive, retrouver la valeur du cookie puis décoder le secret. Soumettez le flag au format CyberDojo{...}.\n\nFichier fourni : site_login.zip\nIndice : le code PHP contient une variable de debug ; Base64 se décode avec de nombreux outils standards.",
                'flag' => 'CyberDojo{c00k13s_b4s364}',
                'fichiers' => ['site_login.zip'],
            ],
            [
                'titre' => 'Robots curieux',
                'categorie' => CtfCategorie::Web,
                'difficulte' => CtfDifficulte::Facile,
                'auteur' => 'Root',
                'enonce' => "Une archive du site du laboratoire a été récupérée. Les moteurs de recherche sont priés de ne pas indexer certaines zones, mais rien n'empêche un agent curieux de les ouvrir.\n\nObjectif : découvrir la page cachée indiquée par robots.txt et retrouver le jeton de maintenance laissé dans son code.\n\nFichier fourni : site_vault.zip\nIndice : décompressez l'archive et respectez la casse des chemins.",
                'flag' => 'CyberDojo{r0b0ts_txt_n3_m3nt_p4s}',
                'fichiers' => ['site_vault.zip'],
            ],
            [
                'titre' => 'Le formulaire menteur',
                'categorie' => CtfCategorie::Web,
                'difficulte' => CtfDifficulte::Facile,
                'auteur' => 'Root',
                'enonce' => "Une page promotionnelle vérifie un code secret directement dans le navigateur. Ce contrôle est évidemment contournable, mais ce n'est pas la question : le code lui-même est présent dans le fichier.\n\nObjectif : analyser le JavaScript de la page et retrouver la constante qui contient le code administrateur.\n\nFichier fourni : promo.html\nIndice : ouvrez le fichier dans un éditeur et cherchez les chaînes de caractères.",
                'flag' => 'CyberDojo{cl13nt_s1d3_4cc3ss}',
                'fichiers' => ['promo.html'],
            ],
            [
                'titre' => 'César au soleil',
                'categorie' => CtfCategorie::Crypto,
                'difficulte' => CtfDifficulte::Facile,
                'auteur' => 'Cipher',
                'enonce' => "Un message a été intercepté sur le canal radio du port. Il a été chiffré avec un chiffrement de César, décalage 7.\n\nObjectif : déchiffrer le message et soumettre le flag qu'il contient.\n\nFichier fourni : message_cesar.txt\nIndice : seules les lettres sont décalées ; les chiffres et la ponctuation restent en place.",
                'flag' => 'CyberDojo{c3s4r_4_l4_pl4g3}',
                'fichiers' => ['message_cesar.txt'],
            ],
            [
                'titre' => 'Double emballage',
                'categorie' => CtfCategorie::Crypto,
                'difficulte' => CtfDifficulte::Facile,
                'auteur' => 'Cipher',
                'enonce' => "Un colis a été intercepté. Son manifeste a été encodé deux fois : d'abord en hexadécimal, puis en Base64.\n\nObjectif : décoder les deux couches dans l'ordre inverse et retrouver le flag.\n\nFichier fourni : colis.txt\nIndice : commencez par Base64, puis convertissez le résultat hexadécimal en texte.",
                'flag' => 'CyberDojo{d0ubl3_3mb4ll4g3}',
                'fichiers' => ['colis.txt'],
            ],
            [
                'titre' => 'XOR pour les braves',
                'categorie' => CtfCategorie::Crypto,
                'difficulte' => CtfDifficulte::Moyenne,
                'auteur' => 'Cipher',
                'enonce' => "Un fichier binaire a été récupéré sur le poste du technicien. Il a été chiffré avec un XOR répété, une technique simple mais classique.\n\nObjectif : déchiffrer chiffre.bin et retrouver le flag qu'il contient.\n\nFichiers fournis : chiffre.bin et indice_xor.txt\nIndice : la clé est indiquée dans l'indice ; CyberChef (opération XOR, clé UTF-8) permet de visualiser le résultat.",
                'flag' => 'CyberDojo{x0r_p0ur_l3s_d3but4nts}',
                'fichiers' => ['chiffre.bin', 'indice_xor.txt'],
            ],
            [
                'titre' => 'Capture au comptoir',
                'categorie' => CtfCategorie::Reseau,
                'difficulte' => CtfDifficulte::Facile,
                'auteur' => 'Packet',
                'enonce' => "Une capture réseau a été réalisée sur le Wi-Fi d'un café. Un agent y a envoyé une requête HTTP sans chiffrement.\n\nObjectif : analyser la capture et retrouver le jeton transmis en clair dans l'URL.\n\nFichier fourni : capture_cafe.pcap\nIndice : Wireshark ou la commande strings suffisent ; cherchez le protocole HTTP.",
                'flag' => 'CyberDojo{http_3n_cl41r}',
                'fichiers' => ['capture_cafe.pcap'],
            ],
            [
                'titre' => 'Le DNS qui ment',
                'categorie' => CtfCategorie::Reseau,
                'difficulte' => CtfDifficulte::Facile,
                'auteur' => 'Packet',
                'enonce' => "La zone DNS du laboratoire a été exportée. L'enregistrement TXT de l'hôte « flag » contient le jeton de validation, découpé en plusieurs chaînes par l'administrateur. Un leurre a été ajouté.\n\nObjectif : reconstituer le flag à partir du bon enregistrement TXT.\n\nFichier fourni : zone_dns.txt\nIndice : les chaînes entre guillemets d'un même enregistrement se concatènent dans l'ordre.",
                'flag' => 'CyberDojo{dns_txt_p4rt13l}',
                'fichiers' => ['zone_dns.txt'],
            ],
            [
                'titre' => 'Le fichier fantôme',
                'categorie' => CtfCategorie::Systeme,
                'difficulte' => CtfDifficulte::Moyenne,
                'auteur' => 'Root',
                'enonce' => "Une sauvegarde du poste TECH-04 a été récupérée. Un fichier de cache a survécu à l'opération : son nom commence par un point, ce qui le rend invisible dans un explorateur mal configuré. Son contenu est encodé en Base64.\n\nObjectif : extraire le fichier caché de l'archive et décoder son contenu.\n\nFichier fourni : sauvegarde.zip\nIndice : utilisez la liste complète de l'archive, pas seulement l'aperçu graphique.",
                'flag' => 'CyberDojo{f1ch13r_c4ch3_0ubl13}',
                'fichiers' => ['sauvegarde.zip'],
            ],
            [
                'titre' => 'Le badge photo',
                'categorie' => CtfCategorie::Systeme,
                'difficulte' => CtfDifficulte::Moyenne,
                'auteur' => 'Root',
                'enonce' => "Une photo de badge a été imprimée par l'imprimante interne. Le service de sécurité soupçonne que le modèle a laissé des informations dans les métadonnées de l'image.\n\nObjectif : inspecter badge.png et retrouver le code de secours inscrit dans ses métadonnées.\n\nFichier fourni : badge.png\nIndice : les blocs tEXt d'un PNG sont lisibles avec exiftool, pngcheck ou même la commande strings.",
                'flag' => 'CyberDojo{m3t4d4t4s_png}',
                'fichiers' => ['badge.png'],
            ],
        ], new \DateTimeImmutable('+3 days'));

        // Participations : progression et classement crédibles.
        $manager->persist((new CtfParticipation($agent, $sas))->ajouterPoints(225)->terminer(1));
        $manager->persist((new CtfParticipation($autres['cypherbyte@cyberdojo.test'], $sas))->ajouterPoints(100));
        foreach ([$autres['neomatrix@cyberdojo.test'], $autres['cypherbyte@cyberdojo.test'], $autres['packetwhisper@cyberdojo.test']] as $membre) {
            $manager->persist((new CtfParticipation($membre, $blackBadge))->ajouterPoints($this->points($blackBadge, match ($membre->getEmail()) {
                'neomatrix@cyberdojo.test' => range(0, 9),
                'cypherbyte@cyberdojo.test' => range(0, 7),
                default => range(0, 5),
            }))->terminer(match ($membre->getEmail()) {
                'neomatrix@cyberdojo.test' => 1,
                default => 2,
            }));
        }

        $defis = $blackBadge->getDefis()->toArray();
        $resolutions = [
            'kali_queen@cyberdojo.test' => [0, 1, 6],
            '0xlupin@cyberdojo.test' => [0, 2],
            'nullbyte@cyberdojo.test' => [0],
            'packetfox@cyberdojo.test' => [0, 1],
            'agent@cyberdojo.test' => [0, 3],
        ];
        foreach ($resolutions as $email => $indices) {
            $joueur = 'agent@cyberdojo.test' === $email ? $agent : $autres[$email];
            $manager->persist((new CtfParticipation($joueur, $blackBadge))->ajouterPoints($this->points($blackBadge, $indices)));
            foreach ($indices as $indice) {
                $manager->persist(new CtfSoumission($joueur, $defis[$indice], true));
            }
        }

        $manager->persist((new CtfParticipation($autres['sudosandwich@cyberdojo.test'], $blackBadge)));

        // Résolutions des membres déjà terminés, pour alimenter les compteurs « SOLVES ».
        foreach ($resolutions + [
            'neomatrix@cyberdojo.test' => range(0, 9),
            'cypherbyte@cyberdojo.test' => range(0, 7),
            'packetwhisper@cyberdojo.test' => range(0, 5),
        ] as $email => $indices) {
            if (\in_array($email, array_keys($resolutions), true)) {
                continue;
            }
            foreach ($indices as $indice) {
                $manager->persist(new CtfSoumission($autres[$email], $defis[$indice], true));
            }
        }

        $manager->flush();
    }

    private function utilisateur(ObjectManager $manager, string $email, string $prenom, string $nom, string $avatar): User
    {
        $user = (new User())->setEmail($email)->setRoles(['ROLE_USER']);
        $user->setPassword($this->hasher->hashPassword($user, 'password'));
        $manager->persist($user);
        $manager->persist((new ProfilCtf())->setUser($user)->setPrenom($prenom)->setNom($nom)->setAvatar($avatar));

        return $user;
    }

    /**
     * @param list<array{titre: string, categorie: CtfCategorie, difficulte: CtfDifficulte, auteur: string, enonce: string, flag: string, fichiers: list<string>}> $definitions
     */
    private function mission(ObjectManager $manager, User $createur, string $titre, string $description, array $definitions, ?\DateTimeImmutable $finLe = null): Ctf
    {
        $ctf = (new Ctf())
            ->setTitre($titre)
            ->setDescription($description)
            ->setCreateur($createur)
            ->setFinLe($finLe)
            ->setAgentsMin(1);

        foreach ($definitions as $definition) {
            $defi = (new CtfDefi())
                ->setTitre($definition['titre'])
                ->setCategorie($definition['categorie'])
                ->setDifficulte($definition['difficulte'])
                ->setAuteur($definition['auteur'])
                ->setEnonce($definition['enonce'])
                ->setFlagHash($this->flagChecker->hash($definition['flag']));
            foreach ($definition['fichiers'] as $nom) {
                $defi->addFichier($this->fichiers->installerDepuis($this->artefacts->chemin($nom), $nom));
            }
            $ctf->addDefi($defi);
        }

        $manager->persist($ctf);

        return $ctf;
    }

    /** @param list<int> $indices */
    private function points(Ctf $ctf, array $indices): int
    {
        $defis = $ctf->getDefis()->toArray();
        $total = 0;
        foreach ($indices as $indice) {
            $total += $defis[$indice]->getPoints();
        }

        return $total;
    }
}
