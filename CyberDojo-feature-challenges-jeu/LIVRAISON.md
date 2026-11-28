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
| `src/Service/PublicLinkGenerator.php` | Construit les liens d’invitation avec `PUBLIC_APP_URL` (IP LAN ou domaine public) pour qu’ils s’ouvrent depuis un téléphone. |
| `tests/Service/PublicLinkGeneratorTest.php` | Vérifie l’URL publique et le repli sur l’hôte de la requête. |
| `src/Service/InvitationDelivery.php` | Suivi centralisé tentatives / envoyé / échec / erreur, partagé par capitaine et admin. |
| `migrations/Version20261127220000.php` | Colonnes de suivi d’envoi EmailJS. |
| `EMAILJS.md` | Procédure pas-à-pas : service, template, clés, `.env.local`, activation de l’accès API non-navigateur, test et dépannage des erreurs EmailJS. |
| `src/Command/EmailJsTestCommand.php` | Commande `cyberdojo:emailjs:test <email>` : vrai appel API et affichage de la réponse exacte (aucun succès simulé). |
| `tests/Controller/AdminCtfTest.php`, `CertificateWorkspaceTest.php`, `CertificateMeTest.php`, `InvitationNoEmailTest.php`, `InvitationSecurityTest.php`, `AccessControlTest.php`, `DesktopPreferencesTest.php`, `EmailJsConfigurationTest.php`, `InvitationWorkflowTest.php` | Non-régression : sécurité, invitation sans ressaisie d’e-mail, fenêtre d’invitation, acceptation/refus, certificats, accès, console admin, bureau, préférences et configuration EmailJS. |

## Fichiers modifiés (principaux)

- `src/Entity/InvitationEquipe.php` : `statutEnvoi`, `dernierErreur`, `envoyeLe`, `tentativesEnvoi`.
- `src/Enum/StatutInvitation.php` : libellé « Révoquée ».
- `src/Service/CtfMailer.php` : invitation via EmailJS, copie locale sur `/courrier`, lien public `app_invitation_accept`, confirmation au capitaine après acceptation.
- `src/Controller/InvitationController.php` : token URL, e-mail lu **uniquement en base**, formulaire sans champ e-mail, transaction atomique, contrôle d’identité, anti-réutilisation, blocage de l’auto-acceptation par le capitaine.
- `src/Controller/CoursController.php`, `templates/cours/index.html.twig` : « Mes cours » limité aux cours certifiés de l’agent, nom + modules uniquement, aucun bouton de reprise.
- `templates/base.html.twig`, `assets/styles/ctf.css`, `assets/controllers/desktop_controller.js`, `src/Twig/IconExtension.php` : retrait du raccourci challenges, icônes 3D, thèmes Matrix/Océan/Violet mémorisés, bouton palette accessible, typographie moderne, responsive mobile et focus clavier.
- Tous les templates et `src/Controller/MailboxController.php` : suppression des détails internes visibles (commandes factices, DSN, noms de fichiers, chemins, jetons, en-têtes bruts) et refonte de `/courrier` en historique « Messages envoyés ».
- `templates/ctf/show.html.twig`, `templates/invitation/accepter.html.twig` : aucun lien ni bouton d’acceptation affiché au capitaine.
- `templates/dashboard/index.html.twig`, `templates/security/register.html.twig`, `templates/emails/invitation.html.twig` : textes alignés sur le nouveau parcours CTF-only.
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
EMAILJS_SERVICE_ID="service_arm68i8"
EMAILJS_TEMPLATE_ID="template_xxxxxxx"
EMAILJS_PUBLIC_KEY="votre_cle_publique"
EMAILJS_PRIVATE_KEY="votre_cle_privee"   # optionnelle, serveur uniquement
EMAILJS_FROM_EMAIL="dojo@cyberdojo.local"
PUBLIC_APP_URL="http://192.168.100.33:8000"
```

Le serveur doit écouter sur toutes les IP (`symfony server:start --allow-all-ip
--port=8000 --no-tls --daemon`) et le téléphone doit être sur le même Wi-Fi. En
production, remplacez l’IP par un domaine public HTTPS.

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

- Bureau CTF responsive : Mes cours (certifiés uniquement), Mes missions, Mes équipes, Mon classement, Mes certificats, Mon profil, Déconnexion ; raccourci « Mes challenges » retiré ; icônes 3D et thèmes Matrix/Océan/Violet mémorisés ; fenêtres réelles et accessibles.
- Page **Mes équipes** : équipes de l’utilisateur connecté, CTF associé, noms réels des membres (capitaine inclus) et statut **Gagnée / En cours / Pas gagnée**. Deux interfaces distinctes : le capitaine gère les invitations (renvoi/révocation), le membre dispose d’un accès en lecture seule sans bouton d’acceptation. Le lien d’invitation ouvert par l’inviteur affiche son espace de gestion, jamais les boutons réservés à l’invité.
- Invitations EmailJS réelles avec le Service ID `service_arm68i8`, états complets, renvoi/révocation, token unique, expiration, une seule invitation, acceptation atomique, identité vérifiée, **aucune ressaisie d’e-mail**. `PUBLIC_APP_URL` rend le bouton « Voir l’invitation » joignable depuis un téléphone. Le capitaine ne voit aucun bouton d’acceptation pour l’invitation envoyée et ne peut pas l’accepter même avec le lien direct. Guide complet dans `EMAILJS.md`.
- Configuration EmailJS validée par un appel API réel (`cyberdojo:emailjs:test` → HTTP 200). L’accès API non-navigateur est activé dans le compte ; les domaines `.local` sont refusés par EmailJS et signalés explicitement.
- E-mail signé **CyberDojo** (`from_name`) avec le **pseudo du capitaine** (`inviteur_name`, jamais son adresse), délai et date d’expiration, bouton « Voir l’invitation ». La fenêtre d’invitation récapitule mission/équipe et propose **Accepter** (accès à la CTF) ou **Refuser** (renvoi vers la connexion) ; elle s’ouvre même depuis une session connectée avec une autre adresse, le contrôle d’identité se faisant au clic. Le refus est atomique et le capitaine ne peut traiter sa propre invitation.
- Accès strict admin ou parcours validé ; CTF d’autrui et API bloqués (403) ; page « Accès refusé/invitation indisponible » adaptée.
- Certificats automatiques après validation réelle, uniques, aperçu fidèle au PDF, PDF individuel, ZIP sélectionné, sécurité par destinataire.
- Console admin CTF : création/modification/activation des missions, suivi des agents et invitations, gestion des conditions de certification, consultation des certificats. Aucune attribution arbitraire.

## Tests et contrôles effectués

```text
php vendor/bin/phpunit --colors=never  -> OK (60 tests, 460 assertions)
php bin/console lint:container         -> OK
php bin/console lint:twig templates    -> OK (27 fichiers)
php bin/console doctrine:schema:validate --env=test / --env=dev -> OK
Migration sur base neuve + validate    -> OK
php -l (tous les fichiers PHP)         -> OK
node --check desktop_controller.js     -> OK
GET http://127.0.0.1:8000/             -> HTTP 200
```

## Points nécessitant votre action

1. Si l’IP Wi-Fi change, mettre à jour `PUBLIC_APP_URL`, vider le cache et relancer le serveur avec `--allow-all-ip`. Le Service ID `service_arm68i8` est déjà renseigné.
2. Dans le dashboard EmailJS, vérifier le compte expéditeur (nom affiché `CyberDojo`) et le template distant : il ne doit plus contenir `[Company Name]`, « équipes de 4 » ni `Open invitation`.
3. Si vous voulez de vrais e-mails SMTP en plus de la copie locale, surcharger `MAILER_DSN` (Mailpit fourni dans `compose.yaml`).
4. Le ZIP des certificats nécessite l’extension PHP `zip` (présente dans l’environnement de test).
