<?php

namespace App\Service\Ctf;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Fabrique les documents des épreuves de démonstration (archives, capture réseau,
 * image, fichiers chiffrés). Les fichiers sont écrits dans var/ctf-artifacts puis
 * copiés dans le stockage des documents par FichierService.
 */
final class ArtifactFactory
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/var/ctf-artifacts')]
        private readonly string $dossier,
    ) {
    }

    /** Construit tous les documents et renvoie leurs chemins, indexés par nom de fichier. */
    public function construire(): array
    {
        if (!is_dir($this->dossier) && !mkdir($this->dossier, 0775, true) && !is_dir($this->dossier)) {
            throw new \RuntimeException('Impossible de préparer le dossier des artéfacts CTF.');
        }

        $fichiers = [];

        // --- Sas de décontamination ---
        $fichiers['briefing.html'] = $this->ecrire('briefing.html', $this->briefing());
        $fichiers['code_acces.txt'] = $this->ecrire('code_acces.txt', $this->rot13(
            "Bien joué, recrue.\n\n"
            ."Le sas de décontamination ne s'ouvrira qu'avec le code suivant :\n"
            ."CyberDojo{r0t13_p0ur_d3but3r}\n\n"
            ."Garde-le pour toi : la prochaine porte demande deux facteurs.\n"
        ));
        $fichiers['scan_ports.txt'] = $this->ecrire('scan_ports.txt', $this->scanPorts());

        // --- Black Badge Final : Web ---
        $fichiers['site_login.zip'] = $this->zip('site_login.zip', [
            'login.php' => $this->loginSource(),
            'assets/style.css' => "body{background:#100c22;color:#d8cff5;font-family:monospace}\n",
            'README.txt' => "Archive du site de connexion. Version de développement, ne pas publier.\n",
        ]);
        $fichiers['site_vault.zip'] = $this->zip('site_vault.zip', [
            'robots.txt' => "User-agent: *\nDisallow: /admin/\nDisallow: /vault-b7e2/\n",
            'index.html' => "<!doctype html><html lang=\"fr\"><head><meta charset=\"utf-8\"><title>CyberDojo Lab</title></head><body><h1>Bienvenue</h1><p>Site de démonstration.</p></body></html>\n",
            'vault-b7e2/secret.html' => "<!doctype html><html lang=\"fr\"><head><meta charset=\"utf-8\"><title>Accès restreint</title></head><body>\n<h1>Zone technique</h1>\n<!-- note de maintenance : le jeton de secours est CyberDojo{r0b0ts_txt_n3_m3nt_p4s} -->\n<p>Cette page ne devrait pas être indexée.</p>\n</body></html>\n",
        ]);
        $fichiers['promo.html'] = $this->ecrire('promo.html', $this->promo());

        // --- Black Badge Final : Crypto ---
        $fichiers['message_cesar.txt'] = $this->ecrire('message_cesar.txt', $this->cesar(
            "Le soleil se couche sur la baie.\n"
            ."Un message a été intercepté sur le canal 7 :\n\n"
            ."CyberDojo{c3s4r_4_l4_pl4g3}\n\n"
            ."Le décalage utilisé est celui du nom de l'empereur. À toi de jouer.\n"
        ));
        $fichiers['colis.txt'] = $this->ecrire('colis.txt', $this->doubleEmballage(
            "Colis intercepté.\n"
            ."Le manifeste indique : CyberDojo{d0ubl3_3mb4ll4g3}\n"
            ."Deux couches d'encodage ont été appliquées, dans l'ordre hexadécimal puis Base64.\n"
        ));
        $plainXor = "Journal chiffré du technicien.\n\n"
            ."La clé est courte, mais répétée elle suffit.\n"
            ."Flag : CyberDojo{x0r_p0ur_l3s_d3but4nts}\n";
        $fichiers['chiffre.bin'] = $this->ecrire('chiffre.bin', $this->xor($plainXor, 'dojo'));
        $fichiers['indice_xor.txt'] = $this->ecrire('indice_xor.txt',
            "Fichier : chiffre.bin\n"
            ."Chiffrement : XOR octet par octet avec la clé ASCII \"dojo\", répétée autant que nécessaire.\n"
            ."Le résultat est du texte UTF-8 lisible une fois déchiffré.\n"
        );

        // --- Black Badge Final : Réseau ---
        $fichiers['capture_cafe.pcap'] = $this->ecrire('capture_cafe.pcap', $this->pcap());
        $fichiers['zone_dns.txt'] = $this->ecrire('zone_dns.txt', $this->zoneDns());

        // --- Black Badge Final : Système ---
        $fichiers['sauvegarde.zip'] = $this->zip('sauvegarde.zip', [
            'notes.txt' => "Sauvegarde du poste TECH-04.\nLes fichiers de cache sont normalement exclus.\n",
            'config.bak' => "; configuration réseau\ninterface=eth0\ndhcp=non\nadresse=10.10.4.12/24\n",
            '.flag_cache' => base64_encode('CyberDojo{f1ch13r_c4ch3_0ubl13}'),
        ]);
        $fichiers['badge.png'] = $this->ecrire('badge.png', $this->pngBadge());

        return $fichiers;
    }

    public function chemin(string $nom): string
    {
        return $this->dossier.'/'.$nom;
    }

    private function ecrire(string $nom, string $contenu): string
    {
        $chemin = $this->dossier.'/'.$nom;
        if (false === file_put_contents($chemin, $contenu)) {
            throw new \RuntimeException(\sprintf('Impossible d’écrire %s.', $nom));
        }

        return $chemin;
    }

    /** @param array<string, string> $entrees */
    private function zip(string $nom, array $entrees): string
    {
        $chemin = $this->dossier.'/'.$nom;
        @unlink($chemin);
        $zip = new \ZipArchive();
        if (true !== $zip->open($chemin, \ZipArchive::CREATE | \ZipArchive::OVERWRITE)) {
            throw new \RuntimeException(\sprintf('Impossible de créer l’archive %s.', $nom));
        }
        foreach ($entrees as $entree => $contenu) {
            $zip->addFromString($entree, $contenu);
        }
        $zip->close();

        return $chemin;
    }

    private function briefing(): string
    {
        return <<<'HTML'
<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><title>Briefing de recrue</title></head>
<body>
  <h1>Bienvenue au CyberDojo</h1>
  <p>Votre terminal est maintenant relié au réseau d'entraînement.</p>
  <p>Chaque épreuve vous demande d'analyser un document puis de soumettre un flag au format demandé par le terminal.</p>
  <!-- identifiant de recrue : CyberDojo{w3lc0m3_4g3nt} -->
  <p>Bonne chance, agent.</p>
</body>
</html>
HTML;
    }

    private function scanPorts(): string
    {
        return <<<'TXT'
# Scan réseau interne - sous-réseau 10.10.4.0/24
# nmap -sV -p- 10.10.4.12
Starting Nmap 7.94 ( https://nmap.org )
Nmap scan report for tech-04.cyberdojo.lab (10.10.4.12)
Host is up (0.0031s latency).
Not shown: 65532 closed tcp ports (reset)

PORT     STATE SERVICE  VERSION
22/tcp   open  ssh      OpenSSH 9.6 (protocole 2.0)
80/tcp   open  http     nginx 1.24.0
3306/tcp open  mysql    MariaDB 10.11.6

Service Info: OS: Linux
# Note du technicien : le compte de maintenance SSH utilise encore le mot de passe
# par défaut CyberDojo{p0rt_22_0uv3rt}. À changer avant la mise en production.
TXT;
    }

    private function loginSource(): string
    {
        $flag = 'CyberDojo{c00k13s_b4s364}';

        return "<?php\n"
            ."declare(strict_types=1);\n\n"
            ."// Page de connexion du portail agent.\n"
            ."// TODO(tech-04) : retirer le cookie de debug avant la production.\n"
            ."\$debugCookie = '".base64_encode($flag)."';\n\n"
            ."if (isset(\$_COOKIE['cd_debug'])) {\n"
            ."    setcookie('cd_debug', \$debugCookie, ['httponly' => false, 'samesite' => 'Lax']);\n"
            ."}\n\n"
            ."?>\n"
            ."<!doctype html>\n"
            ."<html lang=\"fr\"><head><meta charset=\"utf-8\"><title>Connexion agent</title></head>\n"
            ."<body><h1>Portail agent</h1>\n"
            ."<form method=\"post\"><input name=\"email\" placeholder=\"E-mail\"><input name=\"password\" type=\"password\" placeholder=\"Mot de passe\"><button>Entrer</button></form>\n"
            ."</body></html>\n";
    }

    private function promo(): string
    {
        return <<<'HTML'
<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><title>Offre spéciale</title></head>
<body>
  <h1>Code promotionnel</h1>
  <p>Saisissez le code reçu par e-mail pour obtenir un badge gratuit.</p>
  <input id="code" placeholder="CODE">
  <button onclick="verifier()">Vérifier</button>
  <p id="resultat"></p>
  <script>
    // La vérification est faite dans le navigateur : le code est donc visible ici.
    const ADMIN_CODE = "CyberDojo{cl13nt_s1d3_4cc3ss}";
    function verifier() {
      const saisi = document.getElementById('code').value.trim();
      document.getElementById('resultat').textContent =
        saisi === ADMIN_CODE ? 'Code valide, badge débloqué.' : 'Code invalide.';
    }
  </script>
</body>
</html>
HTML;
    }

    private function cesar(string $texte): string
    {
        $sortie = '';
        $longueur = mb_strlen($texte);
        for ($i = 0; $i < $longueur; ++$i) {
            $c = mb_substr($texte, $i, 1);
            if (preg_match('/[a-z]/', $c)) {
                $sortie .= \chr((\ord($c) - 97 + 7) % 26 + 97);
            } elseif (preg_match('/[A-Z]/', $c)) {
                $sortie .= \chr((\ord($c) - 65 + 7) % 26 + 65);
            } else {
                $sortie .= $c;
            }
        }

        return $sortie;
    }

    private function rot13(string $texte): string
    {
        return str_rot13($texte);
    }

    private function doubleEmballage(string $clair): string
    {
        return base64_encode(bin2hex($clair));
    }

    private function xor(string $clair, string $cle): string
    {
        $sortie = '';
        $longueurCle = \strlen($cle);
        for ($i = 0, $n = \strlen($clair); $i < $n; ++$i) {
            $sortie .= $clair[$i] ^ $cle[$i % $longueurCle];
        }

        return $sortie;
    }

    private function zoneDns(): string
    {
        return <<<'TXT'
; Zone DNS du laboratoire cyberdojo.lab
$ORIGIN cyberdojo.lab.
$TTL 3600
@       IN  SOA ns1.cyberdojo.lab. admin.cyberdojo.lab. (
                        2026112801 ; serial
                        3600       ; refresh
                        900        ; retry
                        604800     ; expire
                        300 )      ; minimum

@       IN  NS  ns1.cyberdojo.lab.
ns1     IN  A   10.10.0.53
www     IN  A   10.10.0.80
flag    IN  TXT "CyberDojo{" "dns_txt_" "p4rt13l}"
decoy   IN  TXT "CyberDojo{p4s_l3_b0n_r3c0rd}"
TXT;
    }

    /** Capture pcap minimale contenant une requête HTTP en clair. */
    private function pcap(): string
    {
        $charge = "GET /api/session?token=CyberDojo{http_3n_cl41r}&agent=raven HTTP/1.1\r\n"
            ."Host: cafe.cyberdojo.lab\r\n"
            ."User-Agent: curl/8.4.0\r\n"
            ."Accept: */*\r\n"
            ."\r\n";

        $src = inet_pton('10.0.0.42');
        $dst = inet_pton('10.0.0.1');

        $tcp = pack('nnNN', 49152, 80, 1, 1)
            ."\x50\x18".pack('n', 64240)
            ."\x00\x00\x00\x00";
        $tcp .= $charge;

        $pseudo = $src.$dst."\x00\x06".pack('n', \strlen($tcp));
        $sommeTcp = $this->sommeControle($pseudo.$tcp);
        $tcp = substr_replace($tcp, pack('n', $sommeTcp), 16, 2);

        $ip = "\x45\x00".pack('n', 20 + \strlen($tcp))
            .pack('n', 0x1a2b).pack('n', 0x4000)
            ."\x40\x06\x00\x00".$src.$dst;
        $sommeIp = $this->sommeControle($ip);
        $ip = substr_replace($ip, pack('n', $sommeIp), 10, 2);

        $ethernet = hex2bin('001122334455').hex2bin('66778899aabb')."\x08\x00";
        $paquet = $ethernet.$ip.$tcp;

        $enteteGlobal = pack('VvvVVVV', 0xa1b2c3d4, 2, 4, 0, 0, 65535, 1);
        $entetePaquet = pack('VVVV', time(), 0, \strlen($paquet), \strlen($paquet));

        return $enteteGlobal.$entetePaquet.$paquet;
    }

    private function sommeControle(string $donnees): int
    {
        if (1 === \strlen($donnees) % 2) {
            $donnees .= "\x00";
        }
        $somme = 0;
        foreach (str_split($donnees, 2) as $paire) {
            $somme += unpack('n', $paire)[1];
        }
        while ($somme >> 16) {
            $somme = ($somme & 0xffff) + ($somme >> 16);
        }

        return ~$somme & 0xffff;
    }

    /** PNG 96×96 avec le flag dans un bloc de métadonnées tEXt. */
    private function pngBadge(): string
    {
        $largeur = 96;
        $hauteur = 96;
        $brut = '';
        for ($y = 0; $y < $hauteur; ++$y) {
            $brut .= "\x00";
            for ($x = 0; $x < $largeur; ++$x) {
                $brut .= \chr(20 + (int) (($x / $largeur) * 50))
                    .\chr(10 + (int) (($y / $hauteur) * 35))
                    .\chr(60 + (int) ((1 - $x / $largeur) * 90));
            }
        }

        $png = "\x89PNG\r\n\x1a\n";
        $png .= $this->chunkPng('IHDR', pack('NNCCCCC', $largeur, $hauteur, 8, 2, 0, 0, 0));
        $png .= $this->chunkPng('tEXt', "Comment\x00Badge TECH-04 — impression interne. Code de secours : CyberDojo{m3t4d4t4s_png}");
        $png .= $this->chunkPng('IDAT', gzcompress($brut, 9));
        $png .= $this->chunkPng('IEND', '');

        return $png;
    }

    private function chunkPng(string $type, string $donnees): string
    {
        return pack('N', \strlen($donnees)).$type.$donnees.pack('N', crc32($type.$donnees));
    }
}
