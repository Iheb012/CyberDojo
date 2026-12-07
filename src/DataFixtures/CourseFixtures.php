<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Challenge;
use App\Entity\Course;
use App\Entity\Lab;
use App\Entity\Module;
use App\Service\FlagChecker;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * Starter content of the four course rooms: one course per room, its modules (each drawn at a slot
 * of the room), the challenges that test each module and the timed labs.
 *
 * Flow in the game: read the module -> its challenges -> its labs. Replace or extend this content
 * from the admin (categories, courses, modules, challenges); a lab is a Lab row (docs/courses-and-labs.md).
 */
class CourseFixtures extends Fixture
{
    public function __construct(private readonly FlagChecker $flags)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $this->web($manager);
        $this->crypto($manager);
        $this->osint($manager);
        $this->reseaux($manager);
        $manager->flush();
    }

    private function web(ObjectManager $m): void
    {
        $course = $this->course($m, 'Web', 'Failles et bonnes pratiques du web.', 'course_web',
            'Sécurité web : les bases', 'Débutant', 'Comprendre comment un site répond, et comment on le fait parler.');

        $http = $this->module($m, $course, 1, 'web-01', 'HTTP et le navigateur',
            "Une requête HTTP contient une méthode (GET, POST…), un chemin, des en-têtes et parfois un corps.\n"
            ."Le serveur répond avec un code (200, 404, 500…), des en-têtes et le contenu de la page.\n\n"
            ."Ce que le navigateur ne montre pas, vous pouvez le lire : « Afficher le code source », l'onglet Réseau des outils "
            ."développeur, les cookies, le fichier robots.txt (qui liste ce que le site préfère cacher aux moteurs de recherche — donc souvent ce qui est intéressant).\n\n"
            ."À retenir : tout ce que le serveur vous envoie est lisible par vous. Ne jamais y mettre de secret.");
        $this->challenge($m, $http, 'En-tête bavard', 'facile', 10,
            "Un serveur mal configuré répond avec cet en-tête :\n\nX-Debug-Token: Q1lCRVJET0pPe2h0dHBfaGVhZGVyc19sZWFrfQ==\n\nCe n'est pas un chiffrement, seulement un encodage. Décodez-le pour obtenir le flag.",
            'CYBERDOJO{http_headers_leak}', 'Le « == » à la fin est typique du Base64.');
        $this->lab($m, $http, Lab::TYPE_SIMULATED, 'Reconnaissance d\'un serveur web', 600, 30,
            "Vous êtes connecté à un serveur web de test. Un fichier de sauvegarde oublié contient un secret.\nExplorez le site (ls, cat, cd, grep) et trouvez le flag.",
            scenario: [
                'user' => 'student', 'hostname' => 'web01', 'cwd' => '/var/www/html',
                'motd' => "Bienvenue sur web01. Le site est dans /var/www/html. Tapez « help » pour les commandes.",
                'files' => [
                    '/var/www/html/index.html' => "<html><body><h1>Boutique Dojo</h1><!-- TODO: supprimer /backup avant la mise en production --></body></html>",
                    '/var/www/html/robots.txt' => "User-agent: *\nDisallow: /backup/\nDisallow: /admin/",
                    '/var/www/html/backup/config.bak' => "db_host=localhost\ndb_user=shop\ndb_pass=changeme\napi_flag={{FLAG}}",
                    '/var/www/html/admin/login.php' => '<?php // page de connexion admin',
                ],
            ]);

        $sqli = $this->module($m, $course, 2, 'web-02', 'Injections et XSS',
            "Une injection SQL apparaît quand une entrée utilisateur est collée dans une requête sans être protégée :\n\n"
            ."  SELECT * FROM users WHERE name = '\$name' AND pass = '\$pass'\n\n"
            ."Avec \$name = admin' -- la fin de la requête est mise en commentaire et le mot de passe n'est plus vérifié.\n"
            ."Défense : requêtes préparées, jamais de concaténation.\n\n"
            ."Le XSS (Cross-Site Scripting) est le même défaut côté navigateur : un texte saisi par un utilisateur est affiché sans être échappé, et son script s'exécute chez les autres visiteurs. Défense : échapper les sorties, Content-Security-Policy.");
        $this->challenge($m, $sqli, 'Condition toujours vraie', 'moyen', 20,
            "Dans la requête :\n\n  SELECT * FROM users WHERE name = '\$name' AND pass = '\$pass'\n\n"
            ."un attaquant met \$pass = ' OR '1'='1. La condition devient toujours vraie.\nLe flag est CYBERDOJO{sqli_<condition>} où <condition> est « 1=1 » écrit avec des lettres : 1_equals_1.",
            'CYBERDOJO{sqli_1_equals_1}', null);
        $this->lab($m, $sqli, Lab::TYPE_DOCKER, 'Site oublié (Docker)', 1200, 40,
            "Lancez le site de test sur votre machine (docker compose up -d), puis ouvrez http://localhost:8080.\nUn fichier que le site n'aurait pas dû publier contient le flag : pensez à robots.txt.",
            flag: 'CYBERDOJO{docker_web_hidden_files}', compose: 'web-hidden-files/docker-compose.yml');
    }

    private function crypto(ObjectManager $m): void
    {
        $course = $this->course($m, 'Cryptographie', 'Chiffrer, déchiffrer, comprendre.', 'course_crypto',
            'Cryptographie pour débutants', 'Débutant', 'De l\'encodage au chiffrement moderne.');

        $enc = $this->module($m, $course, 1, 'crypto-01', 'Encodage ou chiffrement ?',
            "Encoder (Base64, hexadécimal) change seulement la représentation d'une donnée : tout le monde peut la décoder, il n'y a pas de clé.\n"
            ."Chiffrer (AES, RSA…) protège la donnée : sans la clé, impossible de la lire.\n\n"
            ."Un secret « caché » en Base64 n'est donc pas protégé. Base64 : 64 symboles (A-Z a-z 0-9 + /), souvent terminé par « = ».");
        $this->challenge($m, $enc, 'Message encodé', 'facile', 10,
            "Décodez ce message Base64 pour obtenir le flag :\n\nQ1lCRVJET0pPe2VuY29kaW5nX2lzX25vdF9lbmNyeXB0aW9ufQ==",
            'CYBERDOJO{encoding_is_not_encryption}', 'Dans le lab, la commande base64 -d fait la même chose.');
        $this->lab($m, $enc, Lab::TYPE_SIMULATED, 'Ouvrir le coffre', 600, 30,
            "Un coffre chiffré (vault.enc) est dans votre dossier. Retrouvez la phrase de passe, puis déchiffrez-le avec openssl.",
            scenario: [
                'user' => 'student', 'hostname' => 'vault', 'cwd' => '/home/student',
                'motd' => 'Un coffre vault.enc vous attend. Les fichiers cachés (ls -a) gardent parfois des secrets.',
                'files' => [
                    '/home/student/vault.enc' => 'U2FsdGVkX1+Zr3...contenu chiffré AES-256-CBC...',
                    '/home/student/.passphrase' => 'dojo2026',
                    '/home/student/README.txt' => "Pour déchiffrer :\nopenssl enc -d -aes-256-cbc -pbkdf2 -in vault.enc -pass pass:<phrase de passe>",
                ],
                'commands' => [
                    ['match' => '^openssl enc -d -aes-256-cbc -pbkdf2 -in vault\.enc -pass pass:dojo2026\s*$', 'output' => '{{FLAG}}'],
                    ['match' => '^openssl\b', 'output' => 'bad decrypt (mauvaise phrase de passe ou mauvaises options)'],
                ],
            ]);

        $caesar = $this->module($m, $course, 2, 'crypto-02', 'Le chiffre de César',
            "Le chiffre de César décale chaque lettre de k positions dans l'alphabet. Avec k = 3 : a devient d, b devient e…\n"
            ."Il n'y a que 25 clés possibles : on les essaie toutes (force brute). C'est la preuve qu'un chiffrement doit reposer sur une clé de grande taille.");
        $this->challenge($m, $caesar, 'Décalage de trois', 'moyen', 20,
            "Ce message a été chiffré avec un César de décalage 3 :\n\nfhvdu ghfdoh gh wurlv\n\nDéchiffrez-le. Le flag est CYBERDOJO{ + le texte clair avec des _ à la place des espaces + }.",
            'CYBERDOJO{cesar_decale_de_trois}', 'Décalez chaque lettre de 3 vers l\'arrière : f devient c.');
    }

    private function osint(ObjectManager $m): void
    {
        $course = $this->course($m, 'OSINT', 'Renseignement en sources ouvertes.', 'course_osint',
            'OSINT : enquêter avec des sources publiques', 'Débutant', 'Trouver de l\'information sans rien pirater.');

        $whois = $this->module($m, $course, 1, 'osint-01', 'Whois, DNS et métadonnées',
            "L'OSINT n'utilise que des informations publiques : l'enregistrement d'un domaine (whois), ses enregistrements DNS, "
            ."les métadonnées d'un document (auteur, logiciel, date), les réseaux sociaux, les archives du web.\n\n"
            ."Chaque indice isolé est anodin ; c'est leur recoupement qui renseigne. Toujours noter la source et vérifier avec une seconde source.");
        $this->challenge($m, $whois, 'Qui gère ce domaine ?', 'facile', 10,
            "Extrait d'un whois :\n\nDomain: dojo-lab.tn\nRegistrar: Registre Exemple\nAdmin Email: contact@lab-tunis.tn\nCreated: 2024-03-12\n\n"
            ."Le flag est CYBERDOJO{osint_<domaine de l'email admin>} avec un _ à la place du point : lab-tunis_tn.",
            'CYBERDOJO{osint_lab-tunis_tn}', null);
        $this->lab($m, $whois, Lab::TYPE_SIMULATED, 'Enquête sur un domaine', 600, 30,
            "Un domaine suspect, corp-exemple.tn, vous est confié. Recoupez le whois, le DNS et les métadonnées d'un document pour retrouver le flag.",
            scenario: [
                'user' => 'analyste', 'hostname' => 'osint', 'cwd' => '/home/analyste/enquete',
                'motd' => 'Dossier : corp-exemple.tn. Lisez tous les fichiers, le flag est dans un seul d\'entre eux.',
                'files' => [
                    '/home/analyste/enquete/whois.txt' => "Domain: corp-exemple.tn\nRegistrant: Service informatique\nAdmin Email: it@corp-exemple.tn\nCreated: 2023-11-02",
                    '/home/analyste/enquete/dns.txt' => "corp-exemple.tn.  A    203.0.113.10\ncorp-exemple.tn.  MX   10 mail.corp-exemple.tn.\ncorp-exemple.tn.  TXT  \"v=spf1 include:mail.corp-exemple.tn -all\"",
                    '/home/analyste/enquete/rapport.pdf.meta' => "Author: M. Ben Salah\nCreator: LibreOffice 7.6\nCreated: 2024-01-15\nComments: reference interne {{FLAG}}",
                ],
            ]);
    }

    private function reseaux(ObjectManager $m): void
    {
        $course = $this->course($m, 'Réseaux', 'Comprendre et analyser le trafic.', 'course_reseaux',
            'Réseaux et analyse de trafic', 'Débutant', 'Du modèle en couches à la lecture d\'une capture.');

        $osi = $this->module($m, $course, 1, 'reseaux-01', 'Ports et protocoles',
            "Un port identifie un service sur une machine : 22 SSH, 80 HTTP, 443 HTTPS, 53 DNS, 25 SMTP.\n"
            ."Un scan de ports (nmap) liste les ports ouverts ; chaque port ouvert est une surface d'attaque à justifier.\n\n"
            ."TCP (connexion fiable, poignée de main SYN / SYN-ACK / ACK) et UDP (sans connexion, rapide) ne servent pas aux mêmes usages.");
        $this->challenge($m, $osi, 'Le port de SSH', 'facile', 10,
            "Quel est le port TCP par défaut du service SSH ?\nLe flag est CYBERDOJO{port_<numéro>}.",
            'CYBERDOJO{port_22}', null);

        $trace = $this->module($m, $course, 2, 'reseaux-02', 'Lire du trafic capturé',
            "Un outil comme Wireshark ou tcpdump affiche les paquets échangés. Un protocole non chiffré (HTTP, FTP, Telnet) laisse tout lire, "
            ."y compris les identifiants.\n\nL'authentification HTTP « Basic » envoie identifiant:mot de passe encodés en Base64 : c'est de l'encodage, pas du chiffrement.");
        $this->challenge($m, $trace, 'Identifiants en clair', 'moyen', 20,
            "Dans une capture HTTP vous voyez :\n\nAuthorization: Basic YWRtaW46czNjcjN0LWRvam8=\n\nDécodez la valeur : le flag est CYBERDOJO{<mot de passe>}.",
            'CYBERDOJO{s3cr3t-dojo}', 'Le format décodé est identifiant:mot_de_passe.');
        $this->lab($m, $trace, Lab::TYPE_SIMULATED, 'Analyse d\'un journal de connexions', 600, 30,
            "Le serveur ssh01 a subi une attaque par force brute. Dans son journal, retrouvez la connexion réussie et le jeton qu'elle contient.",
            scenario: [
                'user' => 'soc', 'hostname' => 'ssh01', 'cwd' => '/var/log',
                'motd' => 'Journal d\'authentification : /var/log/auth.log. Pensez à grep.',
                'files' => [
                    '/var/log/auth.log' => "Dec 06 09:01:12 ssh01 sshd: Failed password for root from 198.51.100.7\n"
                        ."Dec 06 09:01:14 ssh01 sshd: Failed password for root from 198.51.100.7\n"
                        ."Dec 06 09:01:15 ssh01 sshd: Failed password for admin from 198.51.100.7\n"
                        ."Dec 06 09:01:19 ssh01 sshd: Failed password for admin from 198.51.100.7\n"
                        ."Dec 06 09:02:03 ssh01 sshd: Accepted password for admin from 198.51.100.7 session_token={{FLAG}}\n"
                        ."Dec 06 09:05:40 ssh01 sshd: Failed password for deploy from 203.0.113.55",
                ],
            ]);
    }

    private function course(ObjectManager $m, string $categoryName, string $categoryDescription, string $salle,
        string $titre, string $niveau, string $description): Course
    {
        $category = (new Category())->setName($categoryName)->setDescription($categoryDescription)->setSalle($salle);
        $m->persist($category);

        $course = (new Course())->setTitre($titre)->setNiveau($niveau)->setDescription($description)->setCategory($category)->setPublie(true);
        $m->persist($course);

        return $course;
    }

    private function module(ObjectManager $m, Course $course, int $ordre, string $slot, string $titre, string $contenu): Module
    {
        $module = (new Module())->setTitre($titre)->setContenu($contenu)->setOrdre($ordre)->setSlot($slot)->setCourse($course);
        $m->persist($module);

        return $module;
    }

    private function challenge(ObjectManager $m, Module $module, string $titre, string $difficulte, int $points,
        string $enonce, string $flag, ?string $indice): void
    {
        $challenge = (new Challenge())
            ->setTitre($titre)->setDifficulte($difficulte)->setPoints($points)->setEnonce($enonce)
            ->setFlagHash($this->flags->hash($flag))->setIndice($indice)->setCoutIndice($indice ? 5 : 0)
            ->setTypeObjet('terminal')->setModule($module);
        $m->persist($challenge);
    }

    /** @param array<string, mixed>|null $scenario */
    private function lab(ObjectManager $m, Module $module, string $type, string $titre, int $seconds, int $points,
        string $description, ?array $scenario = null, ?string $flag = null, ?string $compose = null): void
    {
        $lab = (new Lab())
            ->setModule($module)->setType($type)->setTitre($titre)->setDescription($description)
            ->setDureeSecondes($seconds)->setPoints($points)
            ->setScenario(null !== $scenario ? json_encode($scenario, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) : null)
            ->setFlagHash(null !== $flag ? $this->flags->hash($flag) : null)
            ->setFichierCompose($compose);
        $m->persist($lab);
    }
}
