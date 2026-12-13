# Jeu de démonstration pour le frontend

## Charger les données

Après configuration de `.env`, démarrage de MySQL et application des migrations :

```bash
php artisan db:seed --class=DemoSeeder
php artisan serve
```

`DemoSeeder` refuse de s’exécuter hors des environnements `local` et `testing`.
Ne pas changer artificiellement l’environnement d’une base de production pour
contourner cette protection. Ces comptes ont des mots de passe publics et sont
réservés au développement.

Le seeder complète les **huit tables métier**, file d’attente organisateur
`demande_inscription` incluse. Il ne remplit pas les tables
techniques Laravel de sessions, cache, jobs ou réinitialisation de mot de passe,
ni l’ancienne table `users` : l’application utilise `utilisateur`.

## Comptes pour parcourir les écrans

Sur <http://localhost:8000/login>, un compte par rôle :

| Rôle | Adresse | Mot de passe | Écrans couverts |
| --- | --- | --- | --- |
| Utilisateur | `demo.visiteur@example.test` | `DemoTournois2026!` | `/home`, `/sport/{discipline}`, inscription et `/profil` |
| Organisateur | `organisateur@example.com` | `password` | `/tournament` et les tournois dont il est l’organisateur |
| Administrateur | `admin@example.com` | `password` | `/admin-panel` et l’API `admin/organizer-requests` |

Pour créer des tournois, le lien « Créer un tournoi » apparaît sur l’accueil du
compte organisateur. Voir [le contrat de création](tournament-creation.md). Le lien
« Valider les organisateurs » n’apparaît que pour l’administrateur ; un compte
simplement connecté est renvoyé vers l’accueil avec une erreur.

Huit autres participants sont disponibles : `demo.joueur01@example.test` à
`demo.joueur08@example.test`, avec le même mot de passe initial. Un second compte
organisateur, `orga.approuve@example.test`, provient d’une demande approuvée et ne
possède aucun tournoi : il sert à voir l’état initial du rôle.

`demo.inactif@example.test` est créé avec `est_actif` à faux : la connexion et toute
requête de session renvoient le refus `AUTH_INACTIVE`.

Le jeu minimal conserve également `test@example.com` et `admin@example.com`, avec
`password` comme mot de passe **uniquement lors de leur création**. Aucun mot de
passe, rôle, téléphone ou état actif d’un compte existant n’est réinitialisé.
Si un compte de démonstration existait déjà et a été personnalisé, ses données
et ses identifiants actuels restent valables.

## Contenu sur une base vide

| Données métier | Quantité |
| --- | --- |
| Rôles | 3 : utilisateur, administrateur et organisateur |
| Statuts d’inscription | 3 |
| Statuts de tournoi | 3 |
| Catégories racines | 3 |
| Disciplines | 10 |
| Utilisateurs | 14 : 2 comptes du jeu minimal et 12 comptes supplémentaires, dont 2 organisateurs et 1 compte désactivé |
| Tournois | 17, dont 3 terminés avec leurs résultats |
| Inscriptions | 49 : 47 confirmées, 1 en attente et 1 annulée |
| Demandes organisateur | 7 : 5 en attente, 1 approuvée et 1 refusée |
| Classements | 21 rangs sur 3 tournois terminés, et le total de points de chaque joueur classé |

Les totaux réels peuvent être supérieurs si la base contenait déjà des données.

### Catégories et pages

| Racine | Discipline | Page | Tournois du seed |
| --- | --- | --- | --- |
| Jeux vidéo | FPS | `/sport/fps` | 4 |
| Jeux vidéo | Combat | `/sport/combat` | 2 |
| Jeux vidéo | Speedrun | `/sport/speedrun` | 1 |
| Sports | Football | `/sport/football` | 2 |
| Sports | Basketball | `/sport/basketball` | 1 |
| Sports | Tennis | `/sport/tennis` | 2 |
| Sports | Natation | `/sport/natation` | 1 |
| Jeux de table | Échecs | `/sport/echecs` | 2 |
| Jeux de table | Poker | `/sport/poker` | 2 |
| Jeux de table | Jeux de société | `/sport/jeux-de-societe` | 0, pour tester le message de liste vide |

## Scénarios à essayer

Se connecter avec le compte de visite, ouvrir `/home`, choisir une discipline,
puis utiliser le lien d’inscription du tournoi concerné. Les IDs sont attribués
par la base : ne pas supposer qu’un tournoi a un ID fixe.

| Tournoi | Scénario attendu |
| --- | --- |
| Tournoi FPS de démonstration | Inscription ouverte : 2 participants pour 32 places. |
| Démo — Nuit Valorant | Autre tournoi ouvert, avec 3 participants pour 16 places. |
| Démo — Football découverte complet | 8 participants pour 8 places : la liste affiche « complet » sans proposer d’inscription. Un POST direct est également refusé. |
| Démo — Open tennis inscriptions closes | Tournoi futur, mais date limite dépassée : la liste et le détail expliquent la clôture ; le POST reste refusé. |
| Démo — Open blitz échecs | Le compte de visite est déjà inscrit : la fiche affiche le message correspondant. |
| Démo — Masters échecs | Tournoi dans deux jours, clôture demain. |
| Démo — Arena Counter-Strike | Tournoi en cours, avec clôture passée. |
| Démo — Finale poker terminée | Tournoi terminé et classé : ses points apparaissent dans `/leaderboard`. |
| Démo — Coupe rétro terminée | Tournoi terminé **sans résultats** : connecté en organisateur, ouvrir « Résultats » et classer les 6 participants. |
| Démo — Ligue FPS d’automne | Tournoi terminé et classé (jeux vidéo). |
| Démo — Open tennis d’automne | Tournoi terminé et classé (sports). |

Les autres tournois servent à varier les textes, les règlements, les dates et les
capacités visibles sur les cartes. Le poker utilise uniquement des jetons fictifs,
sans argent réel.

Le lien profil est disponible depuis l’accueil, la liste et le détail. Il affiche
les informations du compte et ses participations, avec un bouton de déconnexion.
Les badges de participation distinguent attente, confirmation et annulation ; une
participation annulée ne réserve pas de place et peut être réactivée si le tournoi
reste ouvert. Les nouveaux POST d’inscription créent un état « En attente », pas une
confirmation immédiate. Le seed conserve ses 49 participations initiales, dont les
trois du compte de visite qui montrent chacun des badges : « Masters échecs » en
attente, « Open basket 3 contre 3 » annulée et donc réactivable, et « Finale poker
terminée » confirmée sur un tournoi passé.
Voir [les règles de profil et d’inscription](profile-and-registrations.md).
Le cycle du statut du tournoi lui-même reste distinct de ces badges.

## Scénarios du panel administrateur

Se connecter avec `admin@example.com`, puis ouvrir `/admin-panel` ou suivre le lien
« Valider les organisateurs » de l’accueil. Les filtres de statut relisent
l’historique ; les mêmes données sont lisibles en JSON sur
`/admin/organizer-requests?status=...`. Voir
[le contrat des demandes organisateur](organizer-approval.md).

| Demande | Statut | Scénario attendu |
| --- | --- | --- |
| `orga.candidat01@example.test` | En attente | Dossier complet : l’approbation crée le compte organisateur, le refus demande un motif. |
| `orga.candidat02@example.test` | En attente | Deuxième dossier complet, déposé plus tôt : vérifie l’ordre de la file. |
| `orga.candidat03@example.test` | En attente | Troisième dossier complet, utile pour tester deux traitements de suite. |
| `orga.incomplet@example.test` | En attente | Sans date de naissance ni téléphone : l’approbation est refusée (`ORGANIZER_REQUEST_INCOMPLETE`), le refus motivé reste possible. |
| `demo.joueur01@example.test` | En attente | L’adresse appartient déjà à un compte : l’approbation renvoie `ORGANIZER_REQUEST_ACCOUNT_CONFLICT`. |
| `orga.approuve@example.test` | Approuvée | Historique d’une demande traitée, avec l’administrateur et le compte créé. |
| `orga.refuse@example.test` | Refusée | Historique d’un refus, avec son motif affiché et aucun compte créé. |

Une demande déjà traitée ne peut plus l’être une seconde fois : rejouer
l’approbation renvoie `ORGANIZER_REQUEST_ALREADY_PROCESSED`. Les demandes traitées
du seed ne conservent aucun hachage, comme après un traitement réel. Le dépôt
public reste testable sans compte sur `POST /organizer-requests`.

## Réexécution et conservation des données

- Aucune table n’est vidée ; aucun utilisateur ou tournoi n’est supprimé.
- Le jeu minimal `DatabaseSeeder` est chargé avant les scénarios supplémentaires.
- Les rôles et statuts sont retrouvés par code, sans imposer leurs IDs.
- Les catégories sont réutilisées ; les nouvelles disciplines sont rattachées à leur racine.
- Les comptes sont créés uniquement si leur adresse manque. Si un autre compte
  possède déjà le pseudo prévu, le nouveau compte reçoit un suffixe `_demo_N`.
- Les tournois préfixés `Démo —` et le tournoi FPS minimal sont actualisés par nom :
  leurs dates sont recalculées relativement au moment du seed. Réserver ces noms
  aux fixtures, car leurs données seront remplacées lors d’une réexécution.
- Les inscriptions existantes ne sont pas modifiées ; seules les paires
  utilisateur/tournoi manquantes du jeu de démonstration sont ajoutées.
- Les demandes organisateur sont ajoutées seulement si le couple adresse/statut
  manque : une demande déjà approuvée ou refusée dans l’interface n’est pas recréée
  en attente, et un pseudo déjà pris par une autre demande en attente reçoit un
  suffixe `_demo_N`.
- Rôles, statuts et certaines descriptions de catégories du jeu minimal peuvent
  être actualisés. Ce n’est donc pas une commande sans écriture sur les données existantes.
- L’ensemble s’exécute dans une transaction : une erreur annule les écritures de cette exécution.

Ne pas utiliser `migrate:fresh` ou désactiver les clés étrangères pour ce seed.
Le seeder est stable en nombre de lignes sur deux exécutions successives, mais il
ne remet pas à zéro les actions faites ensuite dans l’interface. Une inscription
réalisée manuellement est conservée et peut modifier les scénarios.

## Vérifier les fixtures

```bash
php artisan test --filter=DemoSeederTest
```

Les tests s’exécutent dans SQLite en mémoire et couvrent les volumes initiaux,
la réexécution, la conservation des comptes et d’un tournoi personnel, les IDs de
référence différents de 1, les pages du frontend, les refus d’inscription et la
protection contre une exécution en production.
