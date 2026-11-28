# CyberDojo — Livraison CTF Desktop

## Périmètre

Refonte **uniquement de la partie CTF** de l’application Symfony existante. Le
projet, Doctrine, SQLite, Twig, l’authentification et le CTF opérationnel sont
conservés. Aucun nouveau projet indépendant n’a été créé.

## Fichiers créés

| Fichier | Rôle |
| --- | --- |
| `assets/controllers/desktop_controller.js` | Bureau virtuel : ouverture/focus, réduction, agrandissement, fermeture, barre des tâches, menu Démarrer, clavier (Entrée/Espace/Échap), ARIA. |
| `templates/ctf/_window.html.twig` | Composant de fenêtre réutilisable avec contrôles − □ × et LED. |
| `templates/certificat/mes.html.twig` | Espace « Mes certificats » : cartes, cases à cocher, tout sélectionner/désélectionner, aperçu, PDF et ZIP. |
| `templates/certificat/voir.html.twig`, `_certificat_corps.html.twig`, `_certificat_style.html.twig` | Aperçu et PDF partageant le même balisage/CSS. |
| `templates/ctf/classement.html.twig`, `templates/ctf/profil.html.twig` | Classement et profil alimentés par des données réelles. |
| `templates/invitation/expired.html.twig` | Page professionnelle : invitation invalide, expirée, déjà traitée ou révoquée. |
| `src/Controller/CertificatMeController.php` | Routes `/mes-certificats`, téléchargement PDF/ZIP, aperçu, classement, profil. Filtrage strict par destinataire/équipe. |
| `src/Controller/AdminCtfController.php` | Console `/admin/ctf` (admin seulement) : missions, agents, invitations, cours, épreuves, certificats ; édition/activation, renvoi/révocation. |
| `src/Service/EmailJsInvitationSender.php` | Appel HTTPS réel à l’API EmailJS, avec vérification du code HTTP. Aucun faux succès. |
| `src/Service/InvitationDelivery.php` | Suivi centralisé tentatives / envoyé / échec / erreur, partagé par capitaine et admin. |
| `migrations/Version20261127220000.php` | Colonnes de suivi d’envoi EmailJS. |
| `tests/Controller/AdminCtfTest.php`, `CertificateWorkspaceTest.php`, `CertificateMeTest.php`, `InvitationNoEmailTest.php`, `InvitationSecurityTest.php`, `AccessControlTest.php` | Non-régression : sécurité, invitation sans ressaisie d’e-mail, certificats, accès, console admin. |

## Fichiers modifiés (principaux)

- `src/Entity/InvitationEquipe.php` : `statutEnvoi`, `dernierErreur`, `envoyeLe`, `tentativesEnvoi`.
- `src/Enum/StatutInvitation.php` : libellé « Révoquée ».
- `src/Service/CtfMailer.php` : invitation via EmailJS, copie locale sur `/courrier`, lien propre `app_invitation_accept`, confirmation au capitaine après acceptation.
- `src/Controller/InvitationController.php` : token URL, e-mail lu **uniquement en base**, formulaire sans champ e-mail, transaction atomique, contrôle d’identité, anti-réutilisation.
- `src/Controller/CtfController.php` : état d’envoi persistant, anti-doublon, renvoi/révocation par le capitaine, délégation à `InvitationDelivery`.
- `src/Controller/Api/GameApiController.php` : toutes les routes API protégées (`ROLE_USER` + éligibilité/admin).
- `src/Controller/CoursController.php`, `src/Controller/DashboardController.php` : accès restreint, aucune fuite de CTF non autorisés.
- `src/Controller/CertificatController.php`, `src/Repository/CertificatRepository.php` : contrôle strict et méthodes `findForUser` / `findOneForUserByCode`.
- `src/Controller/CoursController.php`, `src/Service/CertificatService.php` : certificat de cours uniquement après validation de **tous** les modules, sans doublon.
- `templates/base.html.twig` : bureau CTF, navigation CTF-only, lien « Admin CTF » pour le commandant.
- `assets/styles/ctf.css` : wallpaper grille/glow, fenêtres, responsive, focus clavier, styles console admin.
- `src/Twig/IconExtension.php` : icônes bureau et fonction `cd_path()` (routes optionnelles).
- `config/services.yaml`, `.env` : injection des variables EmailJS, valeurs vides par défaut.
- `README.md` : démarrage, parcours, configuration EmailJS, vérifications.

## Fichiers supprimés

- `assets/controllers/hello_controller.js` : démo Symfony sans rapport avec le CTF.
- Log d’accueil dans `assets/app.js`.
- `src/Security/ApiEntryPoint.php` (fichier temporaire de travail) : inutile, la sécurité existante répond déjà 403 sur les API.

## Modifications de base de données

Migration `Version20261127220000` sur `invitation_equipe` :

| Colonne | Type | Défaut |
| --- | --- | --- |
| `statut_envoi` | `VARCHAR(30)` nullable | `NULL` |
| `dernier_erreur` | `TEXT` nullable | `NULL` |
| `envoye_le` | `DATETIME` nullable | `NULL` |
| `tentatives_envoi` | `INTEGER` | `0` |

Aucune autre table métier n’a été supprimée. La migration est portable SQLite/PostgreSQL/MySQL et a été validée sur une base neuve.

## Configuration EmailJS à faire par vous

Copier `.env` vers `.env.local` puis renseigner :

```dotenv
EMAILJS_SERVICE_ID="service_xxxxxxx"
EMAILJS_TEMPLATE_ID="template_xxxxxxx"
EMAILJS_PUBLIC_KEY="votre_cle_publique"
EMAILJS_PRIVATE_KEY="votre_cle_privee"   # optionnelle, serveur uniquement
EMAILJS_FROM_EMAIL="dojo@cyberdojo.local"
```

Puis `php bin/console cache:clear`. Le template EmailJS doit contenir :

```text
{{to_email}}, {{to_name}}, {{from_name}}, {{ctf_name}}, {{team_name}},
{{invitation_message}}, {{accept_url}}, {{expiration_date}}, {{reply_to}}
```

Le bouton du courriel utilise `{{accept_url}}`. Sans ces valeurs, l’application
enregistre « Échec d’envoi », affiche une erreur explicite et propose « Renvoyer » ;
elle n’affiche **jamais** « Email envoyé ».

## Bibliothèques

- Aucun nouveau paquet Composer. `symfony/http-client` (déjà installé) appelle EmailJS.
- `dompdf` existant pour les PDF ; extension PHP `zip` pour le ZIP multi-certificats.
- `symfony/mailer` avec le transport local `cyberdojo://mailbox` conserve une copie lisible sur `/courrier`.

## Fonctionnalités opérationnelles

- Bureau CTF responsive : Mes cours, Mes challenges, Mes missions, Mon classement, Mes certificats, Mon profil, Déconnexion ; fenêtres réelles et accessibles.
- Invitations EmailJS réelles, états complets, renvoi/révocation, token unique, expiration, une seule invitation, acceptation atomique, identité vérifiée, **aucune ressaisie d’e-mail**.
- Accès strict admin ou parcours validé ; CTF d’autrui et API bloqués (403) ; page « Accès refusé/invitation indisponible » adaptée.
- Certificats automatiques après validation réelle, uniques, aperçu fidèle au PDF, PDF individuel, ZIP sélectionné, sécurité par destinataire.
- Console admin CTF : création/modification/activation des missions, suivi des agents et invitations, gestion des conditions de certification, consultation des certificats. Aucune attribution arbitraire.

## Tests et contrôles effectués

```text
php vendor/bin/phpunit --colors=never  -> OK (44 tests, 324 assertions)
php bin/console lint:container         -> OK
php bin/console lint:twig templates    -> OK (26 fichiers)
php bin/console doctrine:schema:validate --env=test / --env=dev -> OK
Migration sur base neuve + validate    -> OK
php -l (tous les fichiers PHP)         -> OK
node --check desktop_controller.js     -> OK
GET http://127.0.0.1:8000/             -> HTTP 200
```

## Points nécessitant votre action

1. Renseigner les trois variables EmailJS obligatoires dans `.env.local` et vider le cache ; sans elles, aucun e-mail externe n’est réellement envoyé.
2. Si vous voulez de vrais e-mails SMTP en plus de la copie locale, surcharger `MAILER_DSN` (Mailpit fourni dans `compose.yaml`).
3. Le ZIP des certificats nécessite l’extension PHP `zip` (présente dans l’environnement de test).
