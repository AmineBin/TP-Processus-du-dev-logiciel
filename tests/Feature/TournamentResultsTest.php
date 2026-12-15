<?php

namespace Tests\Feature;

use App\Models\GeneralRanking;
use App\Models\RegistrationStatus;
use App\Models\Role;
use App\Models\Tournament;
use App\Models\TournamentRanking;
use App\Models\TournamentRegistration;
use App\Models\User;
use App\Services\RankingService;
use App\Support\ErrorHandler;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Saisie des rangs par l’organisateur, barème de points et classements qui en découlent. */
class TournamentResultsTest extends TestCase
{
    private User $organizer;

    private User $admin;

    private Tournament $tournament;

    /** @var list<User> */
    private array $players = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Artisan::call('migrate', ['--force' => true]);
        $this->seed(DatabaseSeeder::class);

        $this->organizer = $this->makeUser('orga.resultats@example.test', 'orga_resultats', Role::ORGANIZER_CODE);
        $this->admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->tournament = $this->makeTournament($this->organizer, now()->subDay());

        foreach (range(1, 4) as $i) {
            $player = $this->makeUser("joueur{$i}@example.test", "joueur{$i}", Role::USER_CODE);
            $this->register($player, $this->tournament, RegistrationStatus::CONFIRMED);
            $this->players[] = $player;
        }
    }

    public function test_points_follow_the_rank_scale(): void
    {
        $this->assertSame(1000, RankingService::pointsFor(1, 8));
        $this->assertSame(700, RankingService::pointsFor(2, 8));
        $this->assertSame(500, RankingService::pointsFor(3, 8));
        $this->assertSame(250, RankingService::pointsFor(4, 8));
        $this->assertSame(100, RankingService::pointsFor(5, 8));
        $this->assertSame(250, RankingService::pointsFor(4, 7));
        $this->assertSame(100, RankingService::pointsFor(5, 7));
    }

    public function test_the_organizer_records_ranks_closes_the_tournament_and_awards_points(): void
    {
        $this->actingAs($this->organizer)->get($this->url())->assertOk()
            ->assertSee($this->players[0]->nom_utilisateur);

        $this->actingAs($this->organizer)->post($this->url(), ['ranks' => $this->ranks([2, 1, 4, 3])])
            ->assertRedirect($this->url())->assertSessionHas('success');

        $this->assertSame(700, $this->tournamentScore($this->players[0]));
        $this->assertSame(1000, $this->tournamentScore($this->players[1]));
        $this->assertSame(100, $this->tournamentScore($this->players[2]));
        $this->assertSame(1000, GeneralRanking::findOrFail($this->players[1]->id)->score);
        $this->assertSame(
            RankingService::FINISHED_STATUS,
            DB::table('statut_tournoi')->where('id', $this->tournament->fresh()->statut_id)->value('code'),
        );
    }

    public function test_correcting_results_replaces_points_instead_of_adding_them(): void
    {
        $this->actingAs($this->organizer)->post($this->url(), ['ranks' => $this->ranks([1, 2, 3, 4])]);
        $this->actingAs($this->organizer)->post($this->url(), ['ranks' => $this->ranks([4, 3, 2, 1])]);

        $this->assertSame(100, GeneralRanking::findOrFail($this->players[0]->id)->score);
        $this->assertSame(1000, GeneralRanking::findOrFail($this->players[3]->id)->score);
        $this->assertSame(4, TournamentRanking::where('tournoi_id', $this->tournament->id)->count());
    }

    public function test_the_general_score_adds_up_every_tournament(): void
    {
        $second = $this->makeTournament($this->organizer, now()->subDays(2), 'Deuxième tournoi');
        $this->register($this->players[0], $second, RegistrationStatus::CONFIRMED);
        $this->register($this->players[1], $second, RegistrationStatus::CONFIRMED);

        $service = app(RankingService::class);
        $service->recordResults($this->tournament, $this->ranks([1, 2, 3, 4]));
        $service->recordResults($second, [$this->players[0]->id => 1, $this->players[1]->id => 2]);

        $this->assertSame(2000, GeneralRanking::findOrFail($this->players[0]->id)->score);
        $this->assertSame(1400, GeneralRanking::findOrFail($this->players[1]->id)->score);
    }

    public function test_an_admin_can_record_results_of_any_tournament(): void
    {
        $this->actingAs($this->admin)->post($this->url(), ['ranks' => $this->ranks([1, 2, 3, 4])])
            ->assertRedirect($this->url());

        $this->assertSame(1000, $this->tournamentScore($this->players[0]));
    }

    public function test_another_organizer_and_a_player_are_refused(): void
    {
        $intruders = [
            $this->makeUser('orga.autre@example.test', 'orga_autre', Role::ORGANIZER_CODE),
            $this->players[0],
        ];

        foreach ($intruders as $intruder) {
            $this->actingAs($intruder)->get($this->url())
                ->assertRedirect(route('home'))->assertSessionHas('error_code', ErrorHandler::TOURNAMENT_FORBIDDEN);
            $this->actingAs($intruder)->post($this->url(), ['ranks' => $this->ranks([1, 2, 3, 4])])
                ->assertRedirect(route('home'));
        }

        $this->assertSame(0, TournamentRanking::count());
    }

    public function test_results_cannot_be_recorded_before_the_tournament_starts(): void
    {
        $this->tournament->date_debut = now()->addDay();
        $this->tournament->save();

        $this->actingAs($this->organizer)->get($this->url())->assertOk()->assertSee('pas encore commencé');
        $this->actingAs($this->organizer)->post($this->url(), ['ranks' => $this->ranks([1, 2, 3, 4])])
            ->assertSessionHas('error_code', ErrorHandler::TOURNAMENT_NOT_STARTED);

        $this->assertSame(0, TournamentRanking::count());
    }

    public function test_invalid_rankings_are_rejected(): void
    {
        $outsider = $this->makeUser('externe@example.test', 'externe', Role::USER_CODE);
        $cancelled = $this->makeUser('annule@example.test', 'annule', Role::USER_CODE);
        $this->register($cancelled, $this->tournament, RegistrationStatus::CANCELLED);

        $invalid = [
            'rang en double' => $this->ranks([1, 1, 2, 3]),
            'rang trop grand' => $this->ranks([1, 2, 3, 5]),
            'participant oublié' => array_slice($this->ranks([1, 2, 3, 4]), 0, 3, true),
            'joueur hors tournoi' => [...$this->ranks([1, 2, 3, 4]), $outsider->id => 5],
            'inscription annulée' => [...$this->ranks([1, 2, 3, 4]), $cancelled->id => 5],
        ];

        foreach ($invalid as $case => $ranks) {
            $this->actingAs($this->organizer)->postJson($this->url(), ['ranks' => $ranks])
                ->assertUnprocessable();
        }

        $this->assertSame(0, TournamentRanking::count(), 'Aucun cas invalide ne doit enregistrer de résultat.');
    }

    public function test_the_leaderboard_shows_players_by_category_points(): void
    {
        app(RankingService::class)->recordResults($this->tournament, $this->ranks([1, 2, 3, 4]));
        $categoryId = (string) DB::table('categorie')->where('id', $this->tournament->categorie_id)->value('categorie_parent_id');

        $this->actingAs($this->players[0])->get(route('leaderboard', ['categorie' => $categoryId]))->assertOk()
            ->assertViewHas('leaderboard', fn ($players) => $players[0]['player'] === $this->players[0]->nom_utilisateur
                && $players[0]['points'] === 1000 && count($players) === 4);
    }

    private function url(): string
    {
        return route('tournament.results', ['id' => $this->tournament->id]);
    }

    /** @param  list<int>  $positions  Rang de chaque joueur de $this->players, dans l’ordre. */
    private function ranks(array $positions): array
    {
        $ranks = [];
        foreach ($positions as $index => $rank) {
            $ranks[$this->players[$index]->id] = $rank;
        }

        return $ranks;
    }

    private function tournamentScore(User $player): int
    {
        return (int) TournamentRanking::where('tournoi_id', $this->tournament->id)
            ->where('utilisateur_id', $player->id)->value('score');
    }

    private function makeUser(string $email, string $username, string $roleCode): User
    {
        $user = new User([
            'nom_utilisateur' => $username,
            'email' => $email,
            'mot_de_passe_hash' => Hash::make('Password123!'),
            'date_naissance' => '1995-01-01',
            'numero_telephone' => '0600000000',
        ]);
        $user->role()->associate(Role::where('code', $roleCode)->firstOrFail());
        $user->save();

        return $user->refresh();
    }

    private function makeTournament(User $organizer, mixed $start, string $name = 'Tournoi à classer'): Tournament
    {
        $tournament = new Tournament([
            'nom' => $name,
            'date_debut' => $start,
            'date_fin' => $start->copy()->addHours(4),
            'date_limite_inscription' => $start->copy()->subDay(),
            'nombre_max_participants' => 8,
            'categorie_id' => DB::table('categorie')->whereNotNull('categorie_parent_id')->value('id'),
            'statut_id' => DB::table('statut_tournoi')->where('code', 'EN_COURS')->value('id'),
        ]);
        $tournament->organizer()->associate($organizer);
        $tournament->save();

        return $tournament->refresh();
    }

    private function register(User $player, Tournament $tournament, string $statusCode): void
    {
        $registration = new TournamentRegistration;
        $registration->user()->associate($player);
        $registration->tournament()->associate($tournament);
        $registration->status()->associate(RegistrationStatus::where('code', $statusCode)->firstOrFail());
        $registration->date_inscription = now();
        $registration->save();
    }
}
