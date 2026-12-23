# Kanban Collaboratif

Application web de gestion de projet **Kanban** collaborative, inspirée de
Deck (Nextcloud), Trello, Notion et ClickUp. Conçue pour un hébergement
mutualisé **o2switch** : PHP 8.2 + MySQL, **sans Node.js en production**,
sans Docker, installation par simple dépôt FTP.

---

## 1. Aperçu

- **Tableaux Kanban** rangés dans des dossiers (Projets Clients, Formation, Développement…).
- **Colonnes par défaut** : À faire, En cours, À vérifier, Terminé — renommables,
  colorées, réordonnables par glisser-déposer, avec limite WIP facultative.
- **Cartes** : titre, description riche (gras, italique, souligné, liste à puces
  et séparateur), affectation à plusieurs membres, date d'achèvement, priorité,
  étiquettes colorées, checklist, commentaires, archivage.
- **Échéances tricolores** : vert (délai valide), orange (≤ 3 jours), rouge
  avec « ⚠ N jours de retard ».
- **Membres d'équipe** sans compte utilisateur, avec avatar généré
  (initiales + couleur calculée depuis le nom) — aucune image.
- **Partage par lien unique** : le bouton « Partager » fournit le lien du tableau
  (`/boards/mon-tableau`). Un visiteur non connecté saisit son nom de membre pour
  ouvrir sa vue dédiée ; un contributeur se connecte avec son compte.
- **Connexion des contributeurs** : par nom de compte unique ou par email, avec
  leur mot de passe. L'email est facultatif pour les contributeurs et juniors,
  mais reste obligatoire pour les administrateurs, qui l'utilisent pour se connecter.
- **Accès membre** : un lien individuel révocable demande le nom du membre,
  puis permet de consulter le tableau et de modifier ses cartes affectées.
- **Tableau de bord** : nombre de tableaux, cartes ouvertes, terminées, en retard,
  graphiques Chart.js (répartition par colonne, charge par membre).
- **Statistiques par tableau** : histogramme et camembert des cartes non
  archivées par colonne, avec nombre et pourcentage, via le bouton près de « + Carte ».
  Un filtre permet de ne compter que les cartes affectées à un membre choisi ;
  une carte affectée à plusieurs membres est comptée une fois pour chacun.
  La vue est aussi disponible aux membres ayant un lien de consultation valide.
- **Recherche globale** et filtres par membre, statut, étiquette, échéance.
- **Journal d'activité**, notifications dans l'application et **vue calendrier** des échéances.
- **Thème clair / sombre**, responsive desktop / tablette / mobile, PWA installable.
- **Navigation administrateur réductible** sur ordinateur, mémorisée dans le navigateur.
- **Export CSV** compatible Excel FR et **sauvegarde / restauration SQL** intégrées.
- **Déploiement administrateur** : consultation du README, invalidation des
  ressources en cache après une mise à jour, `git pull --ff-only` avec aperçu
  du résultat, journal cron des 30 derniers jours, et version visible dans le
  pied de toutes les pages.
- **Pièces jointes bureautiques étendues** : DOC/DOCX/DOTX, ODT, XLS/XLSX/XLTX,
  ODS, PPTX, ODP, PDF, images et ZIP.
- **Protection des données** : suppression d'une colonne bloquée tant qu'elle
  contient des cartes, détection des modifications concurrentes, sauvegardes
  automatiques compressées toutes les 15 minutes avec rétention quotidienne,
  hebdomadaire et mensuelle.

Modules préparés mais désactivés par défaut : **pièces jointes** (table créée,
upload non développé, mention « fonctionnalité à venir » dans l'interface),
**notifications email**, **webhooks / API publique**.

## 2. Structure du projet

```
kanban/
├── index.php                  Contrôleur frontal unique
├── .htaccess                  Réécriture d'URL, en-têtes de sécurité
├── app/
│   ├── Core/                  Config, Database (PDO), Session/CSRF, Request,
│   │                          Response, View, App, ApiRouter, WebRouter,
│   │                          ErrorHandler, HttpException, ApiResult
│   ├── Controllers/
│   │   ├── Api/               13 contrôleurs REST
│   │   └── Web/               8 contrôleurs de pages
│   ├── Models/                16 modèles (table de données + logique)
│   ├── Support/               Avatar, Str, Validator, Sanitizer, Throttle, Mailer
│   ├── Views/                 20 gabarits HTML
│   └── helpers.php            e(), url(), asset(), csrf_field(), now()…
├── config/
│   ├── config.example.php     Modèle à copier
│   └── config.php             Configuration privée propre à l'installation
├── database/
│   ├── schema.sql             18 tables, clés étrangères, index, cascades
│   ├── demo-data.sql          Jeu de démonstration pour installation vide
│   ├── migrate-*.php          Migrations des installations existantes
│   └── backup-readme.txt      Procédures de sauvegarde
├── public/                    CSS, JS, images (seul dossier public)
├── storage/                   logs, uploads, backups (accès refusé par .htaccess)
└── demo/                      Aperçu statique de l'interface, sans PHP ni base
```

## 3. Installation sur o2switch

### 3.1 Préparer la base

1. Dans cPanel, choisissez PHP **8.2 ou supérieur** et activez les extensions
   `pdo`, `pdo_mysql`, `mbstring`, `json`, `dom`, `libxml`, `openssl` et `iconv`.
   Apache doit prendre en charge les fichiers `.htaccess` et `mod_rewrite`.
2. Activez un certificat SSL pour le domaine ou sous-domaine et vérifiez que
   son adresse HTTPS fonctionne.
3. Dans **Bases de données MySQL**, créez une base **vide** et un utilisateur,
   puis associez-les avec tous les privilèges. Notez les noms complets, souvent
   préfixés par votre identifiant cPanel, et le mot de passe.

### 3.2 Déposer les fichiers

Par SFTP ou le gestionnaire de fichiers cPanel, envoyez les fichiers du projet
dans la racine documentaire du domaine choisi, par exemple :

| Emplacement souhaité | Répertoire o2switch |
|---|---|
| Domaine principal | `public_html/` |
| Sous-domaine | racine documentaire indiquée dans cPanel pour ce sous-domaine |
| Sous-dossier | `public_html/kanban/` |

Incluez les fichiers cachés `.htaccess`, notamment ceux situés dans `app/`,
`config/`, `database/` et `storage/`. Ne transférez pas votre `config/config.php`
local ni les journaux, sauvegardes et autres données locales de `storage/`.
Conservez les dossiers `storage/logs/`, `storage/uploads/` et `storage/backups/`
ainsi que leurs fichiers `.htaccess`, même s'ils sont vides.

Pour une installation dans `public_html/kanban/`, décommentez et adaptez
`RewriteBase /kanban/` dans le `.htaccess` à la racine du projet.

### 3.3 Configurer

Sur le serveur, copiez `config/config.example.php` en `config/config.php`
**avant d'ouvrir l'application**. Modifiez les valeurs dans les sections
existantes du fichier, sans remplacer les autres paramètres :

```php
'db' => [
    'host'     => 'localhost',
    'database' => 'moncompte_kanban',
    'username' => 'moncompte_kanban',
    'password' => 'votre-mot-de-passe',
    'prefix'   => '',
    // Conserver les autres paramètres du modèle.
],
'app' => [
    'base_url'   => '/kanban',
    'public_url' => 'https://votre-domaine.fr/kanban',
    'debug'      => false,
    // Conserver les autres paramètres du modèle.
],
'session' => [
    'secure' => true,
    // Conserver les autres paramètres du modèle.
],
'security' => [
    'app_key'     => 'CLE_A_GENERER',
    'force_https' => true,
    // Conserver les autres paramètres du modèle.
],
```

Pour une installation à la racine du domaine, utilisez `base_url` égal à `''`
et `public_url` égal à `https://votre-domaine.fr`. Pour un sous-dossier,
adaptez `/kanban` dans **les deux** valeurs et dans `RewriteBase`. Les URL ne
doivent pas se terminer par `/`. Gardez `db.prefix` vide : le schéma livré ne
crée pas de tables préfixées.

Si un lien membre mène à « Page introuvable », vérifiez que le chemin de
`public_url` est identique à `base_url` et correspond à l'emplacement réel de
l'application sur le serveur. Après correction, recopiez le lien depuis
« Membres d'équipe ». Ne publiez pas ces liens personnels ; révoquez ceux qui
ont été divulgués.

Générez une clé aléatoire sur le serveur, par exemple en SSH :

```sh
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Copiez cette valeur dans `security.app_key`, gardez-la confidentielle et
sauvegardez-la : la changer rend irrécupérables les liens membres chiffrés.
Ne partagez pas `config/config.php` ; ne l'écrasez pas lors d'une mise à jour.
Assurez-vous que les dossiers contrôlés par l'installateur sont accessibles en
écriture par PHP, en utilisant les permissions adaptées à votre hébergement.

Pour permettre l'envoi manuel de liens membres par email, renseignez aussi
`mail.from`, `mail.from_name` et activez `mail.member_links_enabled`. Le serveur
doit pouvoir envoyer avec PHP `mail()` : la section `smtp` ne configure pas cet
envoi. L'acceptation par PHP ne garantit pas la livraison.

### 3.4 Lancer l'installation

Ouvrez `https://votre-domaine.fr/kanban/install` (ou `/install` à la racine)
et terminez immédiatement l'installation :

1. **Environnement** : corrigez tous les points signalés et continuez.
2. **Base de données** : vérifiez la base affichée puis créez les 18 tables.
3. **Administrateur** : créez votre compte avec un mot de passe robuste.
   Vous pouvez cocher « Ajouter des données de démonstration » pour créer des
   tableaux, cartes, priorités et membres fictifs dans une base Kanban vide.
   Vous êtes ensuite connecté et redirigé vers le tableau de bord.

Une fois un compte créé, `/install` redirige vers l'accueil. Les nouvelles
installations n'ont pas besoin des scripts de migration.

Le jeu de démonstration est facultatif. Pour un tableau vierge, laissez la case
décochée ; les adresses fictives ne peuvent pas recevoir d'email.

### 3.5 Vérifier la mise en ligne

- Ouvrez la connexion, créez un tableau de test et vérifiez son affichage.
- Vérifiez que l'accès direct aux dossiers `app/`, `config/`, `database/` et
  `storage/` est refusé, y compris en sous-dossier.
- Vérifiez qu'un lien membre fonctionne en HTTPS et que seuls les membres
  affectés peuvent modifier ou commenter leurs cartes.
- Si l'email est activé, effectuez un essai d'envoi vers une adresse que vous
  contrôlez et vérifiez la réception.
- En cas d'erreur, consultez les messages de l'installateur et
  `storage/logs/`. Les erreurs 404 sur les routes nécessitent de vérifier
  `base_url`, `RewriteBase`, `.htaccess` et `mod_rewrite`.

### 3.6 Mise à jour d'une installation existante

Sauvegardez la base et la configuration avant toute mise à jour. Conservez
`config/config.php` et la clé applicative, puis déployez les fichiers actualisés,
y compris les protections `.htaccess`. Dans « Administration → Maintenance »,
téléchargez une sauvegarde SQL, cochez la confirmation de sauvegarde et choisissez
« Appliquer les migrations en attente ». La liste affiche les versions enregistrées
en base et leur date d'application. L'exécution est réservée aux administrateurs et
n'est jamais déclenchée automatiquement.

Sur une installation existante, les anciennes migrations exécutées en ligne de
commande ne sont pas connues de l'historique : elles apparaissent en attente et
seront rejouées. Elles sont conçues pour être relancées. En cas d'échec, les
versions déjà terminées restent enregistrées ; corrigez l'erreur et relancez.
Les modifications SQL peuvent être partielles, car MySQL ne permet pas d'annuler
automatiquement tous les changements de schéma. Ne lancez pas d'autres migrations
en parallèle, y compris en ligne de commande. Les installations neuves présentent
également ces migrations en attente jusqu'à leur première exécution.

Il reste possible d'exécuter individuellement les scripts en SSH depuis la racine
du projet ; une exécution directe ne met pas à jour l'historique de maintenance :

```sh
php database/migrate-card-emoji.php
php database/migrate-junior-role.php
php database/migrate-member-view-links.php
php database/migrate-card-members.php
php database/migrate-unique-user-names.php
php database/migrate-optional-user-email.php
php database/migrate-card-priority.php
php database/migrate-member-notifications.php
php database/migrate-member-authors.php
php database/migrate-contributor-card-members.php
php database/migrate-member-avatars.php
php database/migrate-card-revisions.php
```

### 3.7 Sauvegarde MySQL automatique

Le script `database/backup-cron.php` produit des exports compressés dans
`storage/backups/` et évite les exécutions simultanées. Il conserve :

- tous les points de 15 minutes du jour en cours ;
- un point quotidien pendant 15 jours ;
- un point hebdomadaire pendant 9 semaines ;
- un point mensuel pendant 1 an.

```cron
*/15 * * * * cd /home/ruki5964/code_app_ia/kanban && /usr/bin/php database/backup-cron.php >> storage/logs/backup-cron.log 2>&1
```

Les sauvegardes récentes sont téléchargeables dans « Administration →
Déploiement » et peuvent être restaurées au format `.sql.gz` depuis
« Administration → Maintenance ».

Ces migrations peuvent être relancées et conservent les affectations existantes.
La migration des noms impose l'unicité des noms de tous les comptes, y compris les comptes
désactivés. Si elle signale des doublons, renommez les comptes concernés depuis
l'administration, puis relancez-la avant d'activer la connexion par nom. Les noms
sont comparés selon la collation de la base (généralement sans distinction de
majuscules ou d'accents). Si un nom correspond à l'email d'un autre compte,
l'email est prioritaire : utilisez alors l'email du compte concerné.
Les comptes sans email doivent donc avoir un nom qui ne correspond pas à
l'email d'un autre compte. Pour promouvoir un contributeur sans email au rôle
d'administrateur, renseignez d'abord une adresse email.
Chaque membre affecté peut modifier et commenter la carte via son lien. Il ne
peut pas retirer sa propre affectation ; un contributeur ou administrateur peut
la retirer, ce qui supprime son accès en modification.
La vue membre présente les mêmes cartes Kanban et filtres que la vue contributeur.
Toutes les cartes peuvent être ouvertes ; celles non affectées au membre sont
affichées en lecture seule. Sur ses cartes, le membre peut modifier les champs,
déplacer la carte, gérer les sous-tâches et ajouter des commentaires et fichiers.
Il peut supprimer ses propres nouveaux commentaires et fichiers, mais ne peut ni
supprimer ni archiver les cartes. Les anciens commentaires membres sans identifiant
d'auteur ne peuvent pas être supprimés depuis la vue membre.
Ces fonctions nécessitent la migration `migrate-member-authors.php` en plus des
migrations précédentes.

Les utilisateurs peuvent déposer leur avatar depuis « Mon compte » et les
membres depuis « Gérer mon avatar » sur leur lien personnel. Les notifications
des membres sont accessibles depuis une page dédiée de ce même lien.
Les images JPG, PNG et WebP sont limitées
à 4 Mo et à 1024 × 1024 pixels. Le lien Digiface permet de créer une image à
télécharger avant de la déposer. Cette fonction nécessite la migration
`migrate-member-avatars.php`.

Plusieurs contributeurs peuvent accéder au même tableau, mais chaque contributeur
reste limité à un tableau. Les accès existants sont conservés. Un administrateur ayant des accès à des tableaux doit les retirer avant
de devenir contributeur. La duplication d'un tableau ne copie pas ses
contributeurs.

Dans « Administration → Utilisateurs », la colonne « Tableau responsable » permet
à l'administrateur d'attribuer un tableau à un contributeur (ou de le retirer). À
sa connexion, le contributeur est directement redirigé vers ce tableau et ne voit
que lui. Le même tableau peut être attribué à plusieurs contributeurs.

Les cartes possèdent une priorité facultative (basse, moyenne ou urgente), distincte
des étiquettes. Les membres affectés peuvent la modifier dans la fenêtre de leur carte.
Les contributeurs autorisés sur le tableau apparaissent aussi dans la liste des membres
affectables aux cartes.
Sur l'aperçu, elle est affichée en vert, jaune ou rouge selon son niveau.

La cloche affiche le nombre de notifications non lues et les notifications dans
l'application : affectation, changement de colonne, nouveau commentaire,
priorité indiquée et échéance définie ou modifiée. Elles
concernent les cartes toujours affectées au membre et les tableaux actifs.
Dans la vue membre, elles apparaissent sous « Notifications ». Un compte connecté
voit celles d'un membre portant le même nom sur un tableau accessible ; si ce nom
désigne plusieurs membres du tableau, aucune association n'est faite. Les
notifications lues le sont aussi dans la vue membre correspondante. Aucun email
n'est envoyé. Les juniors ne voient pas les notifications de commentaires.
La saisie du nom ne vérifie pas l'identité : une personne connaissant le nom peut
accéder à la vue du membre via le lien de partage du tableau.

Dans « Mes tableaux », un administrateur peut déplacer un tableau en choisissant
son dossier dans la liste située sur sa carte. Choisir « Sans dossier » le retire
de son dossier. Les contributeurs ne peuvent pas déplacer les tableaux.

Dans « Administration → Utilisateurs », le crayon permet de modifier le nom,
l'email, le rôle et, facultativement, le mot de passe ; la disquette enregistre
les changements. La corbeille supprime définitivement le compte et ses accès aux
tableaux. Les tableaux, cartes et commentaires sont conservés, mais ne sont plus
attribués au compte supprimé. Les membres d'équipe et leurs liens d'accès restent
actifs : supprimez le membre ou révoquez son lien séparément si nécessaire.
Un administrateur ne peut pas supprimer son propre compte.

Depuis « Membres d'équipe », créer puis copier le lien de consultation d'un
membre avec « Partager ». Si le membre a une adresse email, « Envoyer » transmet
son lien via PHP `mail()` ; l'acceptation par le serveur ne garantit pas sa
livraison. Supprimer le membre ou révoquer son lien
coupe l'accès ; un nouveau lien peut ensuite être créé. Les liens créés avant
cette mise à jour doivent être renouvelés pour pouvoir être copiés. Les liens
sont chiffrés avec la clé applicative : conservez-la lors des mises à jour.
Toute personne possédant le lien et connaissant le nom du membre peut lire le
tableau et modifier ses cartes ou commenter en son nom. Le nom n'est pas un mot
de passe : transmettez le lien de manière confidentielle. Après retrait de son
affectation par un contributeur ou administrateur, le membre ne peut plus modifier
la carte. Les emails ne sont envoyés que sur demande.

Pour l'envoi, configurer `app.public_url` avec l'URL HTTPS publique, puis
`mail.member_links_enabled`, `mail.from` et `mail.from_name`. Le serveur doit
être configuré pour expédier les messages avec PHP `mail()` ; les paramètres
SMTP des notifications ne sont pas utilisés pour cet envoi.

## 4. Arborescence de l'API REST

Toutes les réponses suivent `{ "success": true, "data": … }` ou
`{ "success": false, "error": { "message": …, "details": {…} } }`.
Les écritures exigent l'en-tête `X-CSRF-Token` (récupéré dans la page via
`#app-config`).

| Ressource | Routes |
|---|---|
| Auth | `POST /api/auth/login` (champ `email` : email ou nom de contributeur) · `POST /api/auth/logout` · `POST /api/auth/register` · `GET|PATCH /api/auth/me` · `POST /api/auth/password` |
| Utilisateurs | `GET /api/users` · `PUT /api/users/{id}` · `DELETE /api/users/{id}` |
| Dossiers | `GET|POST /api/folders` · `PUT|DELETE /api/folders/{id}` |
| Tableaux | `GET|POST /api/boards` · `GET|PUT|DELETE /api/boards/{id}` · `POST /api/boards/{id}/archive|restore|move|duplicate` |
| Export | `GET /api/boards/{id}/export` (`0` = toutes les cartes) |
| Colonnes | `GET|POST /api/boards/{id}/columns` · `PUT|DELETE /api/columns/{id}` · `POST /api/columns/{id}/move` · `POST /api/boards/{id}/columns/reorder` |
| Cartes | `GET|POST /api/columns/{id}/cards` · `GET|PUT|DELETE /api/cards/{id}` · `POST /api/cards/{id}/move|archive|restore|assign|labels` |
| Checklist | `POST /api/cards/{id}/checklist` · `PUT|DELETE /api/checklist/{id}` |
| Commentaires | `GET|POST /api/cards/{id}/comments` · `DELETE /api/comments/{id}` |
| Membres | `GET|POST /api/boards/{id}/members` · `PUT|DELETE /api/members/{id}` · `GET|POST|DELETE /api/members/{id}/view-link` · `POST /api/members/{id}/view-link/email` |
| Étiquettes | `GET|POST /api/boards/{id}/labels` · `PUT|DELETE /api/labels/{id}` |
| Activité | `GET /api/boards/{id}/activities` · `GET /api/cards/{id}/activities` · `GET /api/notifications` |
| Statistiques | `GET /api/dashboard/stats` (`?scope=columns|members|boards`) |
| Recherche | `GET /api/boards/{id}/search` · `GET /api/boards/{id}/search?…` |

Codes d'erreur : `401` session expirée · `403` droits insuffisants ·
`404` ressource absente · `409` accès en conflit · `419` jeton CSRF invalide · `422` validation
(`details` par champ) · `429` trop de tentatives.

## 5. Sécurité

- **Requêtes préparées PDO** partout (`Database::run()`), `ATTR_EMULATE_PREPARES = false`.
- **CSRF** : jeton de session vérifié sur toute écriture (formulaires et API),
  rotation à la connexion et au changement de mot de passe.
- **XSS** : échappement systématique dans les gabarits ; les descriptions et
  commentaires passent par une liste blanche HTML (`App\Support\Sanitizer`),
  appliquée aussi côté client avant affichage.
- **Injection SQL** impossible par construction : aucune valeur concaténée.
- **Rôles** : `admin` (tout) et `contributor` (uniquement ses tableaux, via
  la table `board_members`). Le contrôle d'accès est centralisé dans
  `Board::requireAccess()`.
- **Force brute** : limitation par IP et par clé sur l'accès membre par lien de partage
  (8 tentatives / 15 min) et la connexion (10 / 15 min), table `login_attempts`.
- **Sessions** : cookies `HttpOnly`, `SameSite=Lax`, `Secure` en production,
  identifiant régénéré toutes les 15 minutes.
- **Mots de passe** : `password_hash()` (bcrypt) + ré-hachage transparent.
- **Dossiers sensibles** (`app/`, `config/`, `database/`, `storage/`) refusés
  par `.htaccess`.
- En-têtes `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`.

## 6. Sauvegarde et restauration

- **Interface** : Administration → Maintenance → « Télécharger la sauvegarde SQL ».
  Le dump est généré par l'application (aucune dépendance à `mysqldump`) et
  copié dans `storage/backups/`.
- **Restauration** : dépôt du fichier `.sql` depuis la même page.
- **Ligne de commande** : voir `database/backup-readme.txt`.

## 7. Guide d'évolution

### 7.1 Notifications email

Les notifications sont préparées mais leur diffusion automatique reste à
développer. La section 3.3 décrit séparément l'envoi manuel des liens membres.

### 7.2 Pièces jointes

La table `attachments` et le modèle `App\Models\Attachment` sont en place, avec
le dossier `storage/uploads/` protégé. À faire : un contrôleur d'upload
(vérification du type MIME et de la taille via `app.max_upload`), la levée de
`features.attachments`, et le remplacement de la mention dans la modale carte
(`app/Views/boards/show.php`, bloc « Pièces jointes »).

### 7.3 Commentaires et checklists

Déjà fonctionnels (API + interface). Pour ajouter les mentions `@utilisateur`,
créer une table `comment_mentions` et notifier via `Notification::push()`.

### 7.4 Vue calendrier et export

Actifs. Pour l'export Excel, une bibliothèque externe serait nécessaire ;
le CSV produit est déjà lisible directement dans Excel (séparateur `;`, BOM UTF-8).

### 7.5 PWA

`public/service-worker.js`, `public/manifest.webmanifest` et les icônes
`icon-192.png` et `icon-512.png` sont fournis dans `public/`.
Déployez-les avec `public/.htaccess` afin que les scripts et styles soient
actualisés après une mise à jour.

### 7.6 API publique et webhooks

Prévoir une table `api_tokens` (jeton haché, scopes, dernière utilisation) et
un filtre d'authentification par en-tête `Authorization: Bearer`. Les
contrôleurs API existants peuvent être réutilisés tels quels.

### 7.7 Multi-organisations

Ajouter une table `workspaces` et une colonne `workspace_id` sur `folders`,
`boards` et `users` ; les requêtes de `Board::listFor()` filtrent déjà par
appartenance, l'adaptation reste localisée.

### 7.8 Thème aux couleurs d'un client

Toutes les couleurs passent par des variables CSS dans `public/css/app.css`
(blocs `html[data-theme="light"]` et `html[data-theme="dark"]`). Surcharger une
vingtaine de jetons suffit à reprendre une charte graphique.

### 7.9 Duplication de tableau

Depuis « Mes tableaux », un administrateur peut dupliquer un tableau. Le titre
de la copie reçoit le suffixe « (copie) » et son adresse est distincte. Les
colonnes, toutes les cartes (y compris archivées), leurs affectations et
checklists, les étiquettes et les membres d'équipe sont copiés. Les commentaires,
pièces jointes, liens membres et accès des contributeurs ne sont pas copiés.
Le statut d'archivage du tableau est conservé.

## 8. Données de démonstration

L'option proposée lors de l'installation charge `database/demo-data.sql` dans
une base Kanban vide, après création de votre compte administrateur. Elle ajoute
des membres fictifs, des étiquettes de priorité, des cartes affectées à plusieurs
membres, des commentaires et des checklists. Elle ne crée aucun autre compte.
Les adresses `example.invalid` ne reçoivent pas d'email. Le script utilise des
identifiants fixes : ne l'importez pas dans une base contenant déjà des données.

## 9. Prérequis

| Composant | Minimum |
|---|---|
| PHP | 8.2 (testé jusqu'à 8.4) |
| Extensions | pdo, pdo_mysql, mbstring, json, dom, libxml, openssl, iconv |
| MySQL / MariaDB | 5.7 / 10.3 (utf8mb4, InnoDB) |
| Apache | mod_rewrite activé |
| Navigateur | versions actuelles (Chrome, Firefox, Safari, Edge) |

## 10. Vérifications avant mise en ligne

1. `config/config.php` : identifiants MySQL corrects, `app_key` personnalisée,
   `debug` à `false`, `force_https` à `true`.
2. `/install` inaccessible (redirige vers l'accueil).
3. Dossiers `app/`, `config/`, `database/`, `storage/` non listables.
4. Un compte contributeur ne voit que le tableau dont il est responsable.
5. Un visiteur non connecté peut ouvrir une vue membre avec le nom d'un membre du tableau.
6. Le journal `storage/logs/` ne reçoit plus d'erreur PHP.
