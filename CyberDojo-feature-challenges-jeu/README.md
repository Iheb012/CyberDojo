# CyberDojo — CTF Desktop

Application CTF pédagogique locale, jouable de bout en bout dans une interface
« ordinateur virtuel » : cours certifiés, missions, classement, profil,
certificats PDF, équipes et invitations par e-mail. Les icônes 3D s’adaptent
au thème choisi (Matrix, Océan ou Violet).

## Démarrage (2 minutes)

Prérequis : PHP 8.2+ (avec `pdo_sqlite`), Composer. Le serveur Symfony CLI est
optionnel ; `php -S` fonctionne aussi.

```bash
composer install
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction
symfony server:start --allow-all-ip --port=8000 --no-tls --daemon
# ou : php -S 0.0.0.0:8000 -t public public/index.php
```

Ouvrez ensuite **http://127.0.0.1:8000** sur l’ordinateur. Pour ouvrir le même
site depuis un téléphone sur le même Wi-Fi, utilisez l’IP locale de l’ordinateur,
par exemple **http://192.168.100.33:8000**, et renseignez cette adresse dans
`PUBLIC_APP_URL` (voir plus bas). `--allow-all-ip` est indispensable : par défaut
le serveur Symfony n’écoute que sur `127.0.0.1`.

La base `dev` est déjà fournie dans `var/data_dev.db` : si elle est présente,
vous pouvez lancer le serveur directement.

## Comptes de démonstration

Mot de passe unique : **`CyberDojo!2026`**

| E-mail | Rôle | Accès CTF |
| --- | --- | --- |
| `admin@cyberdojo.local` | Commandant | Tous les CTF |
| `elite@cyberdojo.local` | Rawen GHANMI (parcours validé) | Tous les CTF |
| `member@cyberdojo.local` | Sofia BENALI (non certifiée) | **Aucun** : boutons verrouillés, CTF en 403 |

## Espace joueur CTF

Après connexion, le bureau contient uniquement les applications CTF utiles :
**Mes cours**, **Mes missions**, **Mes équipes**, **Mon classement**,
**Mes certificats**, **Mon profil** et **Déconnexion**. Le raccourci « Mes challenges » a été retiré ;
les épreuves internes aux missions restent nécessaires au déroulement des CTF.
Chaque icône 3D ouvre une vraie fenêtre ; la barre des tâches permet de basculer,
réduire, agrandir et fermer les fenêtres. Le bouton palette de la barre supérieure
change de thème (choix mémorisé dans le navigateur). Le bureau est responsive et
utilisable au clavier.

**Mes cours** affiche uniquement les cours terminés et certifiés : le nom du cours
et la liste de ses modules, sans bouton permettant de reprendre le cours.

**Mes équipes** affiche chaque équipe, le CTF associé, les noms réels des membres
et le résultat (**Gagnée**, **En cours** ou **Pas gagnée**). Le capitaine ouvre un
espace de gestion (renvoi ou révocation des invitations) ; un membre n’a qu’un accès
en lecture et ne voit aucun bouton d’acceptation ni de gestion d’invitation.

## Interface épurée et mobile

Toutes les pages utilisent une interface sombre responsive : en-têtes clairs,
cartes lisibles, boutons tactiles d'au moins 44 px, tableaux défilants sur petit
écran, navigation au clavier et respect de `prefers-reduced-motion`. Les détails
internes (commandes factices, noms de variables d'environnement, DSN, fichiers
`.eml`, chemins, jetons et en-têtes bruts) ne sont plus affichés dans l'application.
La page « Messages envoyés » ne montre que l'objet, le destinataire, la date et un
aperçu du message.

## Console admin CTF

Le commandant (`admin@cyberdojo.local`) dispose d’un lien **Admin CTF** dans la
barre supérieure. La console `/admin/ctf` affiche les missions, les agents et leur
progression, les invitations avec leur état réel (En attente, Email envoyé,
Acceptée, Expirée, Révoquée, Échec d’envoi), les cours/épreuves qui définissent
les conditions de certification et tous les certificats délivrés. Elle permet de
modifier/activer une mission, renvoyer ou révoquer une invitation et publier/masquer
un cours ou une épreuve. Aucune attribution manuelle de certificat n’est proposée.

## Parcours de jeu

1. **Mes cours** : relevé des cours certifiés (nom + modules).
2. **Mes missions** : seules les CTF autorisées sont accessibles. Résolvez leurs
   épreuves (`CYBERDOJO{...}`), créez une équipe (2 agents minimum) ou jouez en solo.
3. **Invitation externe** : depuis une mission, « Inviter un agent externe ».
   Le courriel est signé **CyberDojo** et affiche le **pseudo du capitaine** (jamais
   son adresse) avec la date et le délai d'expiration. Son bouton « Voir l'invitation »
   ouvre une fenêtre CyberDojo récapitulant la mission et l'équipe : l'invité peut
   **accepter** (accès direct aux épreuves de la CTF) ou **refuser** (renvoi vers la
   connexion). Le lien **ne demande jamais de ressaisir l'e-mail** : il est lu depuis
   l'invitation en base. Si le lien est ouvert depuis une autre session, la fenêtre
   d'invitation s'affiche quand même ; le contrôle d'identité se fait au clic et
   renvoie vers la connexion. Le capitaine ne voit aucun bouton pour accepter/refuser
   l'invitation qu'il a envoyée et ne peut pas la traiter, même avec le lien direct :
   il ouvre un espace inviteur distinct (renvoyer / révoquer), sans bouton d'acceptation.

## Invitations EmailJS (à configurer par vous)

Les invitations partent via **EmailJS** depuis le serveur Symfony. Aucune clé
privée n'est envoyée au navigateur. Le guide détaillé (création du service, du
template, dépannage des codes HTTP) est dans **`EMAILJS.md`**.

1. Créez un service EmailJS et un template d'e-mail dans votre compte EmailJS.
   Le Service ID configuré est `service_arm68i8`.
2. Copiez `.env` vers `.env.local`, puis renseignez :

```dotenv
EMAILJS_SERVICE_ID="service_arm68i8"
EMAILJS_TEMPLATE_ID="template_xxxxxxx"
EMAILJS_PUBLIC_KEY="votre_cle_publique"
EMAILJS_PRIVATE_KEY="votre_cle_privee"   # optionnelle ; serveur uniquement
EMAILJS_FROM_EMAIL="dojo@cyberdojo.local"
EMAILJS_REPLY_TO="dojo@cyberdojo.com"
PUBLIC_APP_URL="http://192.168.100.33:8000"
```

`PUBLIC_APP_URL` est l’adresse mise dans le bouton « Voir l’invitation ». Ne
laissez pas `localhost` : un téléphone ne peut pas l’ouvrir. Même Wi-Fi pour un
test local ; domaine public ou tunnel HTTPS pour un accès depuis Internet.

3. Dans le template EmailJS, ajoutez les variables :

```text
{{to_email}}, {{to_name}}, {{from_name}}, {{ctf_name}}, {{team_name}},
{{invitation_message}}, {{accept_url}}, {{expiration_date}}, {{reply_to}}
```

Le bouton du template doit utiliser `{{accept_url}}` avec un libellé
« VOIR L'INVITATION ». Affichez aussi `{{inviteur_name}}` (pseudo),
`{{expiration_date}}` et `{{expiration_delai}}`. Le champ From Name doit valoir
`{{from_name}}` (CyberDojo), pas l'adresse du capitaine.

4. Sur <https://dashboard.emailjs.com/admin/account/security>, activez
   **API access from non-browser environments** : Symfony appelle l'API depuis le
   serveur, sans cela EmailJS répond `403`.
5. Videz le cache : `php bin/console cache:clear`.
6. Vérifiez l'envoi réel : `php bin/console cyberdojo:emailjs:test dojo@cyberdojo.com` (utilisez une adresse à domaine public : EmailJS refuse `.local` avec un HTTP 422).

Sans ces variables, l'application **n'affiche aucun succès trompeur** : l'invitation
est enregistrée avec l'état « Échec d'envoi ». La copie locale apparaît dans
« Messages envoyés » avec l'objet, le destinataire, la date et un aperçu lisible :
aucun fichier brut, chemin interne ou jeton n'est affiché. Le lien d'acceptation
n'apparaît jamais sur la page du capitaine.

### Vérification locale sans EmailJS

`MAILER_DSN=cyberdojo://mailbox` écrit une copie locale des courriels dans
`var/mail/*.eml`, consultables sur **`/courrier`**. Cela permet de tester le
parcours d'acceptation sans service externe. Pour un vrai SMTP local :

```dotenv
MAILER_DSN="smtp://127.0.0.1:1025"
```

Mailpit est fourni dans `compose.yaml` (`docker compose up -d`, interface sur
`http://127.0.0.1:8025`).

## Certificats

Les certificats sont délivrés automatiquement après validation réelle des
modules/cours ou à la fin d'une CTF, sans doublon. L'espace **Mes certificats**
affiche tous vos certificats, permet l'aperçu en grand format, le téléchargement
individuel en PDF et le téléchargement groupé en ZIP des certificats sélectionnés.
Un joueur ne peut voir ou télécharger que ses propres certificats.

## Vérifications

```bash
# Si la base de test a été supprimée :
# php bin/console doctrine:migrations:migrate --env=test --no-interaction
php vendor/bin/phpunit --colors=never
php bin/console doctrine:schema:validate --env=test
php bin/console lint:container
php bin/console lint:twig templates
```

## Modèle métier

`Lab`, `LabSession`, `StatutSession`, `Cours`, `Challenge`, `Badge` (unique par
agent), `Equipe` (capacité = sessions confirmées simultanées), `InvitationEquipe`,
`ParticipationCtf` et `Certificat` (note `0..1` après fin). Le certificat final
international porte le nom de l'agent et **CyberDojo**.
