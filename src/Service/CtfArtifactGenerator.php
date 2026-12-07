<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Génère de manière déterministe et autonome les artefacts pratiques (ZIP, PNG, PCAP, logs,
 * données chiffrées) pour les 42 challenges CTF du Module B.
 */
final class CtfArtifactGenerator
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    private const MORSE_MAP = [
        'A' => '.-', 'B' => '-...', 'C' => '-.-.', 'D' => '-..', 'E' => '.',
        'F' => '..-.', 'G' => '--.', 'H' => '....', 'I' => '..', 'J' => '.---',
        'K' => '-.-', 'L' => '.-..', 'M' => '--', 'N' => '-.', 'O' => '---',
        'P' => '.--.', 'Q' => '--.-', 'R' => '.-.', 'S' => '...', 'T' => '-',
        'U' => '..-', 'V' => '...-', 'W' => '.--', 'X' => '-..-', 'Y' => '-.--',
        'Z' => '--..', '0' => '-----', '1' => '.----', '2' => '..---', '3' => '...--',
        '4' => '....-', '5' => '.....', '6' => '-....', '7' => '--...', '8' => '---..',
        '9' => '----.', '_' => '..--.-', '{' => '-.--.', '}' => '-.--.-', '-' => '-....-',
    ];

    /** @return array{0: string, 1: string} [contents, originalFilename] */
    public function generateFor(string $slug, string $flag): array
    {
        return match ($slug) {
            // === WEB ===
            'robots-et-commentaires' => [
                $this->makeZip([
                    'robots.txt' => "User-agent: *\nDisallow: /admin-portal/\nDisallow: /backup/notes_admin.txt\nAllow: /public/\n",
                    'index.html' => "<!DOCTYPE html>\n<html lang=\"fr\">\n<head><meta charset=\"utf-8\"><title>Intranet Dojo</title></head>\n<body>\n<h1>Portail CyberDojo</h1>\n<!-- TODO: retirer /backup/notes_admin.txt avant la mise en production -->\n<p>Accès réservé aux membres autorisés.</p>\n</body>\n</html>\n",
                    'backup/notes_admin.txt' => "# Notes de maintenance - Ne pas exposer\n# Jeton d'audit encodé en Base64 :\naudit_token=" . base64_encode($flag) . "\n",
                ]),
                'web_audit_portail.zip',
            ],
            'cookie-de-session-facile' => [
                $this->buildWebCookieAudit($flag),
                'web_session_audit.txt',
            ],
            'jwt-algorithme-none' => [
                $this->buildWebJwtCapture($flag),
                'web_jwt_capture.txt',
            ],
            'sqli-journal-requetes' => [
                $this->buildWebSqliLogs($flag),
                'web_sqli_logs.txt',
            ],
            'idor-et-fuite-graphql' => [
                $this->buildWebIdorZip($flag),
                'web_api_export.zip',
            ],
            'path-traversal-et-ssti' => [
                $this->buildWebTraversalZip($flag),
                'web_traversal_bundle.zip',
            ],

            // === CRYPTO ===
            'cesar-dans-le-dojo' => [
                "=== INTERCEPTION CANAL RADIO DOJO ===\n"
                . "Algorithme détecté : décalage mono-alphabétique (César)\n\n"
                . $this->caesar("URGENT: VERIFICATION INTEGRITE VALIDE. CODE SECRET = {$flag}\n", 17),
                'crypto_cesar.txt',
            ],
            'couches-encodage-multiples' => [
                "=== MESSAGE MULTICOUCHE ===\n"
                . "Empilement d'encodages standards (Hex / Base32 / Base64 / inversion) :\n\n"
                . strrev(base64_encode($this->base32Encode(bin2hex($flag)))) . "\n",
                'crypto_layers.txt',
            ],
            'xor-cle-repetee' => [
                $this->buildCryptoXor($flag),
                'crypto_xor_hex.txt',
            ],
            'hash-sha256-sale-faible' => [
                $this->buildCryptoWeakPinHash($flag),
                'crypto_hash_dump.txt',
            ],
            'aes-ecb-penguin-bloc' => [
                $this->buildCryptoAesTimestamp($flag),
                'crypto_aes_audit.txt',
            ],
            'rsa-petit-exposant' => [
                $this->buildCryptoRsaFermat($flag),
                'crypto_rsa_params.txt',
            ],

            // === FORENSICS ===
            'metadonnees-image-png' => [
                $this->makePng(64, 64, static fn (int $x, int $y): array => [($x * 4) % 256, ($y * 4) % 256, 180], [
                    'Title' => 'CyberDojo Access Badge',
                    'Author' => 'sensei@cyberdojo.local',
                    'Comment' => 'b64:' . base64_encode('Validation metadata OK -> ' . $flag),
                ]),
                'forensic_badge_suspect.png',
            ],
            'journal-web-exfiltration' => [
                $this->buildForensicApacheLogs($flag),
                'forensic_apache_logs.txt',
            ],
            'steganographie-lsb-image' => [
                $this->buildForensicLsbPng($flag),
                'forensic_lsb_dojo.png',
            ],
            'archive-zip-polyglotte' => [
                $this->buildForensicPolyglotPng($flag),
                'forensic_polyglot.png',
            ],
            'dump-memoire-processus' => [
                $this->buildForensicMemdumpZip($flag),
                'forensic_memdump.zip',
            ],
            'timeline-corrompue-forensic' => [
                $this->buildForensicCorruptedPngZip($flag),
                'forensic_incident_case.zip',
            ],

            // === RESEAU ===
            'requete-http-en-clair' => [
                $this->buildReseauHttpBasicZip($flag),
                'reseau_http_basic.zip',
            ],
            'exfiltration-dns-tunnel' => [
                $this->buildReseauDnsExfilZip($flag),
                'reseau_dns_exfil.zip',
            ],
            'scan-nmap-et-bannieres' => [
                $this->buildReseauPortscanZip($flag),
                'reseau_portscan.zip',
            ],
            'anomalie-arp-spoofing' => [
                $this->buildReseauArpZip($flag),
                'reseau_arp_mitm.zip',
            ],
            'flux-tcp-fragmente-icmp' => [
                $this->buildReseauIcmpZip($flag),
                'reseau_icmp_covert.zip',
            ],
            'reconstruction-session-multi-protocoles' => [
                $this->buildReseauFtpZip($flag),
                'reseau_ftp_session.zip',
            ],

            // === OSINT ===
            'empreinte-depot-public' => [
                $this->buildOsintGitHistory($flag),
                'osint_git_history.txt',
            ],
            'investigation-pseudonyme-profils' => [
                $this->buildOsintProfilesZip($flag),
                'osint_profils_archive.zip',
            ],
            'zone-dns-et-certificats' => [
                $this->buildOsintDnsCt($flag),
                'osint_dns_ct_dump.txt',
            ],
            'geolocalisation-indices-exif' => [
                $this->buildOsintPhotoZip($flag),
                'osint_photo_enquete.zip',
            ],
            'fuite-fournisseur-supply-chain' => [
                $this->buildOsintSupplyChainZip($flag),
                'osint_supply_chain_dossier.zip',
            ],
            'chronologie-acteur-multi-sources' => [
                $this->buildOsintTimelineZip($flag),
                'osint_timeline_pack.zip',
            ],

            // === SYSTEME ===
            'permissions-linux-suid' => [
                $this->buildSysLinuxEnum($flag),
                'sys_linux_enum.txt',
            ],
            'journal-powershell-windows' => [
                $this->buildSysPowershellEvent($flag),
                'sys_win_ps_event4104.txt',
            ],
            'sudoers-et-variables-env' => [
                $this->buildSysSudoersZip($flag),
                'sys_sudoers_audit.zip',
            ],
            'evenements-securite-windows-ad' => [
                $this->buildSysWindowsEvents($flag),
                'sys_windows_security_events.txt',
            ],
            'conteneur-docker-socket-echappement' => [
                $this->buildSysDockerZip($flag),
                'sys_docker_audit.zip',
            ],
            'registre-windows-persistence' => [
                $this->buildSysRegistryZip($flag),
                'sys_registry_triage.zip',
            ],

            // === DIVERS ===
            'code-morse-et-binaire' => [
                $this->buildDiversBinaryMorse($flag),
                'divers_signal_binaire.txt',
            ],
            'lecture-de-chaines-dump' => [
                $this->buildDiversElfZip($flag),
                'divers_elf_sample.zip',
            ],
            'labyrinthe-automate-etats' => [
                $this->buildDiversStateMachineZip($flag),
                'divers_license_check.zip',
            ],
            'logique-booleenne-circuit' => [
                $this->buildDiversEquations($flag),
                'divers_equations_system.txt',
            ],
            'bytecode-vm-personnalisee' => [
                $this->buildDiversVmZip($flag),
                'divers_custom_vm.zip',
            ],
            'compression-et-arbre-checksum' => [
                $this->buildDiversFragmentedVaultZip($flag),
                'divers_fragmented_vault.zip',
            ],

            default => throw new \InvalidArgumentException('Slug artefact inconnu : ' . $slug),
        };
    }

    private function buildWebCookieAudit(string $flag): string
    {
        $cookie = rtrim(strtr(base64_encode(json_encode([
            'user' => 'disciple',
            'role' => 'guest',
            'debug_note' => 'admin_secret=' . str_rot13($flag),
        ], JSON_THROW_ON_ERROR)), '+/', '-_'), '=');

        return "=== TRACE HTTP CAPTUREE ===\n"
            . "GET /api/profile HTTP/1.1\n"
            . "Host: intranet.cyberdojo.local\n"
            . "Cookie: dojo_session={$cookie}\n\n"
            . "=== CODE SOURCE EXTRAIT (auth.php) ===\n"
            . "\$data = json_decode(base64_decode(strtr(\$_COOKIE['dojo_session'], '-_', '+/')), true);\n"
            . "// Note dev : le champ debug_note contient un secret en ROT13 à retirer !\n";
    }

    private function buildWebJwtCapture(string $flag): string
    {
        $secret = 'dojo-secret-99';
        $jwt = $this->jwtHs256([
            'sub' => '42',
            'username' => 'guest',
            'role' => 'user',
            'iat' => 1763942400,
        ], $secret);

        $vaultHex = bin2hex($this->xorBytes($flag, $secret));

        return "=== CAPTURE AUTH API ===\n"
            . "Authorization: Bearer {$jwt}\n\n"
            . "=== VAULT PAYLOAD (XOR avec le secret HMAC du JWT, encodé en hex) ===\n"
            . "vault_hex={$vaultHex}\n\n"
            . "=== EXTRAIT DICTIONNAIRE INTERNE ===\n"
            . "password\nadmin123\ncyberdojo\ndojo-secret-99\nletmein\nqwerty2026\n";
    }

    private function buildWebSqliLogs(string $flag): string
    {
        $lines = [
            "=== LOGS D'ACCÈS APPLICATIFS (/search?q=...) ===",
            "Code 200 = condition SQL vraie | Code 404 = condition SQL fausse",
            "",
        ];
        $len = strlen($flag);
        for ($pos = 1; $pos <= $len; ++$pos) {
            $target = ord($flag[$pos - 1]);
            $lo = 32;
            $hi = 126;
            while ($lo < $hi) {
                $mid = intdiv($lo + $hi, 2);
                $isGreater = $target > $mid;
                $status = $isGreater ? 200 : 404;
                $size = $isGreater ? 1420 : 318;
                $payload = urlencode("' AND ASCII(SUBSTR((SELECT flag FROM secrets),{$pos},1))>{$mid}-- ");
                $lines[] = sprintf(
                    '10.10.4.21 - - [24/Nov/2026:14:%02d:%02d +0000] "GET /search?q=%s HTTP/1.1" %d %d',
                    intdiv($pos, 60),
                    $pos % 60,
                    $payload,
                    $status,
                    $size,
                );
                if ($isGreater) {
                    $lo = $mid + 1;
                } else {
                    $hi = $mid;
                }
            }
        }

        return implode("\n", $lines) . "\n";
    }

    private function buildWebIdorZip(string $flag): string
    {
        $encodeId = static fn (int $id): string => base64_encode('INV:' . $id . ':CHK:' . (($id * 7 + 13) % 97));
        $key = 'INV:0:CHK:13';
        $encrypted = base64_encode($this->xorBytes($flag, $key));

        $trace = json_encode([
            'requests' => [
                ['endpoint' => '/api/v1/invoices?token=' . $encodeId(101), 'status' => 200, 'owner' => 'kenji'],
                ['endpoint' => '/api/v1/invoices?token=' . $encodeId(102), 'status' => 200, 'owner' => 'hana'],
                ['endpoint' => '/api/v1/invoices?token=' . $encodeId(0), 'status' => 200, 'owner' => 'admin', 'note' => 'XOR key = raw decoded token of id 0'],
            ],
        ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);

        return $this->makeZip([
            'api_trace.json' => $trace . "\n",
            'token_schema.txt' => "Format du token : Base64('INV:<id>:CHK:<(id*7+13)%97>')\nLe champ vault_admin.enc est chiffré par XOR avec le token décodé du compte admin (id=0).\n",
            'vault_admin.enc' => $encrypted . "\n",
        ]);
    }

    private function buildWebTraversalZip(string $flag): string
    {
        $appSecret = 'd0j0_lf1_s3cr3t_2026!';
        $key = substr(hash('sha256', $appSecret, true), 0, 16);
        $iv = '1234567890abcdef';
        $cipher = $this->aes128Cbc($flag, $key, $iv);

        return $this->makeZip([
            'nginx_access.log' => "192.168.50.12 - - [24/Nov/2026:16:02:11 +0000] \"GET /download?file=..%2f..%2f..%2fapp%2f.env.local HTTP/1.1\" 200 184\n"
                . "192.168.50.12 - - [24/Nov/2026:16:02:19 +0000] \"GET /download?file=..%2f..%2fvar%2fsecrets%2farchive.enc HTTP/1.1\" 200 120\n",
            'leaked_env.txt' => "APP_ENV=prod\nAPP_SECRET={$appSecret}\nCRYPTO_SPEC=AES-128-CBC, key=first 16 raw bytes of sha256(APP_SECRET), iv={$iv}\n",
            'archive.enc.txt' => $cipher . "\n",
        ]);
    }

    private function buildCryptoXor(string $flag): string
    {
        $key = 'K3yD0';
        $plaintext = "RAPPORT INTERNE CYBERDOJO: L'analyse cryptographique confirme la validation du module. Secret extrait: {$flag}. Fin de transmission.";
        $cipherHex = bin2hex($this->xorBytes($plaintext, $key));

        return "=== MESSAGE CHIFFRÉ PAR XOR (CLÉ RÉPÉTÉE DE 5 OCTETS) ===\n"
            . "Format : hexadécimal\n"
            . "Indice structurel : le texte commence par 'RAPPORT INTERNE' et contient 'FLAG{'.\n\n"
            . $cipherHex . "\n";
    }

    private function buildCryptoWeakPinHash(string $flag): string
    {
        $salt = 'cyberdojo_salt_v1_';
        $pin = '7394';
        $hash = hash('sha256', $salt . $pin);
        $cipherHex = bin2hex($this->xorBytes($flag, $pin));

        return "=== DUMP AUTHENTIFICATION PIN ===\n"
            . "Algorithme : sha256(salt + pin), avec pin = 4 chiffres ('0000' à '9999')\n"
            . "salt={$salt}\n"
            . "target_hash={$hash}\n"
            . "encrypted_flag_hex={$cipherHex}  # XOR répété avec la chaîne du PIN à 4 chiffres\n";
    }

    private function buildCryptoAesTimestamp(string $flag): string
    {
        $baseTs = 1763990000;
        $realTs = $baseTs + 347;
        $key = substr(hash('sha256', 'dojo-' . $realTs, true), 0, 16);
        $iv = substr(hash('md5', 'iv-' . $realTs, true), 0, 16);
        $cipher = $this->aes128Cbc("VALIDATED:" . $flag, $key, $iv);

        return "=== AUDIT CHIFFREMENT AES-128-CBC ===\n"
            . "Fenêtre temporelle observée dans les logs : [{$baseTs}, " . ($baseTs + 600) . "]\n"
            . "Dérivation PHP/Python :\n"
            . "  key = first 16 raw bytes of sha256('dojo-' + str(ts))\n"
            . "  iv  = first 16 raw bytes of md5('iv-' + str(ts))\n"
            . "Le texte clair commence par 'VALIDATED:FLAG{'.\n\n"
            . "ciphertext_b64={$cipher}\n";
    }

    private function buildCryptoRsaFermat(string $flag): string
    {
        // Deux grands nombres premiers proches (64 bits chacun -> n ~ 128 bits, |p - q| petit -> Fermat instantané)
        // Vérifiés premiers et proches :
        $p = '18446744073709551557';
        $q = '18446744073709551533';
        $n = bcmul($p, $q);
        $e = '65537';
        $m = $this->asciiToDec($flag);
        $c = bcpowmod($m, $e, $n);

        return "=== PARAMÈTRES RSA CAPTÉS ===\n"
            . "Note d'audit : les deux facteurs premiers p et q sont très proches (factorisation de Fermat).\n"
            . "Message m encodé en entier big-endian depuis les octets ASCII du flag.\n\n"
            . "n={$n}\n"
            . "e={$e}\n"
            . "c={$c}\n";
    }

    private function buildForensicApacheLogs(string $flag): string
    {
        $lines = [];
        $paths = ['/index.html', '/assets/app.css', '/scoreboard', '/favicon.ico', '/robots.txt'];
        for ($i = 0; $i < 45; ++$i) {
            $lines[] = sprintf(
                '10.0.2.%d - - [24/Nov/2026:10:%02d:%02d +0000] "GET %s HTTP/1.1" 200 %d "-" "Mozilla/5.0"',
                10 + ($i % 15),
                intdiv($i, 60),
                $i % 60,
                $paths[$i % count($paths)],
                400 + ($i * 13),
            );
        }

        $chunks = str_split(bin2hex($flag), 8);
        foreach ($chunks as $idx => $hexChunk) {
            $lines[] = sprintf(
                '192.168.99.77 - - [24/Nov/2026:10:05:%02d +0000] "GET /health?seq=%02d&d=%s HTTP/1.1" 200 42 "-" "ExfilAgent/1.0"',
                $idx + 1,
                $idx,
                $hexChunk,
            );
        }

        for ($i = 45; $i < 70; ++$i) {
            $lines[] = sprintf(
                '10.0.2.%d - - [24/Nov/2026:10:07:%02d +0000] "GET %s HTTP/1.1" 200 %d "-" "Mozilla/5.0"',
                20 + ($i % 10),
                $i % 60,
                $paths[$i % count($paths)],
                512 + $i,
            );
        }

        return implode("\n", $lines) . "\n";
    }

    private function buildForensicLsbPng(string $flag): string
    {
        $payload = $flag . "\0";
        $bits = '';
        for ($i = 0, $n = strlen($payload); $i < $n; ++$i) {
            $bits .= str_pad(decbin(ord($payload[$i])), 8, '0', STR_PAD_LEFT);
        }

        $width = 320;
        $height = 40;
        $bitLen = strlen($bits);

        return $this->makePng($width, $height, static function (int $x, int $y) use ($width, $bits, $bitLen): array {
            $idx = $y * $width + $x;
            $r = (($x * 3 + $y * 5) & 0xFE);
            if ($idx < $bitLen) {
                $r |= (int) $bits[$idx];
            }

            return [$r, 40 + ($y % 80), 90 + ($x % 120)];
        }, ['Description' => 'LSB encoded in Red channel (MSB-first per byte, null-terminated)']);
    }

    private function buildForensicPolyglotPng(string $flag): string
    {
        $png = $this->makePng(48, 48, static fn (int $x, int $y): array => [20, ($x * 5) % 256, ($y * 5) % 256], [
            'Comment' => 'Nothing hidden in pixels, look past IEND.',
        ]);
        $zip = $this->makeZip([
            'secret_note.txt' => "Archive dissimulée après le marqueur PNG IEND.\nFlag : {$flag}\n",
        ]);

        return $png . $zip;
    }

    private function buildForensicMemdumpZip(string $flag): string
    {
        $sessionKey = 'MEM_KEY_9F4A';
        $encHex = bin2hex($this->xorBytes($flag, $sessionKey));

        $dump = "0x00401000  [HEAP_ALLOC] proc=dojo_agent.exe pid=4128\n"
            . "0x00401040  ENV_PATH=/usr/local/bin:/usr/bin\n"
            . "0x00401080  CONFIG_JSON={\"mode\":\"lab\",\"tls\":true}\n"
            . "0x00401120  FAKE_FLAG=FLAG{not_this_decoy_in_memory}\n"
            . "0x00402000  [KEY_RING_SLOT_0] session_xor_key={$sessionKey}\n"
            . "0x00403010  [SEALED_BUFFER_HEX] {$encHex}\n"
            . "0x00403100  [END_OF_REGION]\n";

        return $this->makeZip([
            'process_mem.txt' => $dump,
            'README.txt' => "Extrait de mémoire brute du processus dojo_agent.exe.\nRetrouve la vraie clé de session et déchiffre le SEALED_BUFFER_HEX (XOR).\n",
        ]);
    }

    private function buildForensicCorruptedPngZip(string $flag): string
    {
        $png = $this->makePng(64, 64, static fn (int $x, int $y): array => [0, 200, ($x + $y) % 256], [
            'Recovered-Flag' => $flag,
        ]);
        // Corrompt les 4 premiers octets de signature PNG (\x89PNG -> \x00\x00\x00\x00)
        $corrupted = "\x00\x00\x00\x00" . substr($png, 4);

        return $this->makeZip([
            'evidence.bin' => $corrupted,
            'manifest.json' => json_encode([
                'case_id' => 'INC-2026-11',
                'original_filename' => 'evidence.png',
                'note' => 'Les 4 premiers octets magiques PNG ont été mis à zéro. Répare-les puis inspecte les chunks PNG.',
                'sha256_original' => hash('sha256', $png),
            ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . "\n",
        ]);
    }

    private function buildReseauHttpBasicZip(string $flag): string
    {
        $creds = base64_encode('analyst:' . $flag);
        $httpReq = "GET /admin/export HTTP/1.1\r\n"
            . "Host: portal.dojo.local\r\n"
            . "Authorization: Basic {$creds}\r\n"
            . "User-Agent: curl/8.5.0\r\n\r\n";

        $pcap = $this->makePcap([
            $this->ipv4TcpPacket('192.168.10.50', '192.168.10.10', 51432, 80, $httpReq),
        ]);

        return $this->makeZip(['http_basic.pcap' => $pcap]);
    }

    private function buildReseauDnsExfilZip(string $flag): string
    {
        $frames = [];
        $frames[] = $this->ipv4UdpPacket('10.10.1.25', '10.10.1.2', 49100, 53, $this->dnsQueryPayload('www.cyberdojo.local'));
        $chunks = str_split(bin2hex($flag), 12);
        foreach ($chunks as $idx => $hex) {
            $domain = sprintf('%02d-%s.exfil.dojo.local', $idx, $hex);
            $frames[] = $this->ipv4UdpPacket('10.10.1.25', '10.10.1.2', 49101 + $idx, 53, $this->dnsQueryPayload($domain), 1763950000 + $idx);
        }
        $frames[] = $this->ipv4UdpPacket('10.10.1.25', '10.10.1.2', 49199, 53, $this->dnsQueryPayload('status.cyberdojo.local'), 1763950050);

        return $this->makeZip(['dns_tunnel.pcap' => $this->makePcap($frames)]);
    }

    private function buildReseauPortscanZip(string $flag): string
    {
        $banner = "220-CyberDojo Hidden Service\r\n220-Token: " . base64_encode($flag) . "\r\n";
        $frames = [
            $this->ipv4TcpPacket('10.20.0.99', '10.20.0.5', 40001, 22, '', 1763960000, 0x02),
            $this->ipv4TcpPacket('10.20.0.5', '10.20.0.99', 22, 40001, '', 1763960001, 0x14),
            $this->ipv4TcpPacket('10.20.0.99', '10.20.0.5', 40002, 80, '', 1763960002, 0x02),
            $this->ipv4TcpPacket('10.20.0.5', '10.20.0.99', 80, 40002, '', 1763960003, 0x14),
            $this->ipv4TcpPacket('10.20.0.99', '10.20.0.5', 40003, 8443, '', 1763960004, 0x02),
            $this->ipv4TcpPacket('10.20.0.5', '10.20.0.99', 8443, 40003, '', 1763960005, 0x12),
            $this->ipv4TcpPacket('10.20.0.5', '10.20.0.99', 8443, 40003, $banner, 1763960006, 0x18),
        ];

        return $this->makeZip(['scan_capture.pcap' => $this->makePcap($frames)]);
    }

    private function buildReseauArpZip(string $flag): string
    {
        $legitMac = hex2bin('001122334455');
        $rogueMac = hex2bin('deadbeef1337');
        $victimMac = hex2bin('aabbccddeeff');

        $frames = [
            $this->arpPacket(2, $legitMac, '192.168.10.1', $victimMac, '192.168.10.42', 1763970000),
            $this->arpPacket(2, $rogueMac, '192.168.10.1', $victimMac, '192.168.10.42', 1763970005),
            $this->ipv4UdpPacket(
                '192.168.10.42',
                '192.168.10.1',
                50500,
                9000,
                "SPOOFED_GATEWAY_TRAFFIC|mac=de:ad:be:ef:13:37|flag={$flag}",
                1763970006,
                $victimMac,
                $rogueMac,
            ),
        ];

        return $this->makeZip(['arp_incident.pcap' => $this->makePcap($frames)]);
    }

    private function buildReseauIcmpZip(string $flag): string
    {
        $key = 'ICMP_KEY_77';
        $cipher = $this->xorBytes($flag, $key);
        $chunks = str_split($cipher, 6);

        $frames = [
            $this->ipv4TcpPacket('172.16.5.10', '172.16.5.20', 55100, 8080, "GET /hint?k={$key} HTTP/1.1\r\nHost: lab.local\r\n\r\n", 1763980000),
        ];

        // Insérer dans un ordre mélangé avec numéro de séquence explicite
        $indices = array_keys($chunks);
        $orderedOut = array_reverse($indices);
        foreach ($orderedOut as $step => $seqIdx) {
            $payload = sprintf('SEQ=%02d|', $seqIdx) . bin2hex($chunks[$seqIdx]);
            $frames[] = $this->ipv4IcmpPacket('172.16.5.10', '172.16.5.99', $seqIdx + 1, $payload, 1763980010 + $step);
        }

        return $this->makeZip(['covert_icmp.pcap' => $this->makePcap($frames)]);
    }

    private function buildReseauFtpZip(string $flag): string
    {
        $ftpPass = 'S3ns3iFtp!2026';
        $encPayload = base64_encode($this->xorBytes($flag, $ftpPass));

        $frames = [
            $this->ipv4TcpPacket('10.50.0.15', '10.50.0.10', 44120, 21, "USER backup_bot\r\n", 1763985000),
            $this->ipv4TcpPacket('10.50.0.10', '10.50.0.15', 21, 44120, "331 Please specify the password.\r\n", 1763985001),
            $this->ipv4TcpPacket('10.50.0.15', '10.50.0.10', 44120, 21, "PASS {$ftpPass}\r\n", 1763985002),
            $this->ipv4TcpPacket('10.50.0.10', '10.50.0.15', 21, 44120, "230 Login successful.\r\n", 1763985003),
            $this->ipv4TcpPacket('10.50.0.15', '10.50.0.10', 44120, 21, "RETR secret.enc\r\n", 1763985004),
            $this->ipv4TcpPacket('10.50.0.10', '10.50.0.15', 20020, 44121, "XOR_B64_WITH_FTP_PASS:{$encPayload}\r\n", 1763985005),
        ];

        return $this->makeZip(['ftp_transfer.pcap' => $this->makePcap($frames)]);
    }

    private function buildOsintGitHistory(string $flag): string
    {
        $b64 = base64_encode($flag);

        return "commit 9f2a1d8c3e4b5a6f7c8d9e0a1b2c3d4e5f6a7b8c\n"
            . "Author: dev-junior <junior@cyberdojo.invalid>\n"
            . "Date:   Tue Nov 24 11:42:10 2026 +0100\n\n"
            . "    Suppression du secret temporaire\n\n"
            . "diff --git a/config/deploy.env b/config/deploy.env\n"
            . "-DEPLOY_TOKEN_B64={$b64}\n"
            . "+DEPLOY_TOKEN_B64=REDACTED\n\n"
            . "commit 4a11c0de8812f3a4b5c6d7e8f90123456789abcd\n"
            . "Author: dev-junior <junior@cyberdojo.invalid>\n"
            . "Date:   Tue Nov 24 11:39:02 2026 +0100\n\n"
            . "    Initial deploy config\n";
    }

    private function buildOsintProfilesZip(string $flag): string
    {
        return $this->makeZip([
            'whois_domain.txt' => "Domain Name: DOJO-LABS-2026.INVALID\nRegistrant Name: Shadow Ronin\nRegistrant Handle: ronin_sec_99\n",
            'forum_post.txt' => "Posté par ronin_sec_99 (UTC+1) :\n« J'ai migré mes notes techniques vers mon nouveau miroir sous le pseudonyme kuro_kitsune42. »\n",
            'pastebin_kuro_kitsune42.txt' => "Auteur : kuro_kitsune42\nNote archivée : Validation du challenge OSINT -> " . $flag . "\n",
        ]);
    }

    private function buildOsintDnsCt(string $flag): string
    {
        $encoded = $this->base32Encode($flag);

        return "=== CERTIFICATE TRANSPARENCY LOGS (CT) ===\n"
            . "2026-11-10  *.cyberdojo-corp.invalid\n"
            . "2026-11-12  api.cyberdojo-corp.invalid\n"
            . "2026-11-15  legacy-staging-99.cyberdojo-corp.invalid\n\n"
            . "=== ENREGISTREMENTS DNS EXTRAITS ===\n"
            . "cyberdojo-corp.invalid.            IN MX  10 mail.cyberdojo-corp.invalid.\n"
            . "cyberdojo-corp.invalid.            IN TXT \"v=spf1 mx -all\"\n"
            . "legacy-staging-99.cyberdojo-corp.invalid. IN TXT \"base32-token={$encoded}\"\n";
    }

    private function buildOsintPhotoZip(string $flag): string
    {
        $png = $this->makePng(80, 60, static fn (int $x, int $y): array => [30, 80 + ($x % 100), 140], [
            'GPSLatitude' => '36.8065 N',
            'GPSLongitude' => '10.1815 E',
            'CreateDate' => '2026:11:20 09:15:00+01:00',
            'Software' => 'CyberDojo Cam v2',
            'UserComment' => 'Sector=Tunis-Hub; Code=' . base64_encode($flag),
        ]);

        return $this->makeZip([
            'dossier_presse.txt' => "Mission OSINT : inspecte les métadonnées de photo_indice.png (tEXt chunks / exiftool / strings) pour identifier les coordonnées et extraire le code encodé.\n",
            'photo_indice.png' => $png,
        ]);
    }

    private function buildOsintSupplyChainZip(string $flag): string
    {
        $key = 'svc-pkg-mirror-04';
        $enc = bin2hex($this->xorBytes($flag, $key));

        return $this->makeZip([
            'job_posting.txt' => "Offre DevSecOps — CyberDojo Partner\nVous maintiendrez notre registre interne hébergé sur notre miroir d'artefacts interne.\n",
            'email_headers.txt' => "From: build@partner-ops.invalid\nReceived-SPF: pass\nX-Internal-Mirror: svc-pkg-mirror-04\n",
            'sbom.json' => json_encode([
                'bomFormat' => 'CycloneDX',
                'specVersion' => '1.5',
                'metadata' => [
                    'component' => ['name' => 'dojo-portal', 'version' => '2.4.1'],
                    'properties' => [
                        ['name' => 'mirror_token_xor_hex', 'value' => $enc],
                        ['name' => 'cipher_note', 'value' => 'XOR with X-Internal-Mirror header value'],
                    ],
                ],
            ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . "\n",
        ]);
    }

    private function buildOsintTimelineZip(string $flag): string
    {
        $part1 = 'FLAG{osint_multi_';
        $part2 = 'source_pivot_';
        $part3 = 'complete}';
        // Vérification : $part1 . $part2 . $part3 === $flag
        if ($part1 . $part2 . $part3 !== $flag) {
            $part1 = substr($flag, 0, 12);
            $part2 = substr($flag, 12, 12);
            $part3 = substr($flag, 24);
        }

        return $this->makeZip([
            'source_1_commit.txt' => "2026-11-18T08:12Z | commit-ref=ALPHA-1 | fragment_hex=" . bin2hex($part1) . "\n",
            'source_2_pdf_meta.txt' => "2026-11-19T14:30Z | Producer=DojoWriter | Subject_B64=" . base64_encode($part2) . "\n",
            'source_3_rss_feed.xml' => "<rss><item><title>Update</title><pubDate>Fri, 20 Nov 2026 19:00:00 GMT</pubDate><description>token_rot13=" . str_rot13($part3) . "</description></item></rss>\n",
        ]);
    }

    private function buildSysLinuxEnum(string $flag): string
    {
        return "=== ÉNUMÉRATION LINUX (linpeas_excerpt) ===\n\n"
            . "[+] /etc/crontab :\n"
            . "*/5 * * * * root /opt/scripts/cleanup.sh\n\n"
            . "[+] Permissions sur /opt/scripts/cleanup.sh :\n"
            . "-rwxrwxrwx 1 root root 198 Nov 24 09:00 /opt/scripts/cleanup.sh\n\n"
            . "[+] Contenu de /opt/scripts/cleanup.sh :\n"
            . "#!/bin/bash\n"
            . "# Script exécuté en tant que root toutes les 5 minutes\n"
            . "# Audit token (Base64) : " . base64_encode($flag) . "\n"
            . "rm -f /tmp/dojo_*.tmp\n\n"
            . "[+] Binaires SUID :\n"
            . "-rwsr-xr-x 1 root root 59728 /usr/bin/passwd\n";
    }

    private function buildSysPowershellEvent(string $flag): string
    {
        $psCommand = "Write-Host 'Diagnostic OK'; \$secret = '{$flag}'";
        $utf16le = mb_convert_encoding($psCommand, 'UTF-16LE', 'UTF-8');
        $encoded = base64_encode($utf16le);

        return "=== WINDOWS EVENT LOG - Microsoft-Windows-PowerShell/Operational ===\n"
            . "EventID : 4104\n"
            . "TimeCreated : 2026-11-24T17:21:05Z\n"
            . "Computer : WS-DOJO-07.dojo.local\n"
            . "CommandLine : powershell.exe -NoProfile -NonInteractive -EncodedCommand {$encoded}\n";
    }

    private function buildSysSudoersZip(string $flag): string
    {
        $key = 'LD_PRELOAD_AUDIT';
        $enc = base64_encode($this->xorBytes($flag, $key));

        return $this->makeZip([
            'sudoers.txt' => "Defaults env_reset\nDefaults env_keep += \"LD_PRELOAD\"\nappuser ALL=(root) NOPASSWD: /usr/local/bin/dojo-diag\n",
            'auth.log' => "Nov 24 18:01:02 dojo-srv sudo: appuser : TTY=pts/0 ; PWD=/home/appuser ; USER=root ; ENV=KEY_HINT={$key} ; COMMAND=/usr/local/bin/dojo-diag\n",
            'protected_secret.enc' => "Base64(XOR(flag, KEY_HINT))={$enc}\n",
        ]);
    }

    private function buildSysWindowsEvents(string $flag): string
    {
        $b64 = base64_encode($flag);

        return "=== WINDOWS SECURITY EVENT LOGS ===\n"
            . "[EventID=4625] 2026-11-24 20:01:10 | Logon Failed | Account=admin | SrcIP=10.0.9.55\n"
            . "[EventID=4624] 2026-11-24 20:01:44 | Logon Success | Account=svc_deploy | LogonType=3 | SrcIP=10.0.9.55\n"
            . "[EventID=4720] 2026-11-24 20:02:03 | User Account Created | TargetUser=backdoor_op | SubjectUser=svc_deploy\n"
            . "[EventID=4688] 2026-11-24 20:02:11 | Process Created | PID=6824 | NewProcess=cmd.exe | CommandLine=\"cmd.exe /c echo {$b64} > C:\\ProgramData\\diag.dat\"\n"
            . "[EventID=4672] 2026-11-24 20:02:15 | Special Privileges Assigned | Account=backdoor_op\n";
    }

    private function buildSysDockerZip(string $flag): string
    {
        $inspect = json_encode([
            'Id' => 'e7b2c1a904f8',
            'HostConfig' => [
                'Binds' => ['/var/run/docker.sock:/var/run/docker.sock'],
                'CapAdd' => ['SYS_ADMIN'],
            ],
            'Config' => [
                'Env' => ['APP_ENV=prod', 'VAULT_CIPHER_HEX=' . bin2hex($this->xorBytes($flag, 'SYS_ADMIN'))],
            ],
        ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);

        return $this->makeZip([
            'docker_inspect.json' => $inspect . "\n",
            'proc_status.txt' => "Name:\tsh\nUid:\t0\t0\t0\t0\nCapEff:\t00000000a82425fb\n# Note : la capability critique ajoutée dans CapAdd sert de clé XOR pour VAULT_CIPHER_HEX.\n",
        ]);
    }

    private function buildSysRegistryZip(string $flag): string
    {
        $serviceName = 'DojoUpdaterSvc';
        $xorHex = bin2hex($this->xorBytes($flag, $serviceName));

        return $this->makeZip([
            'persistence_export.reg' => "Windows Registry Editor Version 5.00\n\n"
                . "[HKEY_LOCAL_MACHINE\\SOFTWARE\\Microsoft\\Windows NT\\CurrentVersion\\Image File Execution Options\\sethc.exe]\n"
                . "\"Debugger\"=\"C:\\\\Windows\\\\System32\\\\cmd.exe\"\n\n"
                . "[HKEY_LOCAL_MACHINE\\SYSTEM\\CurrentControlSet\\Services\\{$serviceName}]\n"
                . "\"ImagePath\"=\"C:\\\\ProgramData\\\\updater.exe --token={$xorHex}\"\n",
            'scheduled_task.xml' => "<Task><Actions><Exec><Command>powershell.exe</Command><Arguments>-Command \"# XOR hex token with service name {$serviceName}\"</Arguments></Exec></Actions></Task>\n",
        ]);
    }

    private function buildDiversBinaryMorse(string $flag): string
    {
        $mid = (int) floor(strlen($flag) / 2);
        $part1 = substr($flag, 0, $mid);
        $part2 = substr($flag, $mid);

        return "=== SIGNAL BINAIRE (ASCII 8 BITS) - PARTIE 1 ===\n"
            . $this->toBinary8($part1) . "\n\n"
            . "=== SIGNAL MORSE - PARTIE 2 ===\n"
            . $this->toMorse($part2) . "\n";
    }

    private function buildDiversElfZip(string $flag): string
    {
        // En-tête ELF64 valide minimal (\x7fELF) + section .rodata avec chaînes lisibles par `strings`
        $elfHeader = "\x7fELF"
            . "\x02\x01\x01\x00" . str_repeat("\x00", 8)
            . pack('vvV', 2, 0x3E, 1)
            . str_repeat("\x00", 40);
        $rodata = "CyberDojo Binary Sample v1.0\0"
            . "USAGE: ./sample --check\0"
            . "DECOY_KEY=not_the_flag\0"
            . "REAL_FLAG={$flag}\0"
            . "END_OF_RODATA\0";

        return $this->makeZip([
            'dojo_sample.elf' => $elfHeader . $rodata,
        ]);
    }

    private function buildDiversStateMachineZip(string $flag): string
    {
        $target = [];
        for ($i = 0, $n = strlen($flag); $i < $n; ++$i) {
            $b = ord($flag[$i]);
            $step1 = ($b ^ (($i * 7 + 19) & 0xFF)) & 0xFF;
            $step2 = ($step1 + 42) & 0xFF;
            $target[] = $step2;
        }
        $targetList = implode(', ', $target);

        $script = <<<PY
#!/usr/bin/env python3
TARGET = [{$targetList}]

def check(candidate: str) -> bool:
    if len(candidate) != len(TARGET):
        return False
    for i, ch in enumerate(candidate):
        b = ord(ch)
        step1 = (b ^ ((i * 7 + 19) & 0xFF)) & 0xFF
        step2 = (step1 + 42) & 0xFF
        if step2 != TARGET[i]:
            return False
    return True

if __name__ == "__main__":
    user_input = input("Flag: ").strip()
    print("OK!" if check(user_input) else "NOPE")
PY;

        return $this->makeZip(['verify.py' => $script . "\n"]);
    }

    private function buildDiversEquations(string $flag): string
    {
        $prefix = 'FLAG{';
        $inner = substr($flag, strlen($prefix), -1); // 'constraint_solver_equations'
        $lines = [
            "=== SYSTÈME DE CONTRAINTES LOGIQUES ===",
            "Le flag est au format FLAG{<secret>} où <secret> comporte " . strlen($inner) . " caractères ASCII.",
            "Pour chaque indice i (0 à " . (strlen($inner) - 1) . "), retrouve ord(secret[i]) :",
            "",
        ];
        for ($i = 0, $n = strlen($inner); $i < $n; ++$i) {
            $c = ord($inner[$i]);
            $sum = $c + (($i * 3 + 5) % 29);
            $xor = $c ^ 0x2A;
            $lines[] = sprintf('i=%02d : (ord(s[%d]) + %d) == %d  AND  (ord(s[%d]) ^ 0x2A) == %d', $i, $i, ($i * 3 + 5) % 29, $sum, $i, $xor);
        }

        return implode("\n", $lines) . "\n";
    }

    private function buildDiversVmZip(string $flag): string
    {
        // Opcodes simples : 0x01 <imm> (XOR), 0x02 <imm> (ADD mod 256), 0x03 <expected> (CMP), 0xFF (HALT)
        $program = '';
        for ($i = 0, $n = strlen($flag); $i < $n; ++$i) {
            $xorImm = ($i * 11 + 5) & 0xFF;
            $addImm = ($i * 3 + 17) & 0xFF;
            $expected = ((ord($flag[$i]) ^ $xorImm) + $addImm) & 0xFF;
            $program .= chr(0x01) . chr($xorImm) . chr(0x02) . chr($addImm) . chr(0x03) . chr($expected);
        }
        $program .= chr(0xFF);

        $spec = "=== MINI VM CYBERDOJO ===\n"
            . "Le bytecode vérifie chaque octet d'entrée c[i] séquentiellement :\n"
            . "  0x01 <k> : v = c[i] ^ k\n"
            . "  0x02 <k> : v = (v + k) & 0xFF\n"
            . "  0x03 <e> : vérifie v == e puis passe à i + 1\n"
            . "  0xFF     : HALT\n\n"
            . "program_hex=" . bin2hex($program) . "\n";

        return $this->makeZip([
            'vm_spec.txt' => $spec,
            'program.bin' => $program,
        ]);
    }

    private function buildDiversFragmentedVaultZip(string $flag): string
    {
        $parts = str_split($flag, 4);
        $files = [];
        $manifest = [];
        $order = array_keys($parts);
        // Permutation déterministe (inversion par blocs de 2)
        for ($i = 0; $i + 1 < count($order); $i += 2) {
            [$order[$i], $order[$i + 1]] = [$order[$i + 1], $order[$i]];
        }

        foreach ($order as $fileIdx => $realPos) {
            $name = sprintf('frag_%02d.txt', $fileIdx);
            $content = $parts[$realPos];
            $files[$name] = $content;
            $manifest[] = [
                'file' => $name,
                'target_position' => $realPos,
                'crc32' => sprintf('%08x', crc32($content)),
            ];
        }

        $files['manifest.json'] = json_encode([
            'instructions' => 'Réordonne les fragments selon target_position (0..N) et vérifie leurs CRC32.',
            'fragments' => $manifest,
        ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . "\n";

        return $this->makeZip($files);
    }

    private function caesar(string $text, int $shift): string
    {
        $out = '';
        for ($i = 0, $n = strlen($text); $i < $n; ++$i) {
            $ch = $text[$i];
            if ($ch >= 'A' && $ch <= 'Z') {
                $out .= chr(((ord($ch) - 65 + $shift) % 26) + 65);
            } elseif ($ch >= 'a' && $ch <= 'z') {
                $out .= chr(((ord($ch) - 97 + $shift) % 26) + 97);
            } else {
                $out .= $ch;
            }
        }

        return $out;
    }

    private function base32Encode(string $data): string
    {
        $binary = '';
        for ($i = 0, $n = strlen($data); $i < $n; ++$i) {
            $binary .= str_pad(decbin(ord($data[$i])), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($binary, 5) as $chunk) {
            $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
            $out .= self::BASE32_ALPHABET[bindec($chunk)];
        }
        while (strlen($out) % 8 !== 0) {
            $out .= '=';
        }

        return $out;
    }

    private function xorBytes(string $data, string $key): string
    {
        $out = '';
        $kLen = strlen($key);
        for ($i = 0, $n = strlen($data); $i < $n; ++$i) {
            $out .= $data[$i] ^ $key[$i % $kLen];
        }

        return $out;
    }

    private function aes128Cbc(string $plaintext, string $key16, string $iv16): string
    {
        $encrypted = openssl_encrypt($plaintext, 'aes-128-cbc', $key16, 0, $iv16);
        if ($encrypted === false) {
            throw new \RuntimeException('Échec chiffrement AES-128-CBC.');
        }

        return $encrypted;
    }

    /** @param array<string, mixed> $payload */
    private function jwtHs256(array $payload, string $secret): string
    {
        $b64Url = static fn (string $raw): string => rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
        $header = $b64Url(json_encode(['alg' => 'HS256', 'typ' => 'JWT'], JSON_THROW_ON_ERROR));
        $body = $b64Url(json_encode($payload, JSON_THROW_ON_ERROR));
        $sig = $b64Url(hash_hmac('sha256', $header . '.' . $body, $secret, true));

        return $header . '.' . $body . '.' . $sig;
    }

    private function asciiToDec(string $text): string
    {
        $dec = '0';
        for ($i = 0, $n = strlen($text); $i < $n; ++$i) {
            $dec = bcadd(bcmul($dec, '256'), (string) ord($text[$i]));
        }

        return $dec;
    }

    private function toBinary8(string $text): string
    {
        $bits = [];
        for ($i = 0, $n = strlen($text); $i < $n; ++$i) {
            $bits[] = str_pad(decbin(ord($text[$i])), 8, '0', STR_PAD_LEFT);
        }

        return implode(' ', $bits);
    }

    private function toMorse(string $text): string
    {
        $upper = strtoupper($text);
        $codes = [];
        for ($i = 0, $n = strlen($upper); $i < $n; ++$i) {
            $ch = $upper[$i];
            $codes[] = self::MORSE_MAP[$ch] ?? '?';
        }

        return implode(' ', $codes);
    }

    /** @param array<string, string> $entries */
    private function makeZip(array $entries): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'cdzip_');
        if ($tmp === false) {
            throw new \RuntimeException('Impossible de créer un fichier temporaire ZIP.');
        }

        $zip = new \ZipArchive();
        if ($zip->open($tmp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            @unlink($tmp);
            throw new \RuntimeException('Impossible d\'ouvrir l\'archive ZIP.');
        }

        foreach ($entries as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();

        $bytes = file_get_contents($tmp);
        @unlink($tmp);
        if ($bytes === false) {
            throw new \RuntimeException('Impossible de lire l\'archive ZIP générée.');
        }

        return $bytes;
    }

    /**
     * Construit un fichier PNG RGB valide avec chunks tEXt optionnels.
     *
     * @param callable(int, int): array{0: int, 1: int, 2: int} $pixelFn
     * @param array<string, string> $textChunks
     */
    private function makePng(int $width, int $height, callable $pixelFn, array $textChunks = []): string
    {
        $raw = '';
        for ($y = 0; $y < $height; ++$y) {
            $raw .= "\x00"; // filter type 0
            for ($x = 0; $x < $width; ++$x) {
                [$r, $g, $b] = $pixelFn($x, $y);
                $raw .= chr($r & 0xFF) . chr($g & 0xFF) . chr($b & 0xFF);
            }
        }

        $idat = gzcompress($raw, 6);
        if ($idat === false) {
            throw new \RuntimeException('Compression PNG impossible.');
        }

        $png = "\x89PNG\r\n\x1a\n";
        $png .= $this->pngChunk('IHDR', pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0));
        foreach ($textChunks as $key => $val) {
            $png .= $this->pngChunk('tEXt', $key . "\0" . $val);
        }
        $png .= $this->pngChunk('IDAT', $idat);
        $png .= $this->pngChunk('IEND', '');

        return $png;
    }

    private function pngChunk(string $type, string $data): string
    {
        $len = pack('N', strlen($data));
        $crc = pack('N', (int) hexdec(hash('crc32b', $type . $data)));

        return $len . $type . $data . $crc;
    }

    /** @param list<array{0: int, 1: string}> $packets [timestamp, rawEthernetFrame] */
    private function makePcap(array $packets): string
    {
        $pcap = pack('VvvVVVV', 0xa1b2c3d4, 2, 4, 0, 0, 65535, 1);
        foreach ($packets as [$ts, $frame]) {
            $len = strlen($frame);
            $pcap .= pack('VVVV', $ts, 0, $len, $len) . $frame;
        }

        return $pcap;
    }

    /** @return array{0: int, 1: string} */
    private function ipv4TcpPacket(
        string $srcIp,
        string $dstIp,
        int $srcPort,
        int $dstPort,
        string $payload,
        int $ts = 1763940000,
        int $flags = 0x18,
    ): array {
        $tcp = pack('nnNNnnnn', $srcPort, $dstPort, 1000, 1, (5 << 12) | $flags, 65535, 0, 0) . $payload;
        $ip = $this->ipv4Header(6, $srcIp, $dstIp, strlen($tcp)) . $tcp;
        $eth = hex2bin('aabbccddeeff0011223344550800') . $ip;

        return [$ts, $eth];
    }

    /** @return array{0: int, 1: string} */
    private function ipv4UdpPacket(
        string $srcIp,
        string $dstIp,
        int $srcPort,
        int $dstPort,
        string $payload,
        int $ts = 1763940000,
        ?string $srcMac = null,
        ?string $dstMac = null,
    ): array {
        $udpLen = 8 + strlen($payload);
        $udp = pack('nnnn', $srcPort, $dstPort, $udpLen, 0) . $payload;
        $ip = $this->ipv4Header(17, $srcIp, $dstIp, strlen($udp)) . $udp;
        $srcM = $srcMac ?? hex2bin('001122334455');
        $dstM = $dstMac ?? hex2bin('aabbccddeeff');
        $eth = $dstM . $srcM . "\x08\x00" . $ip;

        return [$ts, $eth];
    }

    /** @return array{0: int, 1: string} */
    private function ipv4IcmpPacket(
        string $srcIp,
        string $dstIp,
        int $seq,
        string $payload,
        int $ts,
    ): array {
        $icmpNoSum = pack('CCnnn', 8, 0, 0, 1, $seq) . $payload;
        $sum = $this->inetChecksum($icmpNoSum);
        $icmp = pack('CCnnn', 8, 0, $sum, 1, $seq) . $payload;
        $ip = $this->ipv4Header(1, $srcIp, $dstIp, strlen($icmp)) . $icmp;
        $eth = hex2bin('aabbccddeeff0011223344550800') . $ip;

        return [$ts, $eth];
    }

    /** @return array{0: int, 1: string} */
    private function arpPacket(
        int $opcode,
        string $senderMac,
        string $senderIp,
        string $targetMac,
        string $targetIp,
        int $ts,
    ): array {
        $arp = pack('nnCCn', 1, 0x0800, 6, 4, $opcode)
            . $senderMac . inet_pton($senderIp)
            . $targetMac . inet_pton($targetIp);
        $eth = $targetMac . $senderMac . "\x08\x06" . $arp;

        return [$ts, $eth];
    }

    private function ipv4Header(int $proto, string $srcIp, string $dstIp, int $payloadLen): string
    {
        $totalLen = 20 + $payloadLen;
        $hdr = pack('CCnnnCCn', 0x45, 0, $totalLen, 1, 0, 64, $proto, 0)
            . inet_pton($srcIp)
            . inet_pton($dstIp);
        $sum = $this->inetChecksum($hdr);

        return substr($hdr, 0, 10) . pack('n', $sum) . substr($hdr, 12);
    }

    private function inetChecksum(string $data): int
    {
        if (strlen($data) % 2 === 1) {
            $data .= "\x00";
        }
        $sum = 0;
        for ($i = 0, $n = strlen($data); $i < $n; $i += 2) {
            $sum += (ord($data[$i]) << 8) + ord($data[$i + 1]);
        }
        while ($sum > 0xFFFF) {
            $sum = ($sum & 0xFFFF) + ($sum >> 16);
        }

        return (~$sum) & 0xFFFF;
    }

    private function dnsQueryPayload(string $domain): string
    {
        $header = pack('nnnnnn', random_int(1, 65000), 0x0100, 1, 0, 0, 0);
        $qname = '';
        foreach (explode('.', $domain) as $label) {
            $qname .= chr(strlen($label)) . $label;
        }
        $qname .= "\x00";

        return $header . $qname . pack('nn', 16, 1); // TXT IN
    }
}
