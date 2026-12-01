# CyberDojo — CTF Arena

Application **CTF Symfony autonome**, indépendante du jeu 3D. Elle reprend
l’interface terminal de CyberDojo et propose deux missions jouables avec des
documents réels à analyser.

## Contenu

- Terminal public : accueil, connexion, inscription.
- Bureau du joueur : profil, avatar, statistiques, badges.
- Catalogue de missions, arène avec onglets, radar, compte à rebours,
  scoreboard et soumission de flags.
- Équipes : création, code d’invitation, rejoindre, quitter, changer le code.
- Construction de CTF débloquée après la première mission terminée.
- Documents téléchargeables : HTML, TXT, ZIP, PCAP, PNG, binaire XOR.
- Flags stockés **hachés** ; les fichiers sont servis par un contrôleur protégé.

## Missions fournies

| Mission | Épreuves | Points |
| --- | ---: | ---: |
| Sas de Décontamination | 3 | 225 |
| Black Badge Final | 10 | 900 |

Catégories : Web, Crypto, Réseau, Système. Format des flags :
`CyberDojo{...}`.

## Prérequis

- PHP 8.2.12 ou supérieur, avec `ZipArchive`
- MariaDB 10.4+ ou MySQL 8+
- Composer 2
- XAMPP recommandé sous Windows

## Installation

1. Créer la base et configurer `.env.local` :

   ```dotenv
   APP_ENV=dev
   APP_SECRET=<valeur aléatoire>
   DATABASE_URL="mysql://root:@127.0.0.1:3306/cyberdojo_ctf?serverVersion=10.4.32-MariaDB&charset=utf8mb4"
   ```

2. Installer les dépendances :

   ```powershell
   composer install
   ```

3. Créer le schéma et charger les données de démonstration :

   ```powershell
   php bin/console doctrine:database:create --if-not-exists
   php bin/console doctrine:migrations:migrate --no-interaction
   php bin/console doctrine:fixtures:load --group=ctf --no-interaction
   ```

4. Lancer le serveur local :

   ```powershell
   php -S 127.0.0.1:8000 -t public public/index.php
   ```

   Ouvrir <http://127.0.0.1:8000>.

   > `public/index.php` est aussi utilisé comme routeur : c'est nécessaire avec
   > le serveur intégré de PHP pour que `/assets/*` (AssetMapper) soit servi.
   > Sous Apache/XAMPP, le `.htaccess` de `public/` s'en charge.

> Les fixtures recréent les comptes, les missions et les documents. Les
> artefacts sont générés dans `var/ctf-artifacts`, puis copiés dans
> `var/ctf-files` (hors racine web) et servis par `/ctf/fichier/{id}`.

## Compte de démonstration

- Agent : `agent@cyberdojo.test` / `password`
- Capitaine d’équipe : `neomatrix@cyberdojo.test` / `password`
- Autres joueurs : `cypherbyte@cyberdojo.test`,
  `packetwhisper@cyberdojo.test`, `kali_queen@cyberdojo.test`,
  `0xlupin@cyberdojo.test`, `nullbyte@cyberdojo.test`,
  `packetfox@cyberdojo.test`, `sudosandwich@cyberdojo.test` — mot de passe
  `password`.

L’équipe **Code Crusaders** existe avec le code d’invitation `CRUSADER`.

## Vérifications utiles

```powershell
php bin/console lint:twig templates
php bin/console lint:container
php bin/console doctrine:schema:validate
php bin/console cache:clear
```

## Notes de sécurité

- Les flags ne sont jamais stockés en clair.
- Les soumissions sont limitées à 5 tentatives par minute et par agent.
- Les formulaires utilisent la protection CSRF de Symfony.
- Les documents sont stockés hors de `public/` et nécessitent une session
  authentifiée pour être téléchargés.
