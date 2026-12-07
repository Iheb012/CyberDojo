<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Badge;
use App\Entity\Challenge;
use App\Enum\BadgeConditionType;
use App\Enum\Difficulty;
use App\Repository\BadgeRepository;
use App\Repository\ChallengeRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Peuple de manière idempotente les 42 challenges CTF (6 par catégorie existante :
 * 2 faciles, 2 moyens, 2 difficiles) et les badges standards du Module B.
 */
final class CtfCatalogSeeder
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ChallengeRepository $challenges,
        private readonly BadgeRepository $badges,
        private readonly FlagChecker $flagChecker,
        private readonly SecureUploadService $uploads,
        private readonly CtfArtifactGenerator $artifacts,
    ) {
    }

    /** @return array{created: int, skipped: int, badgesCreated: int} */
    public function seed(): array
    {
        $badgesCreated = $this->seedDefaultBadges();
        $created = 0;
        $skipped = 0;

        /** @var array<string, Challenge> $bySlug */
        $bySlug = [];
        foreach ($this->challenges->findAll() as $existing) {
            $bySlug[$existing->getSlug()] = $existing;
        }

        /** @var list<array{Challenge, string}> $pendingPrerequisites */
        $pendingPrerequisites = [];

        foreach ($this->definitions() as $def) {
            $slug = $def['slug'];
            if (isset($bySlug[$slug])) {
                ++$skipped;
                continue;
            }

            $challenge = new Challenge();
            $challenge->setTitre($def['titre']);
            $challenge->setSlug($slug);
            $challenge->setDescriptionCourte($def['description']);
            $challenge->setEnonce($def['enonce']);
            $challenge->setCategorie($def['categorie']);
            $challenge->setDifficulte($def['difficulte']);
            $challenge->setPoints($this->pointsFor($def['difficulte']));
            $challenge->setFlagHash($this->flagChecker->hashFlag($def['flag']));
            $challenge->setIndice($def['indice']);
            $challenge->setCoutIndice($this->hintCostFor($def['difficulte']));
            $challenge->setSolution($def['solution']);
            $challenge->setSalle($def['salle']);
            $challenge->setTypeObjet($def['typeObjet']);
            $challenge->setPosX($def['posX']);
            $challenge->setPosY($def['posY']);
            $challenge->setActif(true);

            [$bytes, $originalName] = $this->artifacts->generateFor($slug, $def['flag']);
            [$stored, $safeOriginal] = $this->uploads->storeGeneratedChallengeFile($bytes, $originalName);
            $challenge->setFichier($stored);
            $challenge->setFichierNomOriginal($safeOriginal);

            $this->em->persist($challenge);
            $bySlug[$slug] = $challenge;
            ++$created;

            if ($def['prerequis'] !== null) {
                $pendingPrerequisites[] = [$challenge, $def['prerequis']];
            }
        }

        foreach ($pendingPrerequisites as [$challenge, $prereqSlug]) {
            if (isset($bySlug[$prereqSlug])) {
                $challenge->setPrerequis($bySlug[$prereqSlug]);
            }
        }

        $this->em->flush();

        return [
            'created' => $created,
            'skipped' => $skipped,
            'badgesCreated' => $badgesCreated,
        ];
    }

    private function seedDefaultBadges(): int
    {
        $created = 0;
        $defaults = [
            ['Premier sang', 'Premier joueur à valider un challenge.', BadgeConditionType::FirstBlood, null],
            ['Ceinture jaune', 'Atteindre 100 points.', BadgeConditionType::Points, 100],
            ['Ceinture orange', 'Atteindre 300 points.', BadgeConditionType::Points, 300],
            ['Ceinture verte', 'Atteindre 600 points.', BadgeConditionType::Points, 600],
            ['Ceinture bleue', 'Atteindre 1000 points.', BadgeConditionType::Points, 1000],
            ['Ceinture noire', 'Atteindre 1500 points.', BadgeConditionType::Points, 1500],
        ];

        foreach ($defaults as [$nom, $description, $type, $seuil]) {
            if ($this->badges->findOneBy(['nom' => $nom]) instanceof Badge) {
                continue;
            }
            $badge = new Badge();
            $badge->setNom($nom);
            $badge->setDescription($description);
            $badge->setConditionType($type);
            $badge->setSeuilPoints($seuil);
            $this->em->persist($badge);
            ++$created;
        }

        return $created;
    }

    private function pointsFor(Difficulty $difficulty): int
    {
        return match ($difficulty) {
            Difficulty::Facile => 100,
            Difficulty::Moyen => 250,
            Difficulty::Difficile => 500,
        };
    }

    private function hintCostFor(Difficulty $difficulty): int
    {
        return match ($difficulty) {
            Difficulty::Facile => 20,
            Difficulty::Moyen => 50,
            Difficulty::Difficile => 100,
        };
    }

    /**
     * @return list<array{
     *     slug: string,
     *     titre: string,
     *     categorie: string,
     *     difficulte: Difficulty,
     *     description: string,
     *     enonce: string,
     *     flag: string,
     *     indice: string,
     *     solution: string,
     *     salle: string,
     *     typeObjet: string,
     *     posX: int,
     *     posY: int,
     *     prerequis: ?string
     * }>
     */
    private function definitions(): array
    {
        return [
            // =========================================================================
            // 1. WEB (2 Easy, 2 Medium, 2 Hard)
            // =========================================================================
            [
                'slug' => 'robots-et-commentaires',
                'titre' => 'Robots dans la brume',
                'categorie' => 'Web',
                'difficulte' => Difficulty::Facile,
                'description' => 'Un audit passif d\'un portail intranet a permis d\'archiver les fichiers publics exposés par le serveur web.',
                'enonce' => "Lors d'une reconnaissance sur un laboratoire Web isolé, l'arborescence exposée a été téléchargée dans l'archive ci-jointe.\n\nMission :\n1. Inspecte le fichier robots.txt et les commentaires HTML de index.html.\n2. Localise le fichier de sauvegarde mentionné et décode le jeton d'audit pour récupérer le flag.",
                'flag' => 'FLAG{robots_disallowed_backup_exposed}',
                'indice' => 'Examine les entrées Disallow de robots.txt puis décode la valeur audit_token en Base64.',
                'solution' => "1. Décompresser web_audit_portail.zip.\n2. robots.txt et le commentaire HTML pointent vers backup/notes_admin.txt.\n3. Extraire audit_token=... et décoder depuis Base64 (CyberChef ou base64 -d) -> FLAG{robots_disallowed_backup_exposed}.",
                'salle' => 'web',
                'typeObjet' => 'terminal',
                'posX' => 2,
                'posY' => 3,
                'prerequis' => null,
            ],
            [
                'slug' => 'cookie-de-session-facile',
                'titre' => 'Cookie trop bavard',
                'categorie' => 'Web',
                'difficulte' => Difficulty::Facile,
                'description' => 'Une requête HTTP capturée révèle un cookie de session non signé et des notes de développement dans le code source.',
                'enonce' => "Une capture HTTP issue de Burp Suite montre un appel à /api/profile accompagné d'un extrait de auth.php.\n\nMission :\n1. Décode le cookie dojo_session (Base64 URL-safe).\n2. Analyse le champ de débogage et applique le décalage indiqué pour retrouver le flag.",
                'flag' => 'FLAG{cookie_base64_sans_signature}',
                'indice' => 'Remplace - et _ par + et / pour décoder le Base64 URL-safe, puis applique ROT13 sur admin_secret.',
                'solution' => "1. Décoder dojo_session en Base64 URL-safe -> JSON avec debug_note.\n2. Appliquer ROT13 (CyberChef ROT13) sur la valeur de admin_secret.\n3. Résultat : FLAG{cookie_base64_sans_signature}.",
                'salle' => 'web',
                'typeObjet' => 'terminal',
                'posX' => 4,
                'posY' => 3,
                'prerequis' => null,
            ],
            [
                'slug' => 'jwt-algorithme-none',
                'titre' => 'Jeton JWT & Secret Faible',
                'categorie' => 'Web',
                'difficulte' => Difficulty::Moyen,
                'description' => 'Un jeton JWT HS256 intercepté a été signé avec un secret faible présent dans un dictionnaire interne.',
                'enonce' => "Dans web_jwt_capture.txt figurent un en-tête Authorization: Bearer <JWT>, un payload hexadécimal vault_hex chiffré par XOR avec le secret HMAC du JWT, et un extrait de dictionnaire.\n\nMission :\n1. Casse le secret HMAC HS256 du JWT à l'aide du dictionnaire fourni (hashcat / jwt_tool / Python).\n2. Déchiffre vault_hex par XOR répété avec ce secret pour extraire le flag.",
                'flag' => 'FLAG{jwt_weak_hmac_secret_cracked}',
                'indice' => 'Teste les mots de passe du dictionnaire avec HMAC-SHA256 sur header.payload ; une fois le secret trouvé, applique XOR sur vault_hex.',
                'solution' => "1. Vérifier la signature HMAC-SHA256 du JWT contre chaque ligne du dictionnaire : le secret valide est dojo-secret-99.\n2. Convertir vault_hex en octets et appliquer un XOR répété avec 'dojo-secret-99'.\n3. Résultat : FLAG{jwt_weak_hmac_secret_cracked}.",
                'salle' => 'web',
                'typeObjet' => 'serveur',
                'posX' => 6,
                'posY' => 4,
                'prerequis' => 'cookie-de-session-facile',
            ],
            [
                'slug' => 'sqli-journal-requetes',
                'titre' => 'Journal d\'injection SQL',
                'categorie' => 'Web',
                'difficulte' => Difficulty::Moyen,
                'description' => 'Un attaquant a extrait un secret via une injection SQL booléenne en recherche binaire, laissant la trace complète dans les logs HTTP.',
                'enonce' => "Le fichier web_sqli_logs.txt contient les requêtes GET /search?q=... générées lors d'une exfiltration SQL aveugle (blind SQLi) basée sur ASCII(SUBSTR(..., pos, 1)) > mid.\n\nMission :\n1. Analyse les codes HTTP : 200 indique que la comparaison '>' est vraie, 404 qu'elle est fausse.\n2. Reconstruis chaque caractère par recherche binaire pour retrouver le flag.",
                'flag' => 'FLAG{blind_sqli_binary_search_logs}',
                'indice' => 'Pour chaque position pos, suis la dernière borne [lo, hi] issue des réponses 200 (lo = mid + 1) et 404 (hi = mid) jusqu\'à lo == hi.',
                'solution' => "1. Parser chaque ligne avec une regex sur pos, mid et le code HTTP (200/404).\n2. Exécuter la réduction d'intervalle [32..126] par position : lo=mid+1 si 200 sinon hi=mid.\n3. Convertir chr(lo) en chaîne -> FLAG{blind_sqli_binary_search_logs}.",
                'salle' => 'web',
                'typeObjet' => 'serveur',
                'posX' => 8,
                'posY' => 4,
                'prerequis' => null,
            ],
            [
                'slug' => 'idor-et-fuite-graphql',
                'titre' => 'Chaîne IDOR & API',
                'categorie' => 'Web',
                'difficulte' => Difficulty::Difficile,
                'description' => 'Un export d\'API montre des identifiants prévisibles encodés en Base64 avec somme de contrôle protégeant le coffre admin.',
                'enonce' => "L'archive web_api_export.zip contient une trace JSON d'appels /api/v1/invoices?token=..., la spécification du schéma de jeton et un fichier vault_admin.enc.\n\nMission :\n1. Vérifie comment est construit le jeton pour un id donné dans token_schema.txt.\n2. Reconstruis le jeton brut correspondant à l'administrateur (id=0).\n3. Déchiffre vault_admin.enc (Base64 puis XOR avec le jeton brut) pour obtenir le flag.",
                'flag' => 'FLAG{idor_predictable_id_chain}',
                'indice' => 'Pour id=0, calcule (0*7+13)%97=13, forme la chaîne INV:0:CHK:13 puis applique un XOR sur le contenu décodé de vault_admin.enc.',
                'solution' => "1. Pour id=0, le jeton décodé vaut INV:0:CHK:13.\n2. Décoder vault_admin.enc depuis Base64.\n3. Appliquer XOR avec 'INV:0:CHK:13' -> FLAG{idor_predictable_id_chain}.",
                'salle' => 'web',
                'typeObjet' => 'coffre',
                'posX' => 10,
                'posY' => 5,
                'prerequis' => 'robots-et-commentaires',
            ],
            [
                'slug' => 'path-traversal-et-ssti',
                'titre' => 'Traversée de répertoire & Config',
                'categorie' => 'Web',
                'difficulte' => Difficulty::Difficile,
                'description' => 'Une faille LFI/Path Traversal a permis de récupérer la configuration applicative et un fichier chiffré AES-128-CBC.',
                'enonce' => "L'archive web_traversal_bundle.zip rassemble les logs Nginx d'une traversée de répertoire (..%2f), le fichier .env extrait et archive.enc.txt.\n\nMission :\n1. Analyse leaked_env.txt pour identifier APP_SECRET, l'IV et la règle de dérivation de clé.\n2. Dérive la clé AES-128 (16 premiers octets bruts du SHA-256 de APP_SECRET) et déchiffre archive.enc.txt.",
                'flag' => 'FLAG{lfi_secret_leak_to_decrypt}',
                'indice' => 'Calcule sha256(APP_SECRET) en binaire brut (raw), prends les 16 premiers octets comme clé AES-128-CBC avec l\'IV indiqué.',
                'solution' => "1. Lire APP_SECRET='d0j0_lf1_s3cr3t_2026!' et iv='1234567890abcdef'.\n2. key = sha256(APP_SECRET, true)[:16].\n3. Déchiffrer archive.enc.txt (Base64) en AES-128-CBC -> FLAG{lfi_secret_leak_to_decrypt}.",
                'salle' => 'web',
                'typeObjet' => 'porte',
                'posX' => 12,
                'posY' => 5,
                'prerequis' => 'sqli-journal-requetes',
            ],

            // =========================================================================
            // 2. CRYPTO (2 Easy, 2 Medium, 2 Hard)
            // =========================================================================
            [
                'slug' => 'cesar-dans-le-dojo',
                'titre' => 'Le parchemin de César',
                'categorie' => 'Crypto',
                'difficulte' => Difficulty::Facile,
                'description' => 'Un message radio du dojo a été chiffré par substitution mono-alphabétique classique.',
                'enonce' => "Le fichier crypto_cesar.txt contient un message chiffré par décalage alphabétique (chiffre de César).\n\nMission :\nTeste les 25 décalages possibles (CyberChef ROT13/Caesar ou Python) afin de rendre le texte lisible et d'extraire le flag.",
                'flag' => 'FLAG{caesar_shift_seventeen}',
                'indice' => 'Le préfixe chiffré correspond au mot URGENT et le décalage appliqué lors du chiffrement est de +17.',
                'solution' => "Appliquer un décalage de -17 (ou +9) sur toutes les lettres de crypto_cesar.txt -> URGENT: VERIFICATION INTEGRITE VALIDE. CODE SECRET = FLAG{caesar_shift_seventeen}.",
                'salle' => 'crypto',
                'typeObjet' => 'coffre',
                'posX' => 2,
                'posY' => 4,
                'prerequis' => null,
            ],
            [
                'slug' => 'couches-encodage-multiples',
                'titre' => 'Poupées russes d\'encodage',
                'categorie' => 'Crypto',
                'difficulte' => Difficulty::Facile,
                'description' => 'Un secret a été protégé par un empilement d\'encodages et de transformations textuelles classiques.',
                'enonce' => "Le fichier crypto_layers.txt renferme une chaîne transformée par plusieurs étapes successives (inversion, Base64, Base32, Hexadécimal).\n\nMission :\nRemonte la chaîne d'opérations dans l'ordre inverse avec CyberChef ou Python pour révéler le flag.",
                'flag' => 'FLAG{cyberchef_multi_layer_decode}',
                'indice' => 'Commence par inverser la chaîne (Reverse), puis décode successivement Base64 -> Base32 -> From Hex.',
                'solution' => "1. Reverse string.\n2. From Base64.\n3. From Base32.\n4. From Hex -> FLAG{cyberchef_multi_layer_decode}.",
                'salle' => 'crypto',
                'typeObjet' => 'terminal',
                'posX' => 4,
                'posY' => 4,
                'prerequis' => null,
            ],
            [
                'slug' => 'xor-cle-repetee',
                'titre' => 'XOR à clé répétée',
                'categorie' => 'Crypto',
                'difficulte' => Difficulty::Moyen,
                'description' => 'Un message interne chiffré par XOR avec une clé de 5 octets peut être cassé par texte clair connu.',
                'enonce' => "Le fichier crypto_xor_hex.txt contient un texte chiffré en hexadécimal par XOR avec une clé ASCII répétée de 5 caractères.\n\nMission :\nExploite l'en-tête connu 'RAPPORT INTERNE' (known-plaintext attack) pour retrouver la clé de 5 octets et déchiffrer l'intégralité du message.",
                'flag' => 'FLAG{xor_known_plaintext_attack}',
                'indice' => 'Effectue un XOR entre les 5 premiers octets du ciphertext et b\"RAPPO\" pour retrouver immédiatement la clé complète.',
                'solution' => "1. Convertir le hex en octets.\n2. XOR des 5 premiers octets avec 'RAPPO' -> clé 'K3yD0'.\n3. Déchiffrer tout le buffer avec 'K3yD0' -> FLAG{xor_known_plaintext_attack}.",
                'salle' => 'crypto',
                'typeObjet' => 'coffre',
                'posX' => 6,
                'posY' => 5,
                'prerequis' => null,
            ],
            [
                'slug' => 'hash-sha256-sale-faible',
                'titre' => 'Empreinte salée prévisible',
                'categorie' => 'Crypto',
                'difficulte' => Difficulty::Moyen,
                'description' => 'Un code PIN à 4 chiffres a été haché en SHA-256 avec un sel connu, puis utilisé comme clé XOR.',
                'enonce' => "Dans crypto_hash_dump.txt, tu disposes du sel, du condensat SHA-256 du code PIN (4 chiffres de 0000 à 9999) et d'un flag chiffré par XOR avec ce PIN.\n\nMission :\n1. Retrouve le PIN par recherche exhaustive sur les 10 000 combinaisons.\n2. Déchiffre encrypted_flag_hex avec ce PIN.",
                'flag' => 'FLAG{weak_pin_hash_bruteforce}',
                'indice' => 'Itère de 0000 à 9999 en Python/PHP et compare sha256(salt + pin) à target_hash (PIN à 4 chiffres).',
                'solution' => "1. Boucle 0000..9999 : sha256('cyberdojo_salt_v1_' + pin) == target_hash donne pin = 7394.\n2. XOR de encrypted_flag_hex avec '7394' -> FLAG{weak_pin_hash_bruteforce}.",
                'salle' => 'crypto',
                'typeObjet' => 'terminal',
                'posX' => 8,
                'posY' => 5,
                'prerequis' => null,
            ],
            [
                'slug' => 'aes-ecb-penguin-bloc',
                'titre' => 'AES-CBC & Graine temporelle',
                'categorie' => 'Crypto',
                'difficulte' => Difficulty::Difficile,
                'description' => 'Une implémentation AES-128-CBC dérive sa clé et son IV depuis un timestamp Unix dans une fenêtre de 600 secondes.',
                'enonce' => "Le fichier crypto_aes_audit.txt présente un chiffré AES-128-CBC en Base64 ainsi que la fonction exacte de dérivation basée sur le timestamp Unix du serveur.\n\nMission :\nParcours la plage temporelle de 601 secondes indiquée pour retrouver la clé et l'IV exacts et déchiffrer le flag.",
                'flag' => 'FLAG{aes_predictable_timestamp_key}',
                'indice' => 'Écris un script Python/PHP testant chaque entier ts dans la fenêtre et cherche le préfixe VALIDATED:FLAG{ après déchiffrement.',
                'solution' => "1. Tester ts de 1763990000 à 1763990600 (le bon timestamp est 1763990347).\n2. key = sha256('dojo-' + ts)[:16], iv = md5('iv-' + ts)[:16].\n3. Déchiffrer AES-128-CBC -> VALIDATED:FLAG{aes_predictable_timestamp_key}.",
                'salle' => 'crypto',
                'typeObjet' => 'porte',
                'posX' => 10,
                'posY' => 6,
                'prerequis' => 'xor-cle-repetee',
            ],
            [
                'slug' => 'rsa-petit-exposant',
                'titre' => 'RSA & Factorisation de Fermat',
                'categorie' => 'Crypto',
                'difficulte' => Difficulty::Difficile,
                'description' => 'Un module RSA a été généré avec deux nombres premiers trop proches l\'un de l\'autre.',
                'enonce' => "Le fichier crypto_rsa_params.txt contient le module n, l'exposant public e et le chiffré c.\n\nMission :\n1. Factorise n par la méthode de Fermat (a = isqrt(n) + 1 ; boucle tant que a² - n n'est pas un carré parfait).\n2. Calcule d = pow(e, -1, (p-1)*(q-1)), puis m = pow(c, d, n) et convertis m en ASCII.",
                'flag' => 'FLAG{rsa_fermat_close_primes}',
                'indice' => 'Comme p et q sont presque égaux, a² - n devient un carré parfait dès la première ou deuxième itération de Fermat.',
                'solution' => "1. Fermat trouve p = 18446744073709551557 et q = 18446744073709551533 en 1 itération.\n2. phi = (p-1)*(q-1), d = pow(e, -1, phi), m = pow(c, d, n).\n3. m.to_bytes(..., 'big').decode() -> FLAG{rsa_fermat_close_primes}.",
                'salle' => 'crypto',
                'typeObjet' => 'coffre',
                'posX' => 12,
                'posY' => 6,
                'prerequis' => 'hash-sha256-sale-faible',
            ],

            // =========================================================================
            // 3. FORENSICS (2 Easy, 2 Medium, 2 Hard)
            // =========================================================================
            [
                'slug' => 'metadonnees-image-png',
                'titre' => 'Métadonnées indiscrètes',
                'categorie' => 'Forensics',
                'difficulte' => Difficulty::Facile,
                'description' => 'Une image PNG saisie sur un poste renferme des métadonnées textuelles ajoutées lors de sa génération.',
                'enonce' => "Analyse le fichier forensic_badge_suspect.png.\n\nMission :\nInspecte ses métadonnées PNG (exiftool, strings ou inspecteur de chunks tEXt) et décode la valeur cachée dans le champ Comment.",
                'flag' => 'FLAG{png_text_chunk_metadata}',
                'indice' => 'Exécute exiftool ou strings sur l\'image pour trouver le chunk Comment contenant b64:... puis décode le Base64.',
                'solution' => "1. exiftool forensic_badge_suspect.png (ou strings) affiche Comment : b64:VmFsaWRhdGlvbi....\n2. Décoder la partie Base64 -> FLAG{png_text_chunk_metadata}.",
                'salle' => 'forensic',
                'typeObjet' => 'terminal',
                'posX' => 2,
                'posY' => 5,
                'prerequis' => null,
            ],
            [
                'slug' => 'journal-web-exfiltration',
                'titre' => 'Trace dans les logs Apache',
                'categorie' => 'Forensics',
                'difficulte' => Difficulty::Facile,
                'description' => 'Un poste compromis a exfiltré des données fragmentées via des requêtes HTTP vers un serveur distant.',
                'enonce' => "Le fichier forensic_apache_logs.txt regroupe des requêtes web normales mélangées à une exfiltration suspecte.\n\nMission :\nRepère l'agent suspect (User-Agent anormal), réassemble les paramètres d= dans l'ordre seq= et décode la chaîne hexadécimale obtenue.",
                'flag' => 'FLAG{apache_log_exfiltration_found}',
                'indice' => 'Filtre les lignes contenant ExfilAgent/1.0, concatène les valeurs du paramètre d= puis convertis de l\'hexadécimal vers l\'ASCII.',
                'solution' => "1. grep ExfilAgent forensic_apache_logs.txt.\n2. Concaténer chaque valeur d= dans l'ordre seq=00..N.\n3. Convertir de hex vers UTF-8 -> FLAG{apache_log_exfiltration_found}.",
                'salle' => 'forensic',
                'typeObjet' => 'serveur',
                'posX' => 4,
                'posY' => 5,
                'prerequis' => null,
            ],
            [
                'slug' => 'steganographie-lsb-image',
                'titre' => 'Bits cachés dans le pixel',
                'categorie' => 'Forensics',
                'difficulte' => Difficulty::Moyen,
                'description' => 'Un message binaire terminé par un octet nul a été dissimulé dans les bits de poids faible (LSB) de l\'image.',
                'enonce' => "Télécharge forensic_lsb_dojo.png.\n\nMission :\nInspecte d'abord ses métadonnées pour connaître le canal utilisé, puis extrais les bits de poids faible (LSB, 1 bit par pixel en balayage ligne par ligne, MSB-first par octet) jusqu'à l'octet nul (0x00).",
                'flag' => 'FLAG{lsb_steganography_pixel_bits}',
                'indice' => 'Le chunk Description précise d\'extraire le LSB du canal Rouge (R) ligne par ligne (y puis x), 8 bits par octet, jusqu\'à rencontrer \\x00.',
                'solution' => "1. Lire le canal Rouge de chaque pixel (de gauche à droite, haut en bas) avec PIL/Pillow.\n2. Prendre bit = r & 1, regrouper par paquets de 8 bits jusqu'à l'octet 0.\n3. Résultat : FLAG{lsb_steganography_pixel_bits}.",
                'salle' => 'forensic',
                'typeObjet' => 'terminal',
                'posX' => 6,
                'posY' => 6,
                'prerequis' => 'metadonnees-image-png',
            ],
            [
                'slug' => 'archive-zip-polyglotte',
                'titre' => 'Image polyglotte & Archive cachée',
                'categorie' => 'Forensics',
                'difficulte' => Difficulty::Moyen,
                'description' => 'Une archive ZIP complète a été concaténée à la fin d\'une image PNG valide après le marqueur IEND.',
                'enonce' => "Le fichier forensic_polyglot.png s'affiche comme une image normale mais sa taille est suspecte.\n\nMission :\nUtilise binwalk, foremost ou unzip pour extraire l'archive cachée et lire secret_note.txt.",
                'flag' => 'FLAG{png_zip_polyglot_iend_offset}',
                'indice' => 'Cherche la signature PK\\x03\\x04 après IEND (binwalk -e forensic_polyglot.png ou unzip forensic_polyglot.png).',
                'solution' => "1. binwalk -e forensic_polyglot.png (ou unzip forensic_polyglot.png).\n2. Lire le fichier extrait secret_note.txt -> FLAG{png_zip_polyglot_iend_offset}.",
                'salle' => 'forensic',
                'typeObjet' => 'coffre',
                'posX' => 8,
                'posY' => 6,
                'prerequis' => null,
            ],
            [
                'slug' => 'dump-memoire-processus',
                'titre' => 'Analyse d\'un dump mémoire',
                'categorie' => 'Forensics',
                'difficulte' => Difficulty::Difficile,
                'description' => 'Un extrait mémoire d\'un processus suspect contient des leurres, une clé de session et un tampon scellé.',
                'enonce' => "L'archive forensic_memdump.zip contient un extrait mémoire de dojo_agent.exe.\n\nMission :\n1. Identifie et écarte les faux flags leurres.\n2. Localise la clé de session dans le tas (KEY_RING_SLOT_0) et déchiffre SEALED_BUFFER_HEX par XOR.",
                'flag' => 'FLAG{memory_dump_session_key_carved}',
                'indice' => 'Utilise session_xor_key=MEM_KEY_9F4A comme clé XOR répétée sur les octets hexadécimaux de SEALED_BUFFER_HEX.',
                'solution' => "1. Extraire session_xor_key='MEM_KEY_9F4A' et SEALED_BUFFER_HEX.\n2. Convertir le hex en octets et appliquer XOR avec 'MEM_KEY_9F4A'.\n3. Résultat : FLAG{memory_dump_session_key_carved}.",
                'salle' => 'forensic',
                'typeObjet' => 'serveur',
                'posX' => 10,
                'posY' => 7,
                'prerequis' => 'journal-web-exfiltration',
            ],
            [
                'slug' => 'timeline-corrompue-forensic',
                'titre' => 'En-tête magique corrompu',
                'categorie' => 'Forensics',
                'difficulte' => Difficulty::Difficile,
                'description' => 'Un fichier de preuve a vu ses premiers octets effacés afin d\'empêcher son ouverture par les outils standard.',
                'enonce' => "Dans forensic_incident_case.zip figurent manifest.json et evidence.bin.\n\nMission :\n1. Répare les 4 premiers octets de evidence.bin (signature PNG : 89 50 4E 47) et vérifie l'empreinte SHA-256 avec manifest.json.\n2. Inspecte l'image réparée avec exiftool ou strings pour extraire le flag.",
                'flag' => 'FLAG{magic_bytes_header_repaired}',
                'indice' => 'Remplace les 4 octets 00 00 00 00 au début de evidence.bin par \\x89PNG, sauvegarde en .png puis lis le chunk Recovered-Flag.',
                'solution' => "1. Écrire b'\\x89PNG' + data[4:] dans evidence.png.\n2. Vérifier que sha256sum correspond à manifest.json.\n3. exiftool evidence.png affiche Recovered-Flag : FLAG{magic_bytes_header_repaired}.",
                'salle' => 'forensic',
                'typeObjet' => 'porte',
                'posX' => 12,
                'posY' => 7,
                'prerequis' => 'archive-zip-polyglotte',
            ],

            // =========================================================================
            // 4. RÉSEAU (2 Easy, 2 Medium, 2 Hard)
            // =========================================================================
            [
                'slug' => 'requete-http-en-clair',
                'titre' => 'Trafic HTTP en clair',
                'categorie' => 'Réseau',
                'difficulte' => Difficulty::Facile,
                'description' => 'Une capture réseau PCAP montre une authentification HTTP Basic sans chiffrement TLS.',
                'enonce' => "Ouvre http_basic.pcap contenu dans reseau_http_basic.zip avec Wireshark ou tshark.\n\nMission :\nInspecte le flux TCP de la requête GET /admin/export et décode l'en-tête Authorization: Basic.",
                'flag' => 'FLAG{http_basic_auth_cleartext}',
                'indice' => 'Dans Wireshark, fais Clic droit -> Follow -> TCP Stream, puis décode la chaîne Base64 après Basic.',
                'solution' => "1. Ouvrir http_basic.pcap dans Wireshark (ou tshark -r http_basic.pcap -Y http -V).\n2. Décoder l'en-tête Authorization: Basic en Base64 -> analyst:FLAG{http_basic_auth_cleartext}.",
                'salle' => 'reseau',
                'typeObjet' => 'serveur',
                'posX' => 2,
                'posY' => 2,
                'prerequis' => null,
            ],
            [
                'slug' => 'exfiltration-dns-tunnel',
                'titre' => 'Requêtes DNS suspectes',
                'categorie' => 'Réseau',
                'difficulte' => Difficulty::Facile,
                'description' => 'Des données ont été exfiltrées morceau par morceau dans des requêtes DNS TXT vers un sous-domaine.',
                'enonce' => "Ouvre dns_tunnel.pcap (dans reseau_dns_exfil.zip).\n\nMission :\nFiltre les requêtes DNS vers *.exfil.dojo.local, ordonne les préfixes numériques (00-, 01-...) et décode les segments hexadécimaux.",
                'flag' => 'FLAG{dns_subdomain_hex_exfil}',
                'indice' => 'Dans Wireshark utilise le filtre dns, relève les labels <seq>-<hex>.exfil.dojo.local et convertis le hex concaténé en ASCII.',
                'solution' => "1. tshark -r dns_tunnel.pcap -Y dns -T fields -e dns.qry.name.\n2. Assembler les parties hex des domaines *.exfil.dojo.local dans l'ordre 00..N.\n3. Décoder le hex -> FLAG{dns_subdomain_hex_exfil}.",
                'salle' => 'reseau',
                'typeObjet' => 'serveur',
                'posX' => 4,
                'posY' => 2,
                'prerequis' => null,
            ],
            [
                'slug' => 'scan-nmap-et-bannieres',
                'titre' => 'Scan Nmap & Bannière cachée',
                'categorie' => 'Réseau',
                'difficulte' => Difficulty::Moyen,
                'description' => 'Un balayage de ports TCP révèle un service actif sur un port non standard délivrant une bannière encodée.',
                'enonce' => "Analyse scan_capture.pcap contenu dans reseau_portscan.zip.\n\nMission :\n1. Identifie quel port a répondu par SYN-ACK (flag TCP 0x12) au lieu de RST-ACK.\n2. Lis la bannière renvoyée sur ce port et décode le jeton Base64.",
                'flag' => 'FLAG{tcp_banner_non_standard_port}',
                'indice' => 'Filtre tcp.flags.syn == 1 and tcp.flags.ack == 1 dans Wireshark, puis suis le flux TCP sur le port 8443.',
                'solution' => "1. Les ports 22 et 80 répondent RST-ACK, le port 8443 répond SYN-ACK.\n2. Follow TCP Stream sur le port 8443 montre Token: <Base64>.\n3. Décoder en Base64 -> FLAG{tcp_banner_non_standard_port}.",
                'salle' => 'reseau',
                'typeObjet' => 'terminal',
                'posX' => 6,
                'posY' => 3,
                'prerequis' => null,
            ],
            [
                'slug' => 'anomalie-arp-spoofing',
                'titre' => 'Détection d\'ARP Spoofing',
                'categorie' => 'Réseau',
                'difficulte' => Difficulty::Moyen,
                'description' => 'Deux réponses ARP associent la même IP de passerelle à deux adresses MAC différentes sur le LAN.',
                'enonce' => "Ouvre arp_incident.pcap contenu dans reseau_arp_mitm.zip.\n\nMission :\n1. Repère l'adresse MAC usurpatrice qui répond pour 192.168.10.1.\n2. Inspecte le paquet UDP acheminé vers cette fausse MAC pour extraire le flag.",
                'flag' => 'FLAG{arp_spoof_rogue_mac_detected}',
                'indice' => 'Filtre arp pour comparer les MAC associées à 192.168.10.1, puis filtre eth.dst == de:ad:be:ef:13:37 ou udp.',
                'solution' => "1. L'adresse MAC légitime est 00:11:22:33:44:55, l'usurpatrice est de:ad:be:ef:13:37.\n2. Le paquet UDP envoyé vers de:ad:be:ef:13:37 contient FLAG{arp_spoof_rogue_mac_detected}.",
                'salle' => 'reseau',
                'typeObjet' => 'serveur',
                'posX' => 8,
                'posY' => 3,
                'prerequis' => null,
            ],
            [
                'slug' => 'flux-tcp-fragmente-icmp',
                'titre' => 'Tunnel ICMP & Flux réassemblé',
                'categorie' => 'Réseau',
                'difficulte' => Difficulty::Difficile,
                'description' => 'Un canal caché ICMP transporte des fragments hexadécimaux désordonnés, chiffrés avec une clé vue en HTTP.',
                'enonce' => "Ouvre covert_icmp.pcap (dans reseau_icmp_covert.zip).\n\nMission :\n1. Repère la clé passée dans la requête HTTP sur le port 8080.\n2. Extrais les payloads ICMP (SEQ=XX|<hex>), trie-les par SEQ croissant, concatène le hex et applique XOR avec la clé.",
                'flag' => 'FLAG{icmp_covert_channel_reassembled}',
                'indice' => 'La requête TCP porte GET /hint?k=ICMP_KEY_77 ; trie les paquets ICMP selon SEQ=00, SEQ=01... avant le XOR.',
                'solution' => "1. Lire la clé k=ICMP_KEY_77 dans le paquet TCP port 8080.\n2. Trier les paquets ICMP par SEQ=00..N et concaténer les parties hex.\n3. Convertir en octets et appliquer XOR avec 'ICMP_KEY_77' -> FLAG{icmp_covert_channel_reassembled}.",
                'salle' => 'reseau',
                'typeObjet' => 'porte',
                'posX' => 10,
                'posY' => 4,
                'prerequis' => 'exfiltration-dns-tunnel',
            ],
            [
                'slug' => 'reconstruction-session-multi-protocoles',
                'titre' => 'Corrélation FTP & Données',
                'categorie' => 'Réseau',
                'difficulte' => Difficulty::Difficile,
                'description' => 'Une session FTP transfère un fichier chiffré sur un canal de données distinct dont le secret est le mot de passe FTP.',
                'enonce' => "Analyse ftp_transfer.pcap (dans reseau_ftp_session.zip).\n\nMission :\n1. Récupère le mot de passe FTP dans le flux de contrôle (port 21).\n2. Extrais la charge utile transférée sur le canal de données (port 20020 -> 44121).\n3. Décode depuis Base64 puis déchiffre par XOR avec le mot de passe FTP.",
                'flag' => 'FLAG{ftp_control_and_data_correlated}',
                'indice' => 'Le flux sur le port 21 contient PASS S3ns3iFtp!2026 ; le canal de données transfère XOR_B64_WITH_FTP_PASS:<base64>.',
                'solution' => "1. Extraire PASS S3ns3iFtp!2026 du flux FTP port 21.\n2. Extraire le Base64 du flux port 20020.\n3. Décoder Base64 puis XOR avec 'S3ns3iFtp!2026' -> FLAG{ftp_control_and_data_correlated}.",
                'salle' => 'reseau',
                'typeObjet' => 'coffre',
                'posX' => 12,
                'posY' => 4,
                'prerequis' => 'anomalie-arp-spoofing',
            ],

            // =========================================================================
            // 5. OSINT (2 Easy, 2 Medium, 2 Hard)
            // =========================================================================
            [
                'slug' => 'empreinte-depot-public',
                'titre' => 'Oubli dans l\'historique Git',
                'categorie' => 'OSINT',
                'difficulte' => Difficulty::Facile,
                'description' => 'Un développeur a supprimé un jeton sensible dans un commit récent mais l\'historique Git reste public.',
                'enonce' => "Le fichier osint_git_history.txt contient un extrait de git log -p issu d'un dépôt public.\n\nMission :\nIdentifie le secret retiré dans le diff et décode-le pour obtenir le flag.",
                'flag' => 'FLAG{git_commit_history_never_forgets}',
                'indice' => 'Regarde la ligne précédée d\'un - dans le diff (-DEPLOY_TOKEN_B64=...) et décode-la en Base64.',
                'solution' => "1. Repérer -DEPLOY_TOKEN_B64=... dans le commit.\n2. Décoder la valeur Base64 -> FLAG{git_commit_history_never_forgets}.",
                'salle' => 'dojo',
                'typeObjet' => 'terminal',
                'posX' => 2,
                'posY' => 6,
                'prerequis' => null,
            ],
            [
                'slug' => 'investigation-pseudonyme-profils',
                'titre' => 'Corrélation de pseudonyme',
                'categorie' => 'OSINT',
                'difficulte' => Difficulty::Facile,
                'description' => 'Un dossier rassemble plusieurs traces publiques permettant de pivoter d\'un nom de domaine vers une note archivée.',
                'enonce' => "Télécharge osint_profils_archive.zip.\n\nMission :\nCroise les informations WHOIS, le post de forum et l'archive Pastebin pour identifier le second pseudonyme de l'acteur et récupérer le flag.",
                'flag' => 'FLAG{osint_username_cross_correlation}',
                'indice' => 'Suis le pivot : ronin_sec_99 dans whois_domain.txt -> nouveau pseudonyme kuro_kitsune42 dans forum_post.txt.',
                'solution' => "1. Lire le handle ronin_sec_99 dans whois_domain.txt.\n2. Trouver son nouveau pseudo kuro_kitsune42 dans forum_post.txt.\n3. Lire pastebin_kuro_kitsune42.txt -> FLAG{osint_username_cross_correlation}.",
                'salle' => 'dojo',
                'typeObjet' => 'terminal',
                'posX' => 4,
                'posY' => 6,
                'prerequis' => null,
            ],
            [
                'slug' => 'zone-dns-et-certificats',
                'titre' => 'Sous-domaines & Enregistrements TXT',
                'categorie' => 'OSINT',
                'difficulte' => Difficulty::Moyen,
                'description' => 'Des journaux Certificate Transparency et enregistrements DNS révèlent un environnement de staging oublié.',
                'enonce' => "Analyse osint_dns_ct_dump.txt.\n\nMission :\nRepère le sous-domaine de staging issu des logs CT, consulte son enregistrement DNS TXT et décode la valeur trouvée (Base32).",
                'flag' => 'FLAG{dns_txt_ct_logs_staging_leak}',
                'indice' => 'Repère legacy-staging-99.cyberdojo-corp.invalid et décode la valeur de base32-token= depuis Base32.',
                'solution' => "1. Identifier legacy-staging-99.cyberdojo-corp.invalid.\n2. Extraire la chaîne Base32 après base32-token=.\n3. Décoder en Base32 -> FLAG{dns_txt_ct_logs_staging_leak}.",
                'salle' => 'dojo',
                'typeObjet' => 'serveur',
                'posX' => 6,
                'posY' => 7,
                'prerequis' => null,
            ],
            [
                'slug' => 'geolocalisation-indices-exif',
                'titre' => 'Enquête photo & Coordonnées',
                'categorie' => 'OSINT',
                'difficulte' => Difficulty::Moyen,
                'description' => 'Une image de presse conservée sans nettoyage EXIF/tEXt révèle sa localisation et un identifiant encodé.',
                'enonce' => "Télécharge osint_photo_enquete.zip.\n\nMission :\nInspecte les métadonnées textuelles de photo_indice.png (exiftool / strings) pour vérifier les coordonnées GPS et décoder le champ Code.",
                'flag' => 'FLAG{osint_gps_coordinates_triangulated}',
                'indice' => 'Le champ UserComment contient Sector=Tunis-Hub; Code=... où Code est encodé en Base64.',
                'solution' => "1. exiftool photo_indice.png montre GPSLatitude=36.8065 N, GPSLongitude=10.1815 E et UserComment.\n2. Décoder la valeur Code=... en Base64 -> FLAG{osint_gps_coordinates_triangulated}.",
                'salle' => 'dojo',
                'typeObjet' => 'terminal',
                'posX' => 8,
                'posY' => 7,
                'prerequis' => null,
            ],
            [
                'slug' => 'fuite-fournisseur-supply-chain',
                'titre' => 'Cartographie de sous-traitant',
                'categorie' => 'OSINT',
                'difficulte' => Difficulty::Difficile,
                'description' => 'Un croisement entre en-têtes e-mails d\'un prestataire et un manifeste SBOM CycloneDX expose un jeton de miroir.',
                'enonce' => "Télécharge osint_supply_chain_dossier.zip.\n\nMission :\n1. Croise job_posting.txt et email_headers.txt pour identifier l'identifiant du miroir interne.\n2. Lis sbom.json et utilise cet identifiant comme clé XOR sur mirror_token_xor_hex.",
                'flag' => 'FLAG{osint_sbom_email_header_pivot}',
                'indice' => 'L\'en-tête X-Internal-Mirror vaut svc-pkg-mirror-04 ; applique-le en XOR sur la valeur hexadécimale mirror_token_xor_hex du SBOM.',
                'solution' => "1. Relever X-Internal-Mirror: svc-pkg-mirror-04 dans email_headers.txt.\n2. Extraire mirror_token_xor_hex dans sbom.json.\n3. Convertir en octets et appliquer XOR avec 'svc-pkg-mirror-04' -> FLAG{osint_sbom_email_header_pivot}.",
                'salle' => 'dojo',
                'typeObjet' => 'coffre',
                'posX' => 10,
                'posY' => 8,
                'prerequis' => 'zone-dns-et-certificats',
            ],
            [
                'slug' => 'chronologie-acteur-multi-sources',
                'titre' => 'Timeline multi-sources & Pivot',
                'categorie' => 'OSINT',
                'difficulte' => Difficulty::Difficile,
                'description' => 'Trois sources publiques datées contiennent chacune un fragment du secret sous un encodage différent.',
                'enonce' => "Télécharge osint_timeline_pack.zip.\n\nMission :\n1. Ordonne chronologiquement les trois sources (commit, métadonnées PDF, flux RSS).\n2. Décode chaque fragment (Hex, Base64, ROT13) et assemble-les pour former le flag.",
                'flag' => 'FLAG{osint_multi_source_pivot_complete}',
                'indice' => '18 Nov = Hex -> 19 Nov = Base64 -> 20 Nov = ROT13. Concatène les trois résultats dans l\'ordre des dates.',
                'solution' => "1. source_1_commit.txt (Hex) -> 'FLAG{osint_multi_'.\n2. source_2_pdf_meta.txt (Base64) -> 'source_pivot_'.\n3. source_3_rss_feed.xml (ROT13) -> 'complete}'.\n4. Concaténation -> FLAG{osint_multi_source_pivot_complete}.",
                'salle' => 'dojo',
                'typeObjet' => 'porte',
                'posX' => 12,
                'posY' => 8,
                'prerequis' => 'investigation-pseudonyme-profils',
            ],

            // =========================================================================
            // 6. SYSTÈME (2 Easy, 2 Medium, 2 Hard)
            // =========================================================================
            [
                'slug' => 'permissions-linux-suid',
                'titre' => 'Audit de permissions Linux',
                'categorie' => 'Système',
                'difficulte' => Difficulty::Facile,
                'description' => 'Une sortie d\'énumération Linux révèle un script exécuté par root via cron avec des droits d\'écriture excessifs.',
                'enonce' => "Analyse sys_linux_enum.txt.\n\nMission :\nRepère la mauvaise configuration critique dans /etc/crontab et décode le jeton d'audit laissé dans le script ciblé.",
                'flag' => 'FLAG{linux_writable_cron_script_audit}',
                'indice' => 'Le script /opt/scripts/cleanup.sh est exécuté par root en mode 777 et contient un commentaire avec un jeton Base64.',
                'solution' => "1. Identifier la vulnérabilité (-rwxrwxrwx sur /opt/scripts/cleanup.sh lancé par root).\n2. Décoder la chaîne Base64 présente en commentaire -> FLAG{linux_writable_cron_script_audit}.",
                'salle' => 'dojo',
                'typeObjet' => 'terminal',
                'posX' => 2,
                'posY' => 9,
                'prerequis' => null,
            ],
            [
                'slug' => 'journal-powershell-windows',
                'titre' => 'Commande PowerShell encodée',
                'categorie' => 'Système',
                'difficulte' => Difficulty::Facile,
                'description' => 'Un journal PowerShell Windows (Event ID 4104) trace une exécution via le paramètre -EncodedCommand.',
                'enonce' => "Ouvre sys_win_ps_event4104.txt.\n\nMission :\nDécode la charge utile passée après -EncodedCommand (Base64 puis encodage UTF-16LE) pour lire la commande exécutée.",
                'flag' => 'FLAG{powershell_utf16le_base64_decoded}',
                'indice' => 'Dans CyberChef : From Base64 suivi de Decode text (UTF-16LE).',
                'solution' => "1. Extraire la chaîne après -EncodedCommand.\n2. Décoder en Base64 puis interpréter les octets en UTF-16LE -> FLAG{powershell_utf16le_base64_decoded}.",
                'salle' => 'dojo',
                'typeObjet' => 'terminal',
                'posX' => 4,
                'posY' => 9,
                'prerequis' => null,
            ],
            [
                'slug' => 'sudoers-et-variables-env',
                'titre' => 'Audit Sudoers & Variables ENV',
                'categorie' => 'Système',
                'difficulte' => Difficulty::Moyen,
                'description' => 'Un fichier sudoers autorise la conservation de variables d\'environnement sensibles dont une trace subsiste dans auth.log.',
                'enonce' => "Télécharge sys_sudoers_audit.zip.\n\nMission :\n1. Identifie la configuration dangereuse dans sudoers.txt.\n2. Récupère KEY_HINT dans auth.log et déchiffre protected_secret.enc (Base64 puis XOR).",
                'flag' => 'FLAG{sudo_env_keep_audit_review}',
                'indice' => 'auth.log contient ENV=KEY_HINT=LD_PRELOAD_AUDIT ; décode Base64 puis applique XOR avec LD_PRELOAD_AUDIT.',
                'solution' => "1. sudoers.txt expose env_keep += LD_PRELOAD (vecteur classique d'élévation).\n2. auth.log donne KEY_HINT=LD_PRELOAD_AUDIT.\n3. Base64 decode + XOR('LD_PRELOAD_AUDIT') sur protected_secret.enc -> FLAG{sudo_env_keep_audit_review}.",
                'salle' => 'dojo',
                'typeObjet' => 'serveur',
                'posX' => 6,
                'posY' => 10,
                'prerequis' => null,
            ],
            [
                'slug' => 'evenements-securite-windows-ad',
                'titre' => 'Audit Event Logs Windows',
                'categorie' => 'Système',
                'difficulte' => Difficulty::Moyen,
                'description' => 'Les journaux de sécurité Windows tracent une création de compte suspecte suivie d\'une exécution de processus (4688).',
                'enonce' => "Analyse sys_windows_security_events.txt.\n\nMission :\nCorrèle les EventID 4720 (création de compte) et 4688 (création de processus) pour repérer la ligne de commande suspecte et décoder sa charge utile.",
                'flag' => 'FLAG{windows_event_4688_4720_triage}',
                'indice' => 'L\'événement EventID=4688 contient cmd.exe /c echo <base64> > C:\\ProgramData\\diag.dat.',
                'solution' => "1. Repérer la création du compte backdoor_op (4720) et l'exécution PID 6824 (4688).\n2. Décoder la chaîne Base64 de CommandLine -> FLAG{windows_event_4688_4720_triage}.",
                'salle' => 'dojo',
                'typeObjet' => 'serveur',
                'posX' => 8,
                'posY' => 10,
                'prerequis' => null,
            ],
            [
                'slug' => 'conteneur-docker-socket-echappement',
                'titre' => 'Audit Docker & Capabilities',
                'categorie' => 'Système',
                'difficulte' => Difficulty::Difficile,
                'description' => 'Un conteneur mal isolé monte le socket Docker et dispose d\'une capability critique avec un secret dans ses variables.',
                'enonce' => "Télécharge sys_docker_audit.zip.\n\nMission :\n1. Identifie dans docker_inspect.json le montage risqué et la capability ajoutée dans CapAdd.\n2. Utilise le nom de cette capability comme clé XOR sur VAULT_CIPHER_HEX.",
                'flag' => 'FLAG{container_cap_sys_admin_layer_secret}',
                'indice' => 'La capability dans CapAdd est SYS_ADMIN ; décode VAULT_CIPHER_HEX depuis hexadécimal puis XOR avec SYS_ADMIN.',
                'solution' => "1. docker_inspect.json expose /var/run/docker.sock et CapAdd: ['SYS_ADMIN'].\n2. Convertir VAULT_CIPHER_HEX en octets et appliquer XOR avec 'SYS_ADMIN'.\n3. Résultat : FLAG{container_cap_sys_admin_layer_secret}.",
                'salle' => 'dojo',
                'typeObjet' => 'coffre',
                'posX' => 10,
                'posY' => 11,
                'prerequis' => 'permissions-linux-suid',
            ],
            [
                'slug' => 'registre-windows-persistence',
                'titre' => 'Registre Windows & Persistance',
                'categorie' => 'Système',
                'difficulte' => Difficulty::Difficile,
                'description' => 'Un export de registre Windows montre un détournement IFEO et un service suspect portant un jeton chiffré.',
                'enonce' => "Télécharge sys_registry_triage.zip.\n\nMission :\n1. Repère les clés de persistance (IFEO sur sethc.exe et service suspect) dans persistence_export.reg.\n2. Utilise le nom exact du service comme clé XOR sur la valeur hexadécimale --token=.",
                'flag' => 'FLAG{registry_ifeo_persistence_decoded}',
                'indice' => 'Le nom du service est DojoUpdaterSvc ; applique XOR entre les octets de --token= et DojoUpdaterSvc.',
                'solution' => "1. Identifier la clé Services\\DojoUpdaterSvc et le paramètre --token=<hex>.\n2. Décoder le hex et appliquer XOR avec 'DojoUpdaterSvc' -> FLAG{registry_ifeo_persistence_decoded}.",
                'salle' => 'dojo',
                'typeObjet' => 'porte',
                'posX' => 12,
                'posY' => 11,
                'prerequis' => 'evenements-securite-windows-ad',
            ],

            // =========================================================================
            // 7. DIVERS (2 Easy, 2 Medium, 2 Hard)
            // =========================================================================
            [
                'slug' => 'code-morse-et-binaire',
                'titre' => 'Signal binaire du Dojo',
                'categorie' => 'Divers',
                'difficulte' => Difficulty::Facile,
                'description' => 'Un message hybride combine une première moitié en binaire 8 bits et une seconde moitié en code Morse.',
                'enonce' => "Analyse divers_signal_binaire.txt.\n\nMission :\nConvertis la première partie depuis le binaire ASCII 8 bits, la seconde depuis le code Morse (attention aux minuscules/accolades), puis assemble les deux morceaux.",
                'flag' => 'FLAG{binary_ascii_morse_signal}',
                'indice' => 'Les symboles spéciaux Morse utilisés sont ..--.- (_) et -.--.- (}). Les lettres après FLAG{ sont en minuscules.',
                'solution' => "1. Décoder la partie 1 (From Binary) -> 'FLAG{binary_ascii'.\n2. Décoder la partie 2 (From Morse Code, en minuscules) -> '_morse_signal}'.\n3. Résultat : FLAG{binary_ascii_morse_signal}.",
                'salle' => 'dojo',
                'typeObjet' => 'terminal',
                'posX' => 3,
                'posY' => 1,
                'prerequis' => null,
            ],
            [
                'slug' => 'lecture-de-chaines-dump',
                'titre' => 'Chaînes enfouies dans le binaire',
                'categorie' => 'Divers',
                'difficulte' => Difficulty::Facile,
                'description' => 'Un échantillon binaire ELF minimal contient des chaînes de caractères statiques et un leurre.',
                'enonce' => "Télécharge divers_elf_sample.zip et extrais dojo_sample.elf.\n\nMission :\nInspecte les chaînes ASCII présentes dans le binaire (strings, xxd ou éditeur hexadécimal) pour distinguer le vrai flag du leurre.",
                'flag' => 'FLAG{elf_rodata_strings_extracted}',
                'indice' => 'Exécute strings dojo_sample.elf (ou ouvre en hex) et repère la ligne REAL_FLAG=...',
                'solution' => "1. strings dojo_sample.elf.\n2. Ignorer DECOY_KEY et lire REAL_FLAG=FLAG{elf_rodata_strings_extracted}.",
                'salle' => 'dojo',
                'typeObjet' => 'terminal',
                'posX' => 5,
                'posY' => 1,
                'prerequis' => null,
            ],
            [
                'slug' => 'labyrinthe-automate-etats',
                'titre' => 'Vérificateur Python réversible',
                'categorie' => 'Divers',
                'difficulte' => Difficulty::Moyen,
                'description' => 'Un script Python vérifie l\'entrée utilisateur octet par octet à l\'aide d\'opérations arithmétiques réversibles.',
                'enonce' => "Télécharge divers_license_check.zip et étudie verify.py.\n\nMission :\nInverse les opérations effectuées sur chaque octet de TARGET (soustraction modulo 256 puis XOR) pour reconstruire le flag exact accepté par check().",
                'flag' => 'FLAG{reverse_python_state_machine}',
                'indice' => 'Pour chaque indice i : step1 = (TARGET[i] - 42) & 0xFF, puis ch = chr(step1 ^ ((i * 7 + 19) & 0xFF)).',
                'solution' => "1. Exécuter l'inverse en Python : ''.join(chr(((t - 42) & 0xFF) ^ ((i * 7 + 19) & 0xFF)) for i, t in enumerate(TARGET)).\n2. Vérifier avec check() -> OK! -> FLAG{reverse_python_state_machine}.",
                'salle' => 'dojo',
                'typeObjet' => 'serveur',
                'posX' => 7,
                'posY' => 2,
                'prerequis' => null,
            ],
            [
                'slug' => 'logique-booleenne-circuit',
                'titre' => 'Système logique & Contraintes',
                'categorie' => 'Divers',
                'difficulte' => Difficulty::Moyen,
                'description' => 'Un système de contraintes arithmétiques et binaires encode chaque caractère du secret.',
                'enonce' => "Analyse divers_equations_system.txt.\n\nMission :\nRésous les équations pour chaque indice i afin de retrouver les codes ASCII du secret, puis reconstruis FLAG{<secret>}.",
                'flag' => 'FLAG{constraint_solver_equations}',
                'indice' => 'Chaque ligne donne directement (ord(s[i]) ^ 0x2A) == val : il suffit de calculer val ^ 0x2A et de vérifier la première équation.',
                'solution' => "1. Pour chaque ligne, s[i] = chr(xor_val ^ 0x2A) (et vérifier la contrainte d'addition).\n2. Envelopper avec FLAG{...} -> FLAG{constraint_solver_equations}.",
                'salle' => 'dojo',
                'typeObjet' => 'coffre',
                'posX' => 9,
                'posY' => 2,
                'prerequis' => null,
            ],
            [
                'slug' => 'bytecode-vm-personnalisee',
                'titre' => 'Désassemblage d\'une mini VM',
                'categorie' => 'Divers',
                'difficulte' => Difficulty::Difficile,
                'description' => 'Un programme bytecode pour une machine virtuelle à 4 opcodes valide un flag caractère par caractère.',
                'enonce' => "Télécharge divers_custom_vm.zip (vm_spec.txt + program.bin).\n\nMission :\nÉcris un désassembleur / solveur basé sur la spécification des opcodes (0x01 XOR, 0x02 ADD, 0x03 CMP, 0xFF HALT) pour retrouver le flag validé par program.bin.",
                'flag' => 'FLAG{custom_bytecode_vm_reversed}',
                'indice' => 'Chaque caractère correspond à un bloc de 6 octets : 01 <xor_k> 02 <add_k> 03 <expected>. Donc c = ((expected - add_k) & 0xFF) ^ xor_k.',
                'solution' => "1. Lire program.bin par blocs de 6 octets jusqu'à 0xFF.\n2. Inverser : chr(((expected - add_k) & 0xFF) ^ xor_k).\n3. Résultat : FLAG{custom_bytecode_vm_reversed}.",
                'salle' => 'dojo',
                'typeObjet' => 'porte',
                'posX' => 11,
                'posY' => 3,
                'prerequis' => 'labyrinthe-automate-etats',
            ],
            [
                'slug' => 'compression-et-arbre-checksum',
                'titre' => 'Reconstitution & Checksums CRC32',
                'categorie' => 'Divers',
                'difficulte' => Difficulty::Difficile,
                'description' => 'Un secret a été découpé en fragments mélangés indexés par un manifeste et protégés par CRC32.',
                'enonce' => "Télécharge divers_fragmented_vault.zip.\n\nMission :\nLis manifest.json, vérifie le CRC32 de chaque fichier frag_XX.txt, réordonne-les selon target_position croissant et concatène leur contenu.",
                'flag' => 'FLAG{checksum_fragments_reordered}',
                'indice' => 'Un court script Python utilisant json, zlib.crc32 et sorted(..., key=lambda x: x[\"target_position\"]) réassemble le flag instantanément.',
                'solution' => "1. Charger manifest.json, trier fragments par target_position.\n2. Vérifier zlib.crc32(contenu) == item['crc32'] pour chaque fichier.\n3. Concaténer -> FLAG{checksum_fragments_reordered}.",
                'salle' => 'dojo',
                'typeObjet' => 'coffre',
                'posX' => 13,
                'posY' => 3,
                'prerequis' => 'lecture-de-chaines-dump',
            ],
        ];
    }
}
