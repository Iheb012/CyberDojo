# Activer de vrais e-mails d’invitation avec EmailJS

L’application appelle déjà l’API HTTPS d’EmailJS **depuis le serveur Symfony**
(`src/Service/EmailJsInvitationSender.php`). Aucun SDK navigateur n’est nécessaire
et aucune clé n’est exposée au frontend. Si rien n’est configuré, l’invitation
passe en « Échec d’envoi » avec le message :

> EmailJS n’est pas configuré : renseignez EMAILJS_SERVICE_ID, EMAILJS_TEMPLATE_ID et EMAILJS_PUBLIC_KEY dans .env.local.

Voici la procédure complète, y compris l’affichage du nom « CyberDojo » et la
fenêtre d’invitation ouverte par le bouton du courriel.

## 1. Créer le service EmailJS

1. Connectez-vous sur <https://www.emailjs.com/> puis **Email Services → Add New Service**.
2. Choisissez votre fournisseur (Gmail, Outlook, Yahoo, SMTP personnalisé…),
   cliquez sur **Connect Account** et autorisez EmailJS.
3. Copiez le **Service ID** affiché. Celui configuré dans ce projet est
   `service_arm68i8` (format `service_xxxxxxxxx`).
4. Dans **Account → General Information**, vérifiez votre adresse e-mail de compte
   EmailJS. Sur le plan gratuit, l’expéditeur doit être vérifié, sinon les envois
   sont refusés.
5. **Indispensable pour ce projet** : ouvrez
   <https://dashboard.emailjs.com/admin/account/security> (**Account → Security**)
   et activez « **API access from non-browser environments** » (accès API depuis un
   environnement non-navigateur), puis enregistrez. Symfony appelle EmailJS depuis
   le serveur ; sans ce réglage, l’API répond `403` avec :
   `API access from non-browser environments is currently disabled`.
   Si une clé privée est renseignée dans `.env.local`, elle est envoyée comme
   `accessToken` dans l’appel serveur, mais cela **ne remplace pas** ce réglage.

 6. **Nom affiché dans la boîte mail** : dans le service connecté, le nom du compte
    vérifié (par exemple `GHANMI Rawen`) peut remplacer le « From Name » du template.
    Dans Gmail : **Google Account → Informations personnelles → Nom**, mettre
    `CyberDojo`, puis reconnecter le service dans **Email Services → Connect Account**.
    Sinon, vérifiez une adresse d’envoi `@...` CyberDojo dans le service. Le code
    envoie déjà `from_name = CyberDojo` et `reply_to = dojo@cyberdojo.com` : l’adresse
    personnelle du capitaine n’est plus transmise.

## 2. Récupérer la clé publique

1. **Account → API Keys**.
2. Copiez la **Public Key** (format similaire à `abcdefghijklmnopqrst`).
3. Facultatif : copiez la **Private Key**. Elle reste dans `.env.local` côté serveur
   et n’est jamais envoyée au navigateur. Laissez `EMAILJS_PRIVATE_KEY=` vide si
   vous ne souhaitez pas l’utiliser.

## 3. Créer le template d’e-mail

**Email Templates → Create New Template**. Utilisez un nom simple, par exemple
`cyberdojo_invitation`, et copiez l’**ID du template** (`template_xxxxxxx`).

Champs importants du template :

| Champ EmailJS | Valeur à mettre | Remarque |
| --- | --- | --- |
| To Email | `{{to_email}}` | Adresse de l’invité, lue en base |
| From Name | `{{from_name}}` | L’application envoie **`CyberDojo`** |
| Reply-To | `{{reply_to}}` | Adresse CyberDojo publique, pas l’e-mail du capitaine |
| Subject | `CyberDojo — Invitation à la CTF {{ctf_name}}` | |

Corps minimal (à mettre en HTML dans le template) :

```html
<p>Bonjour,</p>
<p>{{inviteur_name}} vous invite à rejoindre l’équipe <strong>{{team_name}}</strong>
pour la CTF <strong>{{ctf_name}}</strong>.</p>
<p>{{invitation_message}}</p>
<p><strong>Mission :</strong> {{ctf_name}}<br>
<strong>Équipe :</strong> {{team_name}}<br>
<strong>Expire dans :</strong> {{expiration_delai}}<br>
<strong>Date limite :</strong> {{expiration_date}}</p>
<p><a href="{{accept_url}}">VOIR L’INVITATION</a></p>
<p>Ce lien est personnel : il ouvre une fenêtre sur CyberDojo avec les détails de la mission et de l’équipe. Vous pourrez accepter ou refuser.</p>
```

Variables envoyées par l’application : `to_email`, `to_name` (`invité`, inutile si
vous écrivez « Bonjour, »), `from_name` (toujours `CyberDojo`),
`inviteur_name` (**pseudo du capitaine, jamais son e-mail**),
`ctf_name`, `team_name`, `invitation_message`, `accept_url`, `expiration_date`,
`expiration_delai`, `reply_to`. Le bouton **doit** utiliser `{{accept_url}}` et
être libellé **« VOIR L’INVITATION »** : il ouvre la fenêtre d’invitation sur la
plateforme, où l’invité choisit d’accepter (accès direct à la CTF) ou de refuser
(redirection vers la connexion).

⚠️ Si votre template contient encore « ACCEPTER L’INVITATION », modifiez son texte
dans le dashboard EmailJS et **Save** : le code du projet ne peut pas modifier un
template distant. Côté local, la copie visible sur `/courrier` est déjà à jour.

## 4. Renseigner `.env.local`

À la racine du projet, créez (ou modifiez) `.env.local` — **pas** `.env` :
ce fichier est ignoré dans l’archive et ne doit jamais être partagé.

```dotenv
EMAILJS_SERVICE_ID="service_arm68i8"
EMAILJS_TEMPLATE_ID="template_xxxxxxx"
EMAILJS_PUBLIC_KEY="votre_cle_publique"
EMAILJS_PRIVATE_KEY="votre_cle_privee_ou_vide"
EMAILJS_FROM_EMAIL="dojo@cyberdojo.local"
EMAILJS_REPLY_TO="dojo@cyberdojo.com"

# Adresse joignable par le téléphone (Wi-Fi local ou domaine public).
PUBLIC_APP_URL="http://192.168.100.33:8000"
```

`EMAILJS_FROM_EMAIL` est l’adresse affichée sur la copie locale consultable dans
`/courrier` ; EmailJS utilise son propre service pour l’expéditeur réel.
`EMAILJS_REPLY_TO` est l’adresse publique CyberDojo mise dans « Reply-To » :
elle remplace l’adresse du capitaine. Utilisez un domaine public valide.

### Ouvrir le lien depuis un téléphone

`PUBLIC_APP_URL` est l’adresse mise dans le bouton « Voir l’invitation ». Ne
laissez pas `localhost` ou `127.0.0.1` : un téléphone ne peut pas joindre ces
adresses. Sur le même Wi-Fi que l’ordinateur :

```bash
symfony server:stop
symfony server:start --allow-all-ip --port=8000 --no-tls --daemon --no-interaction
```

Remplacez alors `192.168.100.33` par l’IP Wi-Fi réelle de l’ordinateur
(`Get-NetIPConfiguration` sous PowerShell) et gardez le téléphone sur le même
réseau. Pour un accès depuis n’importe où (4G, Internet), utilisez un domaine
public ou un tunnel HTTPS, par exemple `PUBLIC_APP_URL="https://dojo.votre-domaine.com"`.
Videz le cache après chaque modification : `php bin/console cache:clear`.

## 5. Appliquer la configuration

Depuis la racine du projet :

```bash
php bin/console cache:clear
```

Si le serveur tourne avec `symfony server:start`, redémarrez-le aussi :

```bash
symfony server:stop
symfony server:start --allow-all-ip --port=8000 --no-tls --daemon --no-interaction
```

Vérifiez que Symfony lit bien vos valeurs :

```bash
php bin/console debug:dotenv
```

Les lignes `EMAILJS_*` doivent provenir de `.env.local`, pas de `.env`.
Vérifiez aussi qu’une seule ligne `EMAILJS_SERVICE_ID=` est présente : une
duplicate peut faire choisir le mauvais service.

### Commande de diagnostic

Une commande dédiée appelle réellement l’API et affiche la réponse exacte :

```bash
php bin/console cyberdojo:emailjs:test dojo@cyberdojo.com
```

- `EmailJS n’est pas configuré` → variables absentes ou cache non vidé.
- `HTTP 403 … non-browser environments` → réglage de sécurité à activer (étape 5).
- `Envoyé avec succès` → l’API a accepté ; vérifiez quand même la boîte mail et les logs EmailJS.

## 6. Tester un envoi réel

1. Connectez-vous avec `elite@cyberdojo.local` / `CyberDojo!2026`.
2. Ouvrez **Mes missions → VulnHub — Dojo Lab → Inviter un agent externe**.
3. Envoyez une invitation à une adresse que vous pouvez consulter.
4. Dans la liste des invitations, l’état doit passer à **Email envoyé** avec une
   date. En cas d’échec, l’erreur EmailJS exacte est affichée et le bouton
   **Renvoyer** reste disponible.
5. Contrôlez aussi dans EmailJS : **Logs / Usage** affiche l’appel à l’API.
6. Ouvrez le lien reçu : la page d’acceptation **ne demande jamais l’e-mail** ;
   elle utilise l’adresse enregistrée dans la base.

## 7. Dépannage

| Symptôme | Cause probable | Correction |
| --- | --- | --- |
| « EmailJS n’est pas configuré » | `.env.local` absent, mal nommé ou valeurs vides | Créer `.env.local` à la racine, puis `cache:clear` |
| `HTTP 400` service ID invalide | Service ID copié depuis le mauvais service | Recopier **Email Services → Service ID** |
| `HTTP 400/403` template invalide | Template ID incorrect ou service non connecté | Recopier l’ID du template et reconnecter le service |
| `HTTP 401` clé invalide | Public Key erronée | Recopier **Account → API Keys → Public Key** |
| Appel réussi mais e-mail non reçu | Champ « To Email » du template pas égal à `{{to_email}}`, expéditeur non vérifié ou courrier indésirable | Corriger le template, vérifier le compte EmailJS, regarder les spams |
| `HTTP 403 API access from non-browser environments is currently disabled` | Sécurité EmailJS non activée pour les appels serveur | Activer l’option sur <https://dashboard.emailjs.com/admin/account/security> |
| `HTTP 422 The recipients address is corrupted` (ou `empty`) | Soit le champ « To Email » du template est vide / incorrect (`{{ to_email }}` avec espaces, autre variable, texte autour), soit **l’adresse invitée utilise un domaine `.local`**, refusé par EmailJS | Mettre **exactement** `{{to_email}}` dans « To Email » et utiliser une adresse avec un domaine public valide (ex. `prenom.nom@gmail.com`). Les comptes de démo `@cyberdojo.local` sont réservés au courrier local `/courrier`. |
| Ancien message d’erreur affiché | Cache Symfony non vidé | `php bin/console cache:clear` |
| « EmailJS n’est pas configuré » alors que `debug:dotenv` affiche les valeurs | Définition de service écrasée par `App\:` dans `config/services.yaml` | La définition `App\Service\EmailJsInvitationSender` doit rester **après** `App\:` |
| L’e-mail affiche l’**adresse du capitaine** (`rawen5584@gmail.com`) au lieu de son pseudo | Le template utilise `{{reply_to}}` ou `{{from_email}}` dans son corps, ou « From Name » n’est pas `{{from_name}}` | Remplacer dans le template par `{{inviteur_name}}` et mettre « From Name » à `{{from_name}}` (l’application envoie `CyberDojo`) |
| « Valable jusqu’au » suivi d’un **blanc** | Le template utilise un autre nom de variable que `{{expiration_date}}` | Écrire exactement `{{expiration_date}}` et ajouter `{{expiration_delai}}` |
| Bouton libellé « Open invitation » / « Accepter l’invitation » | Texte figé dans le template EmailJS | Remplacer par « **VOIR L’INVITATION** » en conservant `href="{{accept_url}}"` ; enregistrer avec **Save** |
| Textes `[Company Name]`, « équipes de 4 » | Template d’exemple EmailJS non personnalisé | Remplacer par CyberDojo et « 2 agents minimum » (règle réelle de la plateforme) |
| Expéditeur affiché `GHANMI Rawen` au lieu de `CyberDojo` | Le nom du compte vérifié dans le service EmailJS/Gmail prime sur le « From Name » | Renommer le compte Google en `CyberDojo`, reconnecter le service, ou vérifier une adresse CyberDojo ; le code envoie déjà `from_name = CyberDojo` |
| Adresse personnelle du capitaine visible dans le corps ou « Reply-To » | Ancien template utilisant `{{reply_to}}`, `{{from_email}}` ou l’adresse en dur | Utiliser `{{inviteur_name}}` (pseudo) dans le corps et `{{reply_to}}` uniquement comme champ Reply-To |
| « Invitation indisponible … appartient à l’adresse … » au clic | Ancienne version du projet, ou invitation déjà traitée/expirée | Mettre à jour le projet : la fenêtre d’invitation s’ouvre toujours ; le contrôle d’identité se fait au clic. Pour une invitation traitée, demander un nouveau lien |
| Invitation déjà « Échec d’envoi » | Tentative antérieure sans configuration | Cliquer sur **Renvoyer** après configuration |

Le transport local `MAILER_DSN=cyberdojo://mailbox` continue d’écrire une copie
dans `var/mail` (visible sur `/courrier`). Il ne remplace pas EmailJS et ne doit
pas être pris pour une preuve d’envoi externe.
