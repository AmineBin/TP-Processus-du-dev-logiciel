<?php

namespace Database\Seeders;

use App\Models\OrganizerRequest;
use App\Models\RegistrationStatus;
use App\Models\Role;
use App\Models\Tournament;
use App\Services\RankingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use LogicException;

/** Étend le jeu minimal avec des scénarios visuels, uniquement en local et en test. */
class DemoSeeder extends DatabaseSeeder
{
    /** Peuple les tables métier sans suppression ni réinitialisation des comptes. */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new LogicException('DemoSeeder est réservé aux environnements local et testing.');
        }

        DB::transaction(function (): void {
            parent::run();

            $categories = $this->seedCategories();
            $users = $this->seedParticipants();
            $organizerRoleId = (int) DB::table('role_utilisateur')->where('code', Role::ORGANIZER_CODE)->value('id');
            // Ce compte à mot de passe public reste dans le seed limité au développement.
            $organizerId = $this->createUserIfMissing('julien.mercier@example.test', [
                'nom_utilisateur' => 'julien_mercier',
                'mot_de_passe_hash' => Hash::make('password'),
                'date_naissance' => '1992-03-20',
                'numero_telephone' => '0611223344',
                'prenom' => 'Julien',
                'nom' => 'Mercier',
                'est_actif' => true,
                'role_id' => $organizerRoleId,
            ]);
            $tournaments = $this->seedTournaments($categories, $organizerId);
            $this->seedRegistrations($users, $tournaments);
            $this->seedResults($users, $tournaments);
            $this->seedInactiveAccount();
            $this->seedOrganizerRequests($organizerRoleId);
        });
    }

    /** Compte désactivé après création : vérifie le refus AUTH_INACTIVE sur un compte existant. */
    private function seedInactiveAccount(): void
    {
        $this->createUserIfMissing('maxime.roux@example.test', [
            'nom_utilisateur' => 'maxime_roux',
            'prenom' => 'Ancien',
            'nom' => 'Compte',
            'mot_de_passe_hash' => Hash::make('DemoTournois2026!'),
            'date_naissance' => '1998-06-02',
            'numero_telephone' => '0600000099',
            'role_id' => (int) DB::table('role_utilisateur')->where('code', Role::USER_CODE)->value('id'),
            'est_actif' => false,
        ]);
    }

    /**
     * File d’attente du panel admin : demandes en attente et historique déjà traité.
     * Les demandes traitées ne conservent aucun hachage, comme après un traitement réel.
     */
    private function seedOrganizerRequests(int $organizerRoleId): void
    {
        $adminId = (int) DB::table('utilisateur')->where('email', 'admin@example.com')->value('id');
        $hash = Hash::make('DemoTournois2026!');

        foreach ($this->organizerRequestFixtures() as [$email, $username, $firstName, $lastName, $birth, $phone, $createdDays]) {
            $this->organizerRequestIfMissing($email, [
                'nom_utilisateur' => $username,
                'prenom' => $firstName,
                'nom' => $lastName,
                'mot_de_passe_hash' => $hash,
                'date_naissance' => $birth,
                'numero_telephone' => $phone,
                'date_creation' => now()->subDays($createdDays),
                'role_id' => $organizerRoleId,
                'statut' => OrganizerRequest::PENDING,
            ]);
        }

        // Demande approuvée : le compte organisateur correspondant existe réellement.
        $approvedUserId = $this->createUserIfMissing('nadia.lefevre@example.test', [
            'nom_utilisateur' => 'nadia_lefevre',
            'prenom' => 'Nadia',
            'nom' => 'Lefèvre',
            'mot_de_passe_hash' => $hash,
            'date_naissance' => '1988-11-04',
            'numero_telephone' => '0600000091',
            'role_id' => $organizerRoleId,
            'est_actif' => true,
        ]);
        $this->organizerRequestIfMissing('nadia.lefevre@example.test', [
            'nom_utilisateur' => 'nadia_lefevre',
            'prenom' => 'Nadia',
            'nom' => 'Lefèvre',
            'mot_de_passe_hash' => '',
            'date_naissance' => '1988-11-04',
            'numero_telephone' => '0600000091',
            'date_creation' => now()->subDays(12),
            'role_id' => $organizerRoleId,
            'statut' => 'APPROUVEE',
            'date_traitement' => now()->subDays(11),
            'traite_par' => $adminId,
            'utilisateur_cree_id' => $approvedUserId,
        ]);

        // Demande refusée : aucun compte créé, le motif reste visible dans l’historique.
        $this->organizerRequestIfMissing('marc.garnier@example.test', [
            'nom_utilisateur' => 'marc_garnier',
            'prenom' => 'Marc',
            'nom' => 'Garnier',
            'mot_de_passe_hash' => '',
            'date_naissance' => '1996-02-17',
            'numero_telephone' => '0600000092',
            'date_creation' => now()->subDays(9),
            'role_id' => $organizerRoleId,
            'statut' => 'REFUSEE',
            'date_traitement' => now()->subDays(8),
            'traite_par' => $adminId,
            'motif_refus' => 'Dossier incomplet : aucune expérience d’organisation fournie et identité non vérifiable.',
        ]);
    }

    /**
     * Chaque ligne décrit une demande en attente : email, pseudo, prénom, nom,
     * date de naissance, téléphone et ancienneté en jours pour ordonner la file.
     * Les deux dernières servent aux refus métier du panel :
     * date de naissance et téléphone absents (demande incomplète), puis email déjà
     * utilisé par `camille.dupont@example.test` (conflit de compte à l’approbation).
     *
     * @return list<array{string, string, string, ?string, ?string, ?string, int}>
     */
    private function organizerRequestFixtures(): array
    {
        return [
            ['yasmine.bouhadi@example.test', 'yasmine_b', 'Yasmine', 'Bouhadi', '1994-04-12', '0600000081', 1],
            ['thomas.girard@example.test', 'thomas_girard', 'Thomas', 'Girard', '1991-09-30', '0600000082', 3],
            ['elena.rossi@example.test', 'elena_rossi', 'Elena', 'Rossi', '1999-01-22', '0600000083', 5],
            ['paul.henry@example.test', 'paul_h', 'Paul', null, null, null, 6],
            ['camille.dupont@example.test', 'camille_d', 'Camille', 'Dupont', '2000-01-15', '0600000084', 7],
        ];
    }

    /**
     * Ajoute une demande seulement si son adresse est absente, sans retraiter l’historique.
     *
     * @param  array<string, mixed>  $attributes  Données de la demande, statut inclus.
     */
    private function organizerRequestIfMissing(string $email, array $attributes): void
    {
        $exists = DB::table('demande_inscription')->where('email', $email)
            ->where('statut', $attributes['statut'])->exists();

        if ($exists) {
            return;
        }

        $username = $attributes['nom_utilisateur'];
        $suffix = 1;

        while (DB::table('demande_inscription')->where('nom_utilisateur', $username)
            ->where('statut', OrganizerRequest::PENDING)->exists()) {
            $username = $attributes['nom_utilisateur'].'_demo_'.$suffix++;
        }

        DB::table('demande_inscription')->insert([...$attributes, 'email' => $email, 'nom_utilisateur' => $username]);
    }

    /** @return array<string, int> IDs des disciplines, après création des racines. */
    private function seedCategories(): array
    {
        $groups = [
            'Jeux vidéo' => [
                'description' => 'Compétitions sur PC et consoles, en solo ou en équipe.',
                'disciplines' => ['FPS', 'Combat', 'Speedrun'],
            ],
            'Sports' => [
                'description' => 'Rencontres sportives du campus, pour tous les niveaux.',
                'disciplines' => ['Football', 'Basketball', 'Tennis', 'Natation'],
            ],
            'Jeux de table' => [
                'description' => 'Stratégie, réflexion et rencontres autour d’une table.',
                'disciplines' => ['Échecs', 'Poker', 'Jeux de société'],
            ],
        ];
        $categories = [];

        foreach ($groups as $name => $group) {
            $parentId = $this->categoryId($name, null, $group['description']);

            foreach ($group['disciplines'] as $discipline) {
                $categories[$discipline] = $this->categoryId(
                    $discipline,
                    $parentId,
                    'Tournois et rencontres de '.$discipline.'.',
                );
            }
        }

        return $categories;
    }

    /** Retrouve une catégorie sans écraser les descriptions ou déplacer les existantes. */
    private function categoryId(string $name, ?int $parentId, string $description): int
    {
        $id = DB::table('categorie')->where('nom', $name)
            ->where('categorie_parent_id', $parentId)->value('id');

        return $id !== null ? (int) $id : DB::table('categorie')->insertGetId([
            'nom' => $name,
            'categorie_parent_id' => $parentId,
            'description' => $description,
        ]);
    }

    /** @return array<int, int> Compte de visite en position 0, puis huit participants. */
    private function seedParticipants(): array
    {
        // Index 0 : compte de visite ; 1 à 8 : joueurs qui remplissent les tournois.
        $profiles = [
            ['Alexandre', 'Morel', 'alex_morel', 'alexandre.morel', '2001-05-14'],
            ['Camille', 'Dupont', 'camille_dupont', 'camille.dupont', '2000-01-15'],
            ['Léa', 'Martin', 'lea_mrt', 'lea.martin', '2002-09-03'],
            ['Hugo', 'Bernard', 'hugo_b', 'hugo.bernard', '1999-12-21'],
            ['Inès', 'Petit', 'ines_petit', 'ines.petit', '2003-02-08'],
            ['Adam', 'Robert', 'adam_rbt', 'adam.robert', '2000-07-30'],
            ['Chloé', 'Moreau', 'chloe_moreau', 'chloe.moreau', '2001-11-11'],
            ['Louis', 'Simon', 'louis_simon', 'louis.simon', '1998-04-26'],
            ['Sarah', 'Laurent', 'sarah_lrt', 'sarah.laurent', '2002-06-17'],
        ];
        $roleId = (int) DB::table('role_utilisateur')->where('code', Role::USER_CODE)->value('id');
        $users = [];

        foreach ($profiles as $index => [$firstName, $lastName, $username, $emailName, $birthDate]) {
            $users[$index] = $this->createUserIfMissing($emailName.'@example.test', [
                'nom_utilisateur' => $username,
                'prenom' => $firstName,
                'nom' => $lastName,
                'mot_de_passe_hash' => Hash::make('DemoTournois2026!'),
                'date_naissance' => $birthDate,
                'numero_telephone' => '060000000'.$index,
                'role_id' => $roleId,
                'est_actif' => true,
            ]);
        }

        return $users;
    }

    /**
     * Les dates de ces fixtures sont recalculées à chaque exécution.
     * Les tournois du jeu de démonstration sont actualisés par nom, sans doublons.
     *
     * @param  array<string, int>  $categories  IDs des disciplines.
     * @return array<string, int> IDs des tournois de chaque scénario.
     */
    private function seedTournaments(array $categories, int $organizerId): array
    {
        $statuses = DB::table('statut_tournoi')->pluck('id', 'code');
        $rules = [
            'FPS' => 'Équipes équilibrées, anti-triche obligatoire et fair-play. Les débutants sont bienvenus.',
            'Combat' => 'Matchs en deux manches gagnantes, double élimination. Manette personnelle autorisée.',
            'Speedrun' => 'Version identique pour tous, chronométrage officiel et aucune modification du jeu.',
            'Football' => 'Rencontres à cinq, chaussures adaptées et protège-tibias recommandés.',
            'Basketball' => 'Format 3 contre 3, matchs de dix minutes et rotation des équipes.',
            'Tennis' => 'Simple, matchs en un set et arbitrage partagé. Apporter sa raquette.',
            'Natation' => 'Savoir nager 100 mètres, bonnet obligatoire et respect des consignes de sécurité.',
            'Échecs' => 'Cadence 5 minutes plus 3 secondes par coup. Téléphones éteints pendant les parties.',
            'Poker' => 'Jetons fictifs uniquement, sans argent réel ni frais de participation.',
        ];
        $tournaments = [
            'fps_demo' => (int) DB::table('tournoi')->where('nom', 'Tournoi FPS du vendredi soir')->value('id'),
        ];

        DB::table('tournoi')->where('id', $tournaments['fps_demo'])->update(['organisateur_id' => $organizerId]);

        foreach ($this->tournamentFixtures() as $key => [$name, $category, $startDays, $deadlineDays, $capacity, $status, $description]) {
            $start = now()->startOfDay()->addDays($startDays)->setHour(18);

            if ($status === 'EN_COURS') {
                $start = now()->subHour();
            }

            DB::table('tournoi')->updateOrInsert(['nom' => $name], [
                'description' => $description,
                'regles' => $rules[$category],
                'date_debut' => $start,
                'date_fin' => $start->copy()->addHours(4),
                'date_limite_inscription' => now()->startOfDay()->addDays($deadlineDays)->setHour(12),
                'nombre_max_participants' => $capacity,
                'organisateur_id' => $organizerId,
                'categorie_id' => $categories[$category],
                'statut_id' => $statuses[$status],
            ]);
            $tournaments[$key] = (int) DB::table('tournoi')->where('nom', $name)->value('id');
        }

        return $tournaments;
    }

    /**
     * Chaque ligne décrit : nom, discipline, jours avant début, jours avant clôture,
     * capacité, code du statut et description visible sur les cartes du frontend.
     * « Jeux de société » reste volontairement sans tournoi.
     *
     * @return array<string, array{string, string, int, int, int, string, string}>
     */
    private function tournamentFixtures(): array
    {
        return [
            'valorant' => [
                'Nuit Valorant du BDE', 'FPS', 10, 7, 16, 'A_VENIR',
                'Une soirée tactique sur le campus : forme ton équipe et découvre une compétition accessible à tous.',
            ],
            'cs2' => [
                'Arena Counter-Strike 2', 'FPS', 0, -2, 8, 'EN_COURS',
                'Les phases finales se jouent en ce moment en salle informatique B. Les inscriptions sont closes.',
            ],
            'combat' => [
                'Coupe Street Fighter 6', 'Combat', 12, 9, 16, 'A_VENIR',
                'Affronte les joueurs du campus dans une ambiance conviviale. Tous les niveaux sont acceptés.',
            ],
            'speedrun' => [
                'Défi speedrun Super Mario 64', 'Speedrun', 18, 15, 24, 'A_VENIR',
                'Un seul objectif : terminer le parcours le plus vite possible. Des passages de découverte précèdent les essais officiels.',
            ],
            'football' => [
                'Coupe de football inter-promos', 'Football', 14, 10, 32, 'A_VENIR',
                'Les promos s’affrontent sur le terrain synthétique : phases de poules le matin, finale à 17 h.',
            ],
            'full' => [
                'Five découverte du jeudi', 'Football', 7, 5, 8, 'A_VENIR',
                'Matchs de foot à cinq le jeudi midi au city-stade, pour découvrir la compétition sans pression.',
            ],
            'basket' => [
                'Open basket 3x3 du campus', 'Basketball', 16, 12, 24, 'A_VENIR',
                'Des rencontres courtes sur le terrain extérieur, des équipes mixtes et une finale en fin de journée.',
            ],
            'tennis_closed' => [
                'Open de tennis d’hiver', 'Tennis', 3, -1, 16, 'A_VENIR',
                'Tableau simple sur les courts couverts du complexe sportif, balles fournies.',
            ],
            'swimming' => [
                'Relais natation 4x50 m', 'Natation', 21, 17, 12, 'A_VENIR',
                'Une rencontre en piscine autour du relais et du dépassement de soi, avec échauffement collectif et encadrement sur place.',
            ],
            'chess' => [
                'Open blitz d’Avignon', 'Échecs', 9, 6, 32, 'A_VENIR',
                'Parties en 5 minutes plus 3 secondes, au club d’échecs de la ville. Ouvert à tous les classements.',
            ],
            'chess_masters' => [
                'Masters d’échecs rapides', 'Échecs', 2, 1, 8, 'A_VENIR',
                'Dernier jour pour rejoindre cette rencontre en petit comité. Huit places pour des parties rapides et intenses.',
            ],
            'poker' => [
                'Soirée poker découverte', 'Poker', 11, 8, 8, 'A_VENIR',
                'Découvre les règles du poker autour de jetons fictifs. Aucun argent réel : la soirée privilégie la stratégie et la convivialité.',
            ],
            'poker_finished' => [
                'Finale poker de novembre', 'Poker', -7, -10, 8, 'TERMINE',
                'La table finale s’est jouée la semaine dernière au foyer étudiant, avec jetons fictifs uniquement.',
            ],
            'combat_finished' => [
                'Coupe rétro Tekken 3', 'Combat', -14, -17, 16, 'TERMINE',
                'Tournoi Tekken 3 sur PlayStation d’origine, en double élimination. Les résultats restent à publier.',
            ],
            'fps_finished' => [
                'Ligue Valorant d’automne', 'FPS', -21, -24, 16, 'TERMINE',
                'Six semaines de matchs en 5 contre 5 sur Valorant, conclues par une finale en LAN.',
            ],
            'tennis_finished' => [
                'Open de tennis d’automne', 'Tennis', -10, -13, 16, 'TERMINE',
                'Tableau d’automne disputé sur terre battue, en matchs d’un set.',
            ],
        ];
    }

    /**
     * Ajoute les inscriptions manquantes sans modifier celles déjà présentes.
     * Les clés étrangères sont résolues par code et par identifiant réel.
     *
     * @param  array<int, int>  $users  Compte de visite puis participants.
     * @param  array<string, int>  $tournaments  Tournois des scénarios.
     */
    private function seedRegistrations(array $users, array $tournaments): void
    {
        $statuses = DB::table('statut_inscription')->pluck('id', 'code');
        $scenarios = [
            'full' => range(1, 8),
            'valorant' => [1, 2, 3],
            'football' => [1, 2, 3, 4],
            'tennis_closed' => [5, 6],
            'fps_demo' => [7, 8],
            'chess' => [0],
            // Tournois terminés : la Coupe rétro reste sans résultats, à saisir par l’organisateur.
            'poker_finished' => range(1, 6),
            'combat_finished' => range(2, 7),
            'fps_finished' => range(1, 8),
            'tennis_finished' => range(3, 8),
        ];

        foreach ($scenarios as $key => $participants) {
            foreach ($participants as $participant) {
                DB::table('inscription')->insertOrIgnore([
                    'utilisateur_id' => $users[$participant],
                    'tournoi_id' => $tournaments[$key],
                    'date_inscription' => now()->subDay(),
                    'statut_id' => $statuses[RegistrationStatus::CONFIRMED],
                ]);
            }
        }

        // Le compte de visite porte les trois badges du profil, dont une participation passée.
        $badges = [
            ['chess_masters', RegistrationStatus::PENDING, 2],
            ['basket', RegistrationStatus::CANCELLED, 4],
            ['poker_finished', RegistrationStatus::CONFIRMED, 20],
        ];

        foreach ($badges as [$key, $code, $days]) {
            DB::table('inscription')->insertOrIgnore([
                'utilisateur_id' => $users[0],
                'tournoi_id' => $tournaments[$key],
                'date_inscription' => now()->subDays($days),
                'statut_id' => $statuses[$code],
            ]);
        }
    }

    /**
     * Résultats des tournois terminés, rejouables : RankingService remplace les rangs existants.
     * Chaque liste donne l’ordre d’arrivée par index de participant.
     *
     * @param  array<int, int>  $users
     * @param  array<string, int>  $tournaments
     */
    private function seedResults(array $users, array $tournaments): void
    {
        $finishOrders = [
            'poker_finished' => [3, 0, 5, 1, 6, 2, 4],
            'fps_finished' => [2, 7, 1, 5, 8, 3, 6, 4],
            'tennis_finished' => [6, 3, 8, 4, 7, 5],
        ];

        foreach ($finishOrders as $key => $order) {
            $ranks = [];
            foreach ($order as $position => $participant) {
                $ranks[$users[$participant]] = $position + 1;
            }

            app(RankingService::class)->recordResults(Tournament::query()->findOrFail($tournaments[$key]), $ranks);
        }
    }
}
