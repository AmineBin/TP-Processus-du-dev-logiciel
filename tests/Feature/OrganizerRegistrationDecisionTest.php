<?php

namespace Tests\Feature;

use App\Actions\Registrations\DecideTournamentRegistration;
use App\Exceptions\RegistrationDecisionException;
use App\Models\RegistrationStatus;
use App\Models\Role;
use App\Models\Tournament;
use App\Models\TournamentRegistration;
use App\Models\User;
use App\Support\ErrorHandler;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Décisions de l’organisateur sur les inscriptions de ses propres tournois. */
class OrganizerRegistrationDecisionTest extends TestCase
{
    private const PAGE = '/organizer/registrations';

    private User $organizer;

    private User $otherOrganizer;

    private User $player;

    private Tournament $tournament;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Artisan::call('migrate', ['--force' => true]);
        $this->seed(DatabaseSeeder::class);

        $this->organizer = $this->makeOrganizer('orga.un@example.test', 'orga_un');
        $this->otherOrganizer = $this->makeOrganizer('orga.deux@example.test', 'orga_deux');
        $this->player = User::where('email', 'test@example.com')->firstOrFail();
        $this->tournament = $this->makeTournament($this->organizer);
    }

    public function test_only_the_owning_organizer_sees_the_pending_signup(): void
    {
        $registration = $this->registration($this->player, $this->tournament);

        $this->actingAs($this->organizer)->get(self::PAGE)->assertOk()
            ->assertSee($this->player->email)
            ->assertSee($this->tournament->nom)
            ->assertSee(route('organizer.registrations.confirm', $registration->id), false)
            ->assertSee(route('organizer.registrations.reject', $registration->id), false);

        $this->actingAs($this->otherOrganizer)->get(self::PAGE)->assertOk()
            ->assertDontSee($this->player->email)
            ->assertSee('Aucune inscription à afficher pour ce statut.');
    }

    public function test_confirming_moves_the_signup_to_confirmed(): void
    {
        $registration = $this->registration($this->player, $this->tournament);

        $this->actingAs($this->organizer)
            ->post(route('organizer.registrations.confirm', $registration->id))
            ->assertRedirect(route('organizer.registrations'))
            ->assertSessionHas('success', 'Inscription confirmée.');

        $this->assertSame(RegistrationStatus::CONFIRMED, $registration->refresh()->status->code);
        $this->assertTrue($registration->isActive());
    }

    public function test_rejecting_cancels_the_signup_and_frees_the_slot(): void
    {
        $registration = $this->registration($this->player, $this->tournament);

        $this->actingAs($this->organizer)
            ->post(route('organizer.registrations.reject', $registration->id))
            ->assertRedirect(route('organizer.registrations'))
            ->assertSessionHas('success', 'Inscription refusée.');

        $registration->refresh();
        $this->assertSame(RegistrationStatus::CANCELLED, $registration->status->code);
        $this->assertTrue($registration->isCancelled());
        $this->assertFalse($registration->isActive());
        $this->assertSame(0, $this->tournament->registrations()->active()->count());
    }

    public function test_an_organizer_cannot_decide_on_another_organizers_tournament(): void
    {
        $registration = $this->registration($this->player, $this->tournament);

        foreach (['confirm', 'reject'] as $action) {
            $this->actingAs($this->otherOrganizer)
                ->post(route('organizer.registrations.'.$action, $registration->id))
                ->assertRedirect(route('organizer.registrations'))
                ->assertSessionHas('error_code', ErrorHandler::REGISTRATION_NOT_OWNED);
        }

        $this->assertSame(RegistrationStatus::PENDING, $registration->refresh()->status->code);
    }

    public function test_players_and_guests_cannot_reach_the_decision_routes(): void
    {
        $registration = $this->registration($this->player, $this->tournament);

        $this->post(route('organizer.registrations.confirm', $registration->id))->assertRedirect('/login');
        $this->actingAs($this->player)->post(route('organizer.registrations.confirm', $registration->id))
            ->assertRedirect('/home')->assertSessionHas('error_code', ErrorHandler::TOURNAMENT_FORBIDDEN);

        $this->assertSame(RegistrationStatus::PENDING, $registration->refresh()->status->code);
    }

    public function test_a_signup_cannot_be_decided_twice(): void
    {
        $registration = $this->registration($this->player, $this->tournament);

        $this->actingAs($this->organizer)->post(route('organizer.registrations.confirm', $registration->id))
            ->assertRedirect(route('organizer.registrations'));

        $this->actingAs($this->organizer)->post(route('organizer.registrations.reject', $registration->id))
            ->assertRedirect(route('organizer.registrations'))
            ->assertSessionHas('error_code', ErrorHandler::REGISTRATION_ALREADY_DECIDED);

        $this->assertSame(RegistrationStatus::CONFIRMED, $registration->refresh()->status->code);
    }

    public function test_an_unknown_registration_redirects_instead_of_crashing(): void
    {
        $this->actingAs($this->organizer)->post(route('organizer.registrations.confirm', 99999))
            ->assertRedirect(route('organizer.registrations'))
            ->assertSessionHas('error_code', ErrorHandler::REGISTRATION_NOT_FOUND);
    }

    public function test_the_status_filter_shows_history_and_rejects_unknown_values(): void
    {
        $confirmed = $this->registration($this->player, $this->tournament, RegistrationStatus::CONFIRMED);
        $pendingUser = User::where('email', 'admin@example.com')->firstOrFail();
        $pending = $this->registration($pendingUser, $this->tournament);

        $this->actingAs($this->organizer)->get(self::PAGE.'?status='.RegistrationStatus::CONFIRMED)
            ->assertOk()->assertSee($this->player->email)->assertDontSee($pendingUser->email);

        // Une valeur arbitraire retombe sur la file d’attente.
        $this->actingAs($this->organizer)->get(self::PAGE.'?status=DROP')
            ->assertOk()->assertSee($pendingUser->email);

        $this->assertSame(RegistrationStatus::CONFIRMED, $confirmed->refresh()->status->code);
        $this->assertSame(RegistrationStatus::PENDING, $pending->refresh()->status->code);
    }

    public function test_a_decided_signup_no_longer_offers_action_buttons(): void
    {
        $registration = $this->registration($this->player, $this->tournament, RegistrationStatus::CONFIRMED);

        $this->actingAs($this->organizer)->get(self::PAGE.'?status='.RegistrationStatus::CONFIRMED)
            ->assertOk()
            ->assertDontSee(route('organizer.registrations.confirm', $registration->id), false)
            ->assertDontSee(route('organizer.registrations.reject', $registration->id), false);
    }

    public function test_a_disabled_organizer_is_refused_outside_http_too(): void
    {
        $registration = $this->registration($this->player, $this->tournament);
        $this->organizer->est_actif = false;
        $this->organizer->save();

        try {
            (new DecideTournamentRegistration)->confirm((string) $registration->id, $this->organizer);
            $this->fail('Un organisateur désactivé ne doit pas pouvoir décider.');
        } catch (RegistrationDecisionException $exception) {
            $this->assertSame(ErrorHandler::TOURNAMENT_FORBIDDEN, $exception->errorCode);
            $this->assertSame(403, $exception->httpStatus);
        }

        $this->assertSame(RegistrationStatus::PENDING, $registration->refresh()->status->code);
    }

    public function test_the_action_forms_carry_a_csrf_token(): void
    {
        $registration = $this->registration($this->player, $this->tournament);

        $html = $this->actingAs($this->organizer)->get(self::PAGE)->assertOk()->getContent();

        // Le total inclut la déconnexion de la navigation : on vise les deux actions.
        foreach (['confirm', 'reject'] as $action) {
            $this->assertStringContainsString(
                'action="'.route('organizer.registrations.'.$action, $registration->id).'"',
                $html,
            );
        }
        $this->assertSame(3, substr_count($html, 'name="_token"'));
        $this->assertStringContainsString(csrf_token(), $html);
    }

    private function makeOrganizer(string $email, string $username): User
    {
        $user = new User([
            'nom_utilisateur' => $username,
            'email' => $email,
            'mot_de_passe_hash' => Hash::make('Password123!'),
            'prenom' => 'Orga',
            'nom' => 'Test',
            'date_naissance' => '1990-01-01',
            'numero_telephone' => '0600000000',
        ]);
        $user->role()->associate(Role::where('code', Role::ORGANIZER_CODE)->firstOrFail());
        $user->est_actif = true;
        $user->save();

        return $user->refresh();
    }

    private function makeTournament(User $organizer): Tournament
    {
        $tournament = new Tournament([
            'nom' => 'Tournoi de decision',
            'description' => 'Tournoi dedie aux tests de decision.',
            'regles' => 'Regles de test.',
            'date_debut' => now()->addDays(20),
            'date_fin' => now()->addDays(21),
            'date_limite_inscription' => now()->addDays(10),
            'nombre_max_participants' => 8,
            'categorie_id' => DB::table('categorie')->whereNotNull('categorie_parent_id')->value('id'),
            'statut_id' => DB::table('statut_tournoi')->where('code', 'A_VENIR')->value('id'),
        ]);
        $tournament->organizer()->associate($organizer);
        $tournament->save();

        return $tournament->refresh();
    }

    private function registration(
        User $user,
        Tournament $tournament,
        string $statusCode = RegistrationStatus::PENDING,
    ): TournamentRegistration {
        $registration = new TournamentRegistration;
        $registration->user()->associate($user);
        $registration->tournament()->associate($tournament);
        $registration->status()->associate(RegistrationStatus::where('code', $statusCode)->firstOrFail());
        $registration->date_inscription = now();
        $registration->save();

        return $registration->refresh();
    }
}
