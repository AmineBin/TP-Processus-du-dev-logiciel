# Tournager — Plateforme d’organisation de tournois

Projet réalisé dans le cadre du TP de processus du développement logiciel, avec la méthodologie **Scrum**. Tournager permet de consulter et d’organiser des tournois de sports, de jeux vidéo et de jeux de table.
Nom des membres : Harouna Laeticia - Rénald Desire - Amine Binoumar - Elie Geagea

## Besoins du client — groupe 2

Les besoins suivants constituent la base du **Product Backlog** ; leur priorité et leurs critères d’acceptation doivent être validés avec le Product Owner (PO). Ils ne décrivent pas des fonctionnalités déjà implémentées.

- Consulter des tournois par catégorie, discipline et lieu, éventuellement à proximité.
- Afficher une fiche tournoi : nom, image, description, organisateur, date, lieu, format des équipes, nombre de participants, conditions d’éligibilité et informations pratiques.
- Gérer l’inscription et la connexion des utilisateurs, ainsi que les rôles d’administrateur/organisateur et de joueur, dont les droits restent à préciser.
- Créer des tournois et définir leurs règles, restrictions d’âge ou de niveau (Elo), frais d’inscription et récompenses.
- Inscrire des joueurs aux tournois et consulter la liste des participants.
- Gérer les scores et classements selon la discipline.
- Recevoir un e-mail lorsqu’un tournoi pertinent se déroule à proximité.
- Signaler un compte en cas d’infraction, par exemple une fausse déclaration d’âge.

**Exemples de disciplines :** basket, football, tennis, tennis de table, athlétisme ; jeux vidéo de combat, sport, quiz, FPS et speedrun ; échecs et poker. Les catégories et restrictions applicables sont à confirmer avec le PO.

**Pistes à clarifier :** notifications SMS, équilibrage par Elo, onboarding par centres d’intérêt, vérification des organisateurs, contrôle parental, réservation des lieux et gestion du personnel. La gestion des frais ne signifie pas nécessairement un paiement en ligne : ce périmètre reste à valider.

## Organisation Scrum

Le suivi se fait dans **Trello**. Linear a été évoqué dans les notes initiales, mais n’est pas retenu ici comme second outil de suivi.

- **Product Backlog :** liste ordonnée des besoins du produit, maintenue avec le PO.
- **Sprint Backlog :** user stories sélectionnées pour le sprint, avec tâches techniques, responsables et estimation de charge.
- **Planification :** convenir d’un objectif de sprint et répartir le travail selon les dépendances et disponibilités.
- **Mêlées courtes :** partager l’avancement, les prochaines actions et les blocages.
- **Revue :** démontrer l’incrément au PO et recueillir ses retours.
- **Rétrospective :** identifier les améliorations de fonctionnement de l’équipe.
- **Compte rendu de sprint :** objectif, travail prévu/réalisé, état des backlogs, retours de revue et actions issues de la rétrospective.

### Premier incrément envisagé

**Objectif : permettre au visiteur de découvrir les tournois proposés.**

La séance 1 prévoit une liste d’événements avec des données en dur : discipline, lieu, date, public concerné et conditions d’éligibilité. La page d’accueil et la préparation de la base de données soutiennent cet objectif ; une base de données seule ne constitue pas une valeur visible pour le client.

L’authentification peut être planifiée ensuite, ou dans le sprint courant si elle sert son objectif, après validation du PO et coordination sur le modèle utilisateur.

### Exemple de user story

> En tant que visiteur, je veux consulter les tournois disponibles afin de choisir un événement adapté à mes préférences.

**Critère d’acceptation :** étant donné que des tournois sont disponibles, quand j’ouvre la liste des événements, alors je vois leur discipline, leur lieu, leur date et leurs conditions d’éligibilité.

### Definition of Done — proposition à valider avec le PO

Une user story est terminée lorsque :

- ses critères d’acceptation sont satisfaits ;
- le code est relu, les tests pertinents sont réalisés et passent ;
- les changements de modèle respectent le diagramme de classes validé, mis à jour si nécessaire ;
- les migrations nécessaires et la documentation sont versionnées, sans secrets ;
- la Pull Request est fusionnée dans `develop` et la fonctionnalité est démontrable ;
- la carte Trello est mise à jour avec le résultat de la validation.

## Collaboration et modèle de données

Le schéma doit être cohérent avec le diagramme de classes et les besoins retenus : utilisateurs et rôles, catégories et sous-catégories, tournois/événements, restrictions et informations complémentaires. Les relations et contraintes restent à valider ; cette liste n’est pas un schéma définitif.

Coordonner les migrations entre les personnes chargées de la base de données et des fonctionnalités, notamment l’authentification, pour éviter les doublons.

Le workflow utilise `main`, `develop` et une branche `feature/<nom>` par fonctionnalité. Voir [le guide de contribution](CONTRIBUTING.md). Aucune CI n’est prévue pour le moment.

## Environnement technique

Application Laravel 13 avec MySQL 8.4 et Adminer. Docker peut exécuter toute
l'application, sans installer PHP ni Composer sur votre machine.

### Prérequis

- Docker avec Docker Compose
- Pour exécuter PHP hors Docker : PHP 8.4.1 ou plus récent, avec les extensions
  `pdo_mysql`, `pdo_sqlite`, `mbstring`, `intl` et XML, ainsi que Composer.
  Les dépendances verrouillées dans `composer.lock` nécessitent PHP 8.4.1 minimum.
- Node.js et npm uniquement pour compiler les ressources Vite. Les pages actuelles
  utilisent les feuilles CSS de `public/css/` et fonctionnent sans compilation.

## Installation

### Avec Docker

Depuis la racine du projet, pour une première installation :

```bash
cp .env.example .env
docker compose build app
docker compose run --rm app composer install --no-interaction --prefer-dist
docker compose run --rm app php artisan key:generate
docker compose run --rm app php artisan migrate
docker compose run --rm app php artisan db:seed --class=RoleSeeder
docker compose up -d --wait
```

L'application est accessible sur http://localhost:8000 et Adminer sur
http://localhost:8080. Les e-mails envoyés par l'application (confirmation,
réinitialisation du mot de passe, validation d'inscription) sont capturés par
Mailpit et consultables sur http://localhost:8025 : aucun e-mail ne part réellement.
MySQL démarre automatiquement avant les commandes Laravel.
Le code est monté dans le conteneur : les modifications sont visibles sans rebuild.
Le serveur PHP intégré est réservé au développement local.

Pour charger les données de démonstration et les comptes de test ci-dessous :

```bash
docker compose exec app php artisan db:seed --class=DemoSeeder
```

Commandes courantes :

```bash
docker compose up -d --wait             # Redémarrer le projet déjà installé
docker compose logs -f app              # Consulter les logs
docker compose exec app php artisan test
docker compose down                    # Arrêter sans supprimer les données
```

Le service `app` utilise PHP 8.4 et Composer. Dans le conteneur, `DB_HOST=mysql` et
`DB_PORT=3306` remplacent les valeurs de `.env`, qui restent adaptées à PHP exécuté
sur votre machine. L'option `--no-reload` conserve ces variables dans le serveur
HTTP. Après modification de `.env`, lancez `docker compose restart app`.
Les fichiers créés appartiennent à l'UID/GID `1000:1000` par
défaut. Sous Linux, si vos IDs sont différents, ajoutez `LOCAL_UID` et `LOCAL_GID`
dans `.env` avec les valeurs de `id -u` et `id -g` avant l'installation.
Si le port `8000` est occupé, définissez `APP_PORT` et adaptez `APP_URL` dans `.env`.

### Avec PHP et Composer sur votre machine

Depuis la racine du projet :

```bash
composer install
cp .env.example .env
php artisan key:generate
docker compose up -d mysql adminer mailpit
php artisan migrate
php artisan db:seed --class=RoleSeeder
```

Attendez que MySQL soit prêt avant de lancer les migrations (`docker compose ps` doit indiquer `healthy`). Si la connexion échoue au premier essai, patientez quelques secondes et réessayez.

Le seeder `RoleSeeder` initialise uniquement les rôles nécessaires à la création de
compte, sans créer ou modifier d’utilisateurs. Il est réexécutable sans changer les
IDs existants. Les seeders de démonstration sont réservés au développement ; les
comptes déjà présents conservent leurs mots de passe et leurs rôles.

## Données de démonstration

Pour découvrir le frontend avec 17 tournois (dont 3 terminés et classés),
13 catégories, 49 inscriptions et 7 demandes organisateur :

```bash
php artisan db:seed --class=DemoSeeder
```

### Comptes de test, un par rôle

| Rôle | Adresse | Mot de passe | À tester |
| --- | --- | --- | --- |
| Utilisateur | `alexandre.morel@example.test` | `DemoTournois2026!` | Accueil, disciplines, inscriptions et profil avec les trois badges |
| Organisateur | `julien.mercier@example.test` | `password` | « Créer un tournoi », valider les inscriptions, saisir les résultats de la « Coupe rétro terminée » |
| Administrateur | `admin@example.com` | `password` | `/admin-panel` : file d’attente, approbation et refus motivé |

Ces mots de passe ne s’appliquent **qu’à la création du compte** : un compte déjà
présent conserve ses identifiants actuels. Le seed ne supprime pas les données et
ne réinitialise pas les comptes existants. Il actualise les dates des tournois de
démonstration et ne fonctionne qu’en `local` ou `testing`.

Comptes complémentaires : `camille.dupont@example.test` à `sarah.laurent@example.test`
pour remplir les tournois, et `maxime.roux@example.test` pour le refus d’un compte
désactivé. Voir [les scénarios et précautions](docs/demo-data.md).

### E-mails de test

Mailpit capture tous les e-mails sur http://localhost:8025. Un compte créé par le
formulaire d'inscription doit **confirmer son adresse** avant de pouvoir se
connecter : ouvrir le message dans Mailpit et cliquer sur le lien. Les comptes de
démonstration sont déjà confirmés. Les autres e-mails (mot de passe oublié,
décision sur une demande organisateur, inscription validée) arrivent au même
endroit.

### Repartir de zéro

Pour retrouver exactement le jeu de démonstration (efface toutes les données locales) :

```bash
docker compose exec app php artisan migrate:fresh --seed --seeder=DemoSeeder
```

## Documentation technique

- [Schémas Mermaid : fichiers et parcours d’authentification](docs/auth-diagrams.md)
- [Architecture de l’authentification et correction des rôles](docs/authentication.md)
- [Contrat frontend : formulaires, session et réponses JSON](docs/auth-frontend.md)
- [Catalogue des codes d’erreur](docs/errors.md)
- [Jeu de démonstration et scénarios du frontend](docs/demo-data.md)
- [Création de tournois : accès organisateur, formulaire et validation](docs/tournament-creation.md)
- [Profil, statuts d’inscription, réinscription et nettoyage du prototype](docs/profile-and-registrations.md)
- [Demandes organisateur : dépôt, liste admin, approbation/refus et contrat JSON](docs/organizer-approval.md)

## Lancement

Avec Docker, après l'installation :

```bash
docker compose up -d --wait
```

Avec PHP sur votre machine, ne lancez que les services de base de données pour
éviter un conflit sur le port `8000` :

```bash
docker compose up -d mysql adminer mailpit
php artisan serve
```

Le point d’entrée est `public/index.php`, via `php artisan serve`. L’ancien
prototype (`Models/`, `Controller/`, `Vue/`, `css/` et `index.php` à la racine) a été
retiré ; ne pas le confondre avec les dossiers Laravel sous `app/`, `resources/`
et `public/`.

L'application est accessible sur http://localhost:8000. Avec Docker, préfixez les
commandes Laravel par `docker compose exec app`, par exemple
`docker compose exec app php artisan migrate`. Avec PHP local, exécutez-les
directement, par exemple `php artisan migrate` ou `php artisan test`. MySQL écoute
uniquement en local sur le port `3307`.

Adminer est accessible sur http://localhost:8080. Sur la page de connexion, choisissez **MySQL**, puis utilisez : serveur `mysql` (nom du service Docker, et non `127.0.0.1`), utilisateur `laravel`, mot de passe `password`, base `laravel`. Ces identifiants correspondent aux valeurs par défaut de `.env.example` ; utilisez ceux de votre `.env` si vous les avez modifiés. Adminer n'est accessible que depuis votre machine.

Le fichier `.env` est privé et ignoré par Git. Les identifiants de `.env.example` sont destinés uniquement au développement local. Si vous modifiez `DB_PORT`, ajustez également `FORWARD_DB_PORT` pour qu'ils restent identiques. Si le port `8080` est occupé, modifiez `ADMINER_PORT` dans `.env` ; pour Mailpit, `MAILPIT_UI_PORT` (8025) et `MAILPIT_SMTP_PORT` (1025). Les identifiants MySQL ne sont appliqués qu'à la création du volume : pour repartir de zéro, utilisez `docker compose down -v` (cette commande efface les données).


Arrêt de la base de données (les données sont conservées) : `docker compose down`.
