<?php

namespace Tests\Feature;

use App\Models\RegistrationStatus;
use App\Models\Role;
use App\Models\Tournament;
use App\Models\TournamentRegistration;
use App\Models\TournamentStatus;
use App\Models\User;
use App\Support\ErrorHandler;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Liste des inscrits d’un tournoi et exclusion d’un participant. */
class TournamentParticipantsTest extends TestCase
{
    private User $organizer;

    private User $otherOrganizer;

    private User $admin;

    private User $player;

    private Tournament $tournament;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Artisan::call('migrate', ['--force' => true]);
        $this->seed(DatabaseSeeder::class);

        $this->organizer = $this->makeOrganizer('orga.liste@example.test', 'orga_liste');
        $this->otherOrganizer = $this->makeOrganizer('orga.autre@example.test', 'orga_autre');
        $this->admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->player = User::where('email', 'test@example.com')->firstOrFail();
        $this->tournament = $this->makeTournament($this->organizer);
    }

    private function url(array $query = []): string
    {
        return route('tournament.participants', ['id' => $this->tournament->id, ...$query]);
    }

    public function test_the_owning_organizer_sees_the_roster(): void
    {
        $this->registration($this->player, RegistrationStatus::CONFIRMED);

        $this->actingAs($this->organizer)->get($this->url())->assertOk()
            ->assertSee($this->tournament->nom)
            ->assertSee($this->player->email)
            ->assertSee($this->player->nom_utilisateur)
            ->assertSee(RegistrationStatus::CONFIRMED);
    }

    public function test_the_organizer_cannot_register_for_their_tournament(): void
    {
        $this->actingAs($this->organizer)->get(route('tournament.registration', ['id' => $this->tournament->id]))
            ->assertOk()->assertSee('Vue d’ensemble')->assertDontSee('Confirmer mon inscription');

        $this->postJson(route('tournament.registration.store', ['id' => $this->tournament->id]))
            ->assertForbidden()->assertJsonPath('code', ErrorHandler::TOURNAMENT_ORGANIZER_CANNOT_REGISTER);

        $this->assertDatabaseMissing('inscription', [
            'tournoi_id' => $this->tournament->id,
            'utilisateur_id' => $this->organizer->id,
        ]);
    }

    public function test_finishing_a_tournament_awards_points_to_active_participants_once(): void
    {
        $this->registration($this->player, RegistrationStatus::CONFIRMED);
        $this->registration($this->admin, RegistrationStatus::PENDING);
        $this->registration($this->otherOrganizer, RegistrationStatus::CANCELLED);

        foreach ([$this->player, $this->admin, $this->otherOrganizer] as $user) {
            DB::table('classement_general')->insert(['utilisateur_id' => $user->id, 'score' => 500]);
            DB::table('classement_tournoi')->insert([
                'tournoi_id' => $this->tournament->id,
                'utilisateur_id' => $user->id,
                'score' => 500,
            ]);
        }

        $route = route('tournament.close', ['id' => $this->tournament->id]);
        $this->actingAs($this->organizer)->post($route, [
            'resultat' => TournamentStatus::TERMINE,
            'gagnant_id' => $this->player->id,
        ])->assertRedirect($this->url())->assertSessionHas('success', 'Tournoi terminé et points attribués.');

        $this->assertDatabaseHas('tournoi', [
            'id' => $this->tournament->id,
            'gagnant_id' => $this->player->id,
        ]);
        $this->assertSame(700, DB::table('classement_general')->where('utilisateur_id', $this->player->id)->value('score'));
        $this->assertSame(350, DB::table('classement_general')->where('utilisateur_id', $this->admin->id)->value('score'));
        $this->assertSame(500, DB::table('classement_general')->where('utilisateur_id', $this->otherOrganizer->id)->value('score'));
        $this->assertSame(700, DB::table('classement_tournoi')->where('utilisateur_id', $this->player->id)->value('score'));
        $this->assertSame(350, DB::table('classement_tournoi')->where('utilisateur_id', $this->admin->id)->value('score'));
        $this->assertSame(500, DB::table('classement_tournoi')->where('utilisateur_id', $this->otherOrganizer->id)->value('score'));

        $this->post($route, [
            'resultat' => TournamentStatus::TERMINE,
            'gagnant_id' => $this->player->id,
        ])->assertRedirect($this->url())->assertSessionHas('error_code', ErrorHandler::TOURNAMENT_ALREADY_CLOSED);
        $this->assertSame(700, DB::table('classement_general')->where('utilisateur_id', $this->player->id)->value('score'));

        $this->actingAs($this->otherOrganizer)
            ->postJson(route('tournament.registration.store', ['id' => $this->tournament->id]))
            ->assertConflict()->assertJsonPath('code', ErrorHandler::TOURNAMENT_REGISTRATION_CLOSED);
    }

    public function test_cancelling_a_tournament_does_not_change_points(): void
    {
        $this->registration($this->player, RegistrationStatus::CONFIRMED);
        DB::table('classement_general')->insert(['utilisateur_id' => $this->player->id, 'score' => 500]);

        $this->actingAs($this->organizer)->post(route('tournament.close', ['id' => $this->tournament->id]), [
            'resultat' => TournamentStatus::ANNULE,
        ])->assertRedirect($this->url())->assertSessionHas('success', 'Tournoi annulé.');

        $this->assertSame(TournamentStatus::ANNULE, $this->tournament->refresh()->status->code);
        $this->assertNull($this->tournament->gagnant_id);
        $this->assertSame(500, DB::table('classement_general')->where('utilisateur_id', $this->player->id)->value('score'));
    }

    public function test_only_the_owner_can_close_and_the_winner_must_be_active(): void
    {
        $this->registration($this->player, RegistrationStatus::CONFIRMED);
        $route = route('tournament.close', ['id' => $this->tournament->id]);

        $this->actingAs($this->otherOrganizer)->post($route, [
            'resultat' => TournamentStatus::ANNULE,
        ])->assertRedirect($this->url())->assertSessionHas('error_code', ErrorHandler::TOURNAMENT_CLOSE_FORBIDDEN);

        $this->actingAs($this->organizer)->post($route, [
            'resultat' => TournamentStatus::TERMINE,
            'gagnant_id' => $this->admin->id,
        ])->assertRedirect($this->url())->assertSessionHas('error_code', ErrorHandler::TOURNAMENT_CLOSE_WINNER_INVALID);

        $this->post($route, ['resultat' => TournamentStatus::TERMINE])
            ->assertRedirect($this->url())->assertSessionHas('error_code', ErrorHandler::TOURNAMENT_CLOSE_WINNER_REQUIRED);
        $this->assertFalse($this->tournament->refresh()->isClosed());
    }

    public function test_a_tournament_with_one_active_participant_cannot_be_finished(): void
    {
        $this->registration($this->player, RegistrationStatus::CONFIRMED);

        $this->actingAs($this->organizer)->post(route('tournament.close', ['id' => $this->tournament->id]), [
            'resultat' => TournamentStatus::TERMINE,
            'gagnant_id' => $this->player->id,
        ])->assertRedirect($this->url())
            ->assertSessionHas('error_code', ErrorHandler::TOURNAMENT_CLOSE_INSUFFICIENT_PARTICIPANTS);

        $this->assertFalse($this->tournament->refresh()->isClosed());
    }

    public function test_an_admin_sees_any_roster(): void
    {
        $this->registration($this->player, RegistrationStatus::CONFIRMED);

        $this->actingAs($this->admin)->get($this->url())->assertOk()
            ->assertSee($this->player->email);
    }

    public function test_another_organizer_and_a_player_are_refused(): void
    {
        $this->registration($this->player, RegistrationStatus::CONFIRMED);

        foreach ([$this->otherOrganizer, $this->player] as $intruder) {
            $this->actingAs($intruder)->get($this->url())
                ->assertRedirect(route('home'))
                ->assertSessionHas('error_code', ErrorHandler::TOURNAMENT_FORBIDDEN);
        }
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get($this->url())->assertRedirect('/login');
    }

    public function test_an_unknown_tournament_returns_404(): void
    {
        $this->actingAs($this->admin)
            ->get(route('tournament.participants', ['id' => 99999]))->assertNotFound();
    }

    public function test_the_roster_counts_only_active_registrations_as_taken_seats(): void
    {
        $this->registration($this->player, RegistrationStatus::CONFIRMED);
        $this->registration($this->admin, RegistrationStatus::PENDING);
        $this->registration($this->otherOrganizer, RegistrationStatus::CANCELLED);

        // 8 places, 2 actives (confirmée + en attente) : l’annulée ne compte pas.
        $this->actingAs($this->organizer)->get($this->url())->assertOk()
            ->assertSee('2 places occupées')
            ->assertSee('6 restante(s)');
    }

    public function test_the_status_filter_narrows_the_roster(): void
    {
        $this->registration($this->player, RegistrationStatus::CONFIRMED);
        $this->registration($this->admin, RegistrationStatus::PENDING);

        $this->actingAs($this->organizer)->get($this->url(['statut' => RegistrationStatus::PENDING]))
            ->assertOk()->assertSee($this->admin->email)->assertDontSee($this->player->email);

        // Un statut inconnu affiche la liste complète plutôt qu’une erreur.
        $this->actingAs($this->organizer)->get($this->url(['statut' => 'DROP']))
            ->assertOk()->assertSee($this->admin->email)->assertSee($this->player->email);
    }

    public function test_the_organizer_can_remove_a_confirmed_participant(): void
    {
        $registration = $this->registration($this->player, RegistrationStatus::CONFIRMED);

        $this->actingAs($this->organizer)->post(route('tournament.participants.remove', [
            'id' => $this->tournament->id, 'registrationId' => $registration->id,
        ]))->assertRedirect($this->url())->assertSessionHas('success', 'Participant retiré du tournoi.');

        $registration->refresh();
        $this->assertSame(RegistrationStatus::CANCELLED, $registration->status->code);
        $this->assertSame(0, $this->tournament->registrations()->active()->count());
    }

    public function test_an_admin_can_remove_a_participant_from_any_tournament(): void
    {
        $registration = $this->registration($this->player, RegistrationStatus::PENDING);

        $this->actingAs($this->admin)->post(route('tournament.participants.remove', [
            'id' => $this->tournament->id, 'registrationId' => $registration->id,
        ]))->assertRedirect($this->url());

        $this->assertSame(RegistrationStatus::CANCELLED, $registration->refresh()->status->code);
    }

    public function test_removing_twice_is_reported_as_already_decided(): void
    {
        $registration = $this->registration($this->player, RegistrationStatus::CONFIRMED);
        $route = route('tournament.participants.remove', [
            'id' => $this->tournament->id, 'registrationId' => $registration->id,
        ]);

        $this->actingAs($this->organizer)->post($route)->assertRedirect($this->url());
        $this->actingAs($this->organizer)->post($route)->assertRedirect($this->url())
            ->assertSessionHas('error_code', ErrorHandler::REGISTRATION_ALREADY_DECIDED);
    }

    public function test_a_registration_of_another_tournament_cannot_be_removed_from_this_page(): void
    {
        $other = $this->makeTournament($this->organizer, 'Second tournoi');
        $registration = new TournamentRegistration;
        $registration->user()->associate($this->player);
        $registration->tournament()->associate($other);
        $registration->status()->associate(RegistrationStatus::where('code', RegistrationStatus::CONFIRMED)->firstOrFail());
        $registration->date_inscription = now();
        $registration->save();

        $this->actingAs($this->organizer)->post(route('tournament.participants.remove', [
            'id' => $this->tournament->id, 'registrationId' => $registration->id,
        ]))->assertRedirect($this->url())
            ->assertSessionHas('error_code', ErrorHandler::REGISTRATION_NOT_FOUND);

        // L’inscription de l’autre tournoi reste intacte.
        $this->assertSame(RegistrationStatus::CONFIRMED, $registration->refresh()->status->code);
    }

    public function test_another_organizer_cannot_remove_a_participant(): void
    {
        $registration = $this->registration($this->player, RegistrationStatus::CONFIRMED);

        $this->actingAs($this->otherOrganizer)->post(route('tournament.participants.remove', [
            'id' => $this->tournament->id, 'registrationId' => $registration->id,
        ]))->assertRedirect($this->url())
            ->assertSessionHas('error_code', ErrorHandler::REGISTRATION_NOT_OWNED);

        $this->assertSame(RegistrationStatus::CONFIRMED, $registration->refresh()->status->code);
    }

    public function test_a_player_cannot_remove_a_participant(): void
    {
        $registration = $this->registration($this->player, RegistrationStatus::CONFIRMED);

        $this->actingAs($this->player)->post(route('tournament.participants.remove', [
            'id' => $this->tournament->id, 'registrationId' => $registration->id,
        ]))->assertRedirect($this->url())
            ->assertSessionHas('error_code', ErrorHandler::TOURNAMENT_FORBIDDEN);

        $this->assertSame(RegistrationStatus::CONFIRMED, $registration->refresh()->status->code);
    }

    public function test_a_cancelled_row_offers_no_remove_button(): void
    {
        $registration = $this->registration($this->player, RegistrationStatus::CANCELLED);

        $this->actingAs($this->organizer)->get($this->url())->assertOk()
            ->assertSee($this->player->email)
            ->assertDontSee(route('tournament.participants.remove', [
                'id' => $this->tournament->id, 'registrationId' => $registration->id,
            ]), false);
    }

    public function test_a_removed_player_frees_a_seat_and_can_register_again(): void
    {
        $registration = $this->registration($this->player, RegistrationStatus::CONFIRMED);

        $this->actingAs($this->organizer)->post(route('tournament.participants.remove', [
            'id' => $this->tournament->id, 'registrationId' => $registration->id,
        ]))->assertRedirect($this->url());

        // Le parcours d’inscription réutilise la ligne annulée, sans violer l’unicité.
        $this->actingAs($this->player)
            ->post(route('tournament.registration.store', ['id' => $this->tournament->id]))
            ->assertRedirect(route('tournament.registration', ['id' => $this->tournament->id]));

        $this->assertSame(RegistrationStatus::PENDING, $registration->refresh()->status->code);
        $this->assertSame(1, $this->tournament->registrations()->active()->count());
    }

    public function test_the_remove_forms_carry_a_csrf_token(): void
    {
        $this->registration($this->player, RegistrationStatus::CONFIRMED);

        $html = $this->actingAs($this->organizer)->get($this->url())->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'name="_token"'));
        $this->assertStringContainsString(csrf_token(), $html);
    }

    private function makeOrganizer(string $email, string $username): User
    {
        $user = new User([
            'nom_utilisateur' => $username,
            'email' => $email,
            'mot_de_passe_hash' => Hash::make('Password123!'),
            'prenom' => 'Orga',
            'nom' => 'Liste',
            'date_naissance' => '1990-01-01',
            'numero_telephone' => '0600000000',
        ]);
        $user->role()->associate(Role::where('code', Role::ORGANIZER_CODE)->firstOrFail());
        $user->est_actif = true;
        $user->save();

        return $user->refresh();
    }

    private function makeTournament(User $organizer, string $nom = 'Tournoi avec liste'): Tournament
    {
        $tournament = new Tournament([
            'nom' => $nom,
            'description' => 'Tournoi dedie aux tests de liste.',
            'regles' => 'Regles de test.',
            'date_debut' => now()->addDays(20),
            'date_fin' => now()->addDays(21),
            'date_limite_inscription' => now()->addDays(10),
            'nombre_max_participants' => 8,
            'categorie_id' => DB::table('categorie')->whereNotNull('categorie_parent_id')->value('id'),
            'statut_id' => DB::table('statut_tournoi')->value('id'),
        ]);
        $tournament->organizer()->associate($organizer);
        $tournament->save();

        return $tournament->refresh();
    }

    private function registration(User $user, string $statusCode): TournamentRegistration
    {
        $registration = new TournamentRegistration;
        $registration->user()->associate($user);
        $registration->tournament()->associate($this->tournament);
        $registration->status()->associate(RegistrationStatus::where('code', $statusCode)->firstOrFail());
        $registration->date_inscription = now();
        $registration->save();

        return $registration->refresh();
    }
}
