# CyberDojo — CTF Desktop

Application CTF pédagogique locale, jouable de bout en bout dans une interface
« ordinateur virtuel » : cours, challenges, missions, classement, profil,
certificats PDF, équipes et invitations par e-mail.

## Démarrage (2 minutes)

Prérequis : PHP 8.2+ (avec `pdo_sqlite`), Composer. Le serveur Symfony CLI est
optionnel ; `php -S` fonctionne aussi.

```bash
composer install
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction
symfony server:start --port=8000 --no-tls --daemon
# ou : php -S 127.0.0.1:8000 -t public public/index.php
```

Ouvrez ensuite **http://127.0.0.1:8000**.

La base `dev` est déjà fournie dans `var/data_dev.db` : si elle est présente,
vous pouvez lancer le serveur directement.

## Comptes de démonstration

Mot de passe unique : **`CyberDojo!2026`**

| E-mail | Rôle | Accès CTF |
| --- | --- | --- |
| `admin@cyberdojo.local` | Commandant | Tous les CTF |
| `elite@cyberdojo.local` | Trainee_01 (parcours validé) | Tous les CTF |
| `member@cyberdojo.local` | Trainee_02 (non certifié) | **Aucun** : boutons verrouillés, CTF en 403 |

## Espace joueur CTF

Après connexion, le bureau contient uniquement les applications CTF utiles :
**Mes cours**, **Mes challenges**, **Mes missions**, **Mon classement**,
**Mes certificats**, **Mon profil** et **Déconnexion**. Chaque icône ouvre une
vraie fenêtre avec le contenu correspondant ; la barre des tâches permet de
basculer, réduire, agrandir et fermer les fenêtres. Le bureau est responsive et
utilisable au clavier.

## Console admin CTF

Le commandant (`admin@cyberdojo.local`) dispose d’un lien **Admin CTF** dans la
barre supérieure. La console `/admin/ctf` affiche les missions, les agents et leur
progression, les invitations avec leur état réel (En attente, Email envoyé,
Acceptée, Expirée, Révoquée, Échec d’envoi), les cours/épreuves qui définissent
les conditions de certification et tous les certificats délivrés. Elle permet de
modifier/activer une mission, renvoyer ou révoquer une invitation et publier/masquer
un cours ou une épreuve. Aucune attribution manuelle de certificat n’est proposée.

## Parcours de jeu

1. **Mes cours** : lisez les cours, validez les modules, recevez vos certificats.
2. **Mes challenges** : résolvez les épreuves et soumettez les flags (`CYBERDOJO{...}`).
3. **Mes missions** : seules les CTF autorisées sont accessibles. Créez une équipe
   (2 agents minimum) ou jouez en solo.
4. **Invitation externe** : depuis une mission, « Inviter un agent externe ».
   Le lien n'ouvre que cette CTF et **ne demande jamais de ressaisir l'e-mail** :
   il est lu depuis l'invitation enregistrée en base. Le capitaine reçoit une
   confirmation après acceptation.

## Invitations EmailJS (à configurer par vous)

Les invitations partent via **EmailJS** depuis le serveur Symfony. Aucune clé
privée n'est envoyée au navigateur.

1. Créez un service EmailJS et un template d'e-mail dans votre compte EmailJS.
2. Copiez `.env` vers `.env.local`, puis renseignez :

```dotenv
EMAILJS_SERVICE_ID="service_xxxxxxx"
EMAILJS_TEMPLATE_ID="template_xxxxxxx"
EMAILJS_PUBLIC_KEY="votre_cle_publique"
EMAILJS_PRIVATE_KEY="votre_cle_privee"   # optionnelle ; la clé publique est utilisée si absente
EMAILJS_FROM_EMAIL="dojo@cyberdojo.local"
```

3. Dans le template EmailJS, ajoutez les variables :

```text
{{to_email}}, {{to_name}}, {{from_name}}, {{ctf_name}}, {{team_name}},
{{invitation_message}}, {{accept_url}}, {{expiration_date}}, {{reply_to}}
```

Le bouton du template doit utiliser `{{accept_url}}` avec un libellé
« ACCEPTER L'INVITATION ». La date d'expiration utilise `{{expiration_date}}`.

4. Videz le cache : `php bin/console cache:clear`.

Sans ces variables, l'application **n'affiche aucun succès trompeur** : l'invitation
est enregistrée avec l'état « Échec d'envoi » et un message vous invite à configurer
EmailJS ou à utiliser le lien affiché dans la mission.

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
