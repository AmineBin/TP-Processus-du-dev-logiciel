<?php

namespace Tests\Feature;

use App\Models\OrganizerRequest;
use App\Models\RegistrationStatus;
use App\Models\Role;
use App\Models\User;
use App\Support\ErrorHandler;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Le jeu de démo doit alimenter le panel admin et reproduire ses refus métier. */
class DemoSeederAdminPanelTest extends TestCase
{
    private const PANEL = '/admin-panel';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Artisan::call('migrate', ['--force' => true]);
        $this->seed(DemoSeeder::class);
        $this->admin = User::where('email', 'admin@example.com')->firstOrFail();
    }

    public function test_the_panel_queue_shows_every_seeded_pending_request(): void
    {
        $pending = OrganizerRequest::forOrganizers()->pending()->get();
        $this->assertCount(5, $pending);

        $response = $this->actingAs($this->admin)->get(self::PANEL)->assertOk();
        foreach ($pending as $application) {
            $response->assertSee($application->email);
        }
    }

    public function test_the_seeded_history_is_reachable_through_the_status_filter(): void
    {
        $this->actingAs($this->admin)->get(self::PANEL.'?status='.OrganizerRequest::APPROVED)
            ->assertOk()->assertSee('nadia.lefevre@example.test')
            ->assertSee(OrganizerRequest::APPROVED);

        $this->actingAs($this->admin)->get(self::PANEL.'?status='.OrganizerRequest::REJECTED)
            ->assertOk()->assertSee('marc.garnier@example.test')
            ->assertSee('Dossier incomplet', false);
    }

    public function test_the_seeded_approved_request_points_at_a_real_organizer_account(): void
    {
        $application = OrganizerRequest::where('email', 'nadia.lefevre@example.test')->firstOrFail();

        $this->assertSame(OrganizerRequest::APPROVED, $application->statut);
        $this->assertNotNull($application->utilisateur_cree_id);
        $this->assertSame('', $application->mot_de_passe_hash);

        $created = User::findOrFail($application->utilisateur_cree_id);
        $this->assertSame(Role::ORGANIZER_CODE, $created->role->code);
        $this->assertSame($this->admin->id, $application->traite_par);
    }

    public function test_the_seeded_rejected_request_created_no_account(): void
    {
        $application = OrganizerRequest::where('email', 'marc.garnier@example.test')->firstOrFail();

        $this->assertSame(OrganizerRequest::REJECTED, $application->statut);
        $this->assertNull($application->utilisateur_cree_id);
        $this->assertNotNull($application->motif_refus);
        $this->assertSame(0, User::where('email', 'marc.garnier@example.test')->count());
    }

    public function test_the_incomplete_fixture_is_refused_by_the_panel(): void
    {
        $application = OrganizerRequest::where('email', 'paul.henry@example.test')->firstOrFail();
        $this->assertNull($application->date_naissance);
        $this->assertNull($application->numero_telephone);

        $this->actingAs($this->admin)->post(route('admin.panel.approve', $application->id))
            ->assertRedirect(route('admin.panel'))
            ->assertSessionHas('error_code', ErrorHandler::ORGANIZER_REQUEST_INCOMPLETE);

        $this->assertSame(OrganizerRequest::PENDING, $application->refresh()->statut);
    }

    public function test_the_conflict_fixture_is_refused_without_touching_the_existing_account(): void
    {
        $application = OrganizerRequest::where('email', 'camille.dupont@example.test')->firstOrFail();
        $existing = User::where('email', 'camille.dupont@example.test')->firstOrFail();
        $before = $existing->role_id;

        $this->actingAs($this->admin)->post(route('admin.panel.approve', $application->id))
            ->assertRedirect(route('admin.panel'))
            ->assertSessionHas('error_code', ErrorHandler::ORGANIZER_REQUEST_ACCOUNT_CONFLICT);

        $this->assertSame(OrganizerRequest::PENDING, $application->refresh()->statut);
        // Le compte existant ne doit pas devenir organisateur par effet de bord.
        $this->assertSame($before, $existing->refresh()->role_id);
    }

    public function test_the_three_clean_fixtures_can_actually_be_approved(): void
    {
        foreach (['yasmine.bouhadi', 'thomas.girard', 'elena.rossi'] as $slug) {
            $application = OrganizerRequest::where('email', $slug.'@example.test')->firstOrFail();

            $this->actingAs($this->admin)->post(route('admin.panel.approve', $application->id))
                ->assertRedirect(route('admin.panel'))
                ->assertSessionHas('success', 'Demande approuvée, compte organisateur créé.');

            $this->assertSame(OrganizerRequest::APPROVED, $application->refresh()->statut);
            $this->assertTrue(User::findOrFail($application->utilisateur_cree_id)->isOrganizer());
        }
    }

    public function test_the_visitor_account_carries_one_registration_of_each_status(): void
    {
        $visitor = User::where('email', 'alexandre.morel@example.test')->firstOrFail();
        $codes = $visitor->registrations()->with('status')->get()
            ->map(fn ($registration) => $registration->status->code)->sort()->values()->all();

        $this->assertContains(RegistrationStatus::PENDING, $codes);
        $this->assertContains(RegistrationStatus::CONFIRMED, $codes);
        $this->assertContains(RegistrationStatus::CANCELLED, $codes);
    }

    public function test_the_demo_organizer_has_a_pending_signup_to_decide(): void
    {
        $organizer = User::where('email', 'julien.mercier@example.test')->firstOrFail();
        $visitor = User::where('email', 'alexandre.morel@example.test')->firstOrFail();

        $this->actingAs($organizer)->get('/organizer/registrations')->assertOk()
            ->assertSee($visitor->email)
            ->assertSee('Accepter')
            ->assertSee('Refuser');
    }

    public function test_the_seeder_is_idempotent(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertDatabaseCount('demande_inscription', 7);
        $this->assertSame(5, OrganizerRequest::forOrganizers()->pending()->count());
        $this->assertDatabaseCount('inscription', 49);
    }
}
