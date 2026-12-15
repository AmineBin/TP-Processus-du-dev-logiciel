<?php

namespace Tests\Feature;

use App\Models\OrganizerRequest;
use App\Models\Role;
use App\Models\User;
use App\Support\ErrorHandler;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Panel Blade : accès réservé aux admins, et actions branchées sur les Actions métier. */
class AdminPanelTest extends TestCase
{
    private const PANEL = '/admin-panel';

    private User $admin;

    private User $player;

    private int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Artisan::call('migrate', ['--force' => true]);
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->player = User::where('email', 'test@example.com')->firstOrFail();
    }

    public function test_guests_and_non_admins_cannot_reach_the_panel(): void
    {
        $this->get(self::PANEL)->assertRedirect('/login');

        $this->actingAs($this->player)->get(self::PANEL)
            ->assertRedirect(route('home'))->assertSessionHas('error_code', ErrorHandler::ADMIN_REQUIRED);

        $this->actingAs($this->admin)->get(self::PANEL)->assertOk();
    }

    public function test_the_panel_lists_real_pending_requests_and_never_the_hash(): void
    {
        $application = $this->application();

        $this->actingAs($this->admin)->get(self::PANEL)->assertOk()
            ->assertSee('candidat'.$this->sequence.'@example.test')
            ->assertSee('Camille Dupont')
            ->assertSee(route('admin.panel.approve', $application->id), false)
            ->assertSee(route('admin.panel.reject', $application->id), false)
            ->assertDontSee($application->mot_de_passe_hash, false)
            // Le mock livré par le front ne doit plus apparaître.
            ->assertDontSee('alice.martin@example.com');
    }

    public function test_the_panel_shows_an_empty_state_when_nothing_is_pending(): void
    {
        $this->actingAs($this->admin)->get(self::PANEL)->assertOk()
            ->assertSee('Aucune demande à afficher pour ce statut.');
    }

    public function test_approving_from_the_panel_creates_the_organizer_account(): void
    {
        $application = $this->application();

        $this->actingAs($this->admin)
            ->post(route('admin.panel.approve', $application->id))
            ->assertRedirect(route('admin.panel'))
            ->assertSessionHas('success', 'Demande approuvée, compte organisateur créé.');

        $application->refresh();
        $this->assertSame(OrganizerRequest::APPROVED, $application->statut);
        $this->assertSame($this->admin->id, $application->traite_par);
        $this->assertNotNull($application->utilisateur_cree_id);

        $created = User::findOrFail($application->utilisateur_cree_id);
        $this->assertSame(Role::ORGANIZER_CODE, $created->role->code);
        $this->assertTrue($created->isOrganizer());
        $this->assertSame('', $application->mot_de_passe_hash);
    }

    public function test_rejecting_from_the_panel_stores_the_reason_and_creates_no_account(): void
    {
        $application = $this->application();
        $before = User::count();

        $this->actingAs($this->admin)
            ->post(route('admin.panel.reject', $application->id), ['reason' => 'Dossier incomplet.'])
            ->assertRedirect(route('admin.panel'))
            ->assertSessionHas('success', 'Demande refusée.');

        $application->refresh();
        $this->assertSame(OrganizerRequest::REJECTED, $application->statut);
        $this->assertSame('Dossier incomplet.', $application->motif_refus);
        $this->assertNull($application->utilisateur_cree_id);
        $this->assertSame($before, User::count());
    }

    public function test_rejecting_without_a_reason_returns_to_the_panel_with_an_error(): void
    {
        $application = $this->application();

        $this->actingAs($this->admin)
            ->post(route('admin.panel.reject', $application->id), [])
            ->assertRedirect(route('admin.panel'))
            ->assertSessionHasErrors('reason');

        $this->assertSame(OrganizerRequest::PENDING, $application->refresh()->statut);
    }

    public function test_a_non_admin_cannot_approve_or_reject(): void
    {
        $application = $this->application();

        $this->actingAs($this->player)->post(route('admin.panel.approve', $application->id))
            ->assertRedirect(route('home'))->assertSessionHas('error_code', ErrorHandler::ADMIN_REQUIRED);
        $this->actingAs($this->player)->post(route('admin.panel.reject', $application->id), ['reason' => 'Non.'])
            ->assertRedirect(route('home'))->assertSessionHas('error_code', ErrorHandler::ADMIN_REQUIRED);

        $this->assertSame(OrganizerRequest::PENDING, $application->refresh()->statut);
    }

    public function test_processing_the_same_request_twice_is_reported_as_a_conflict(): void
    {
        $application = $this->application();

        $this->actingAs($this->admin)->post(route('admin.panel.approve', $application->id))
            ->assertRedirect(route('admin.panel'));

        $this->actingAs($this->admin)->post(route('admin.panel.approve', $application->id))
            ->assertRedirect(route('admin.panel'))
            ->assertSessionHas('error_code', ErrorHandler::ORGANIZER_REQUEST_ALREADY_PROCESSED);
    }

    public function test_an_unknown_request_redirects_to_the_panel_instead_of_crashing(): void
    {
        $this->actingAs($this->admin)->post(route('admin.panel.approve', 99999))
            ->assertRedirect(route('admin.panel'))
            ->assertSessionHas('error_code', ErrorHandler::ORGANIZER_REQUEST_NOT_FOUND);
    }

    public function test_the_status_filter_only_accepts_known_statuses(): void
    {
        $pending = $this->application();
        $rejected = $this->application([], OrganizerRequest::REJECTED);

        $this->actingAs($this->admin)->get(self::PANEL.'?status='.OrganizerRequest::REJECTED)
            ->assertOk()->assertSee($rejected->email)->assertDontSee($pending->email);

        // Un statut arbitraire retombe sur la file d’attente, sans requête SQL hasardeuse.
        $this->actingAs($this->admin)->get(self::PANEL.'?status=DROP')
            ->assertOk()->assertSee($pending->email)->assertDontSee($rejected->email);
    }

    public function test_the_panel_ignores_requests_for_other_roles(): void
    {
        $application = $this->application();
        $application->requestedRole()->associate(Role::where('code', Role::ADMIN_CODE)->firstOrFail());
        $application->save();

        $this->actingAs($this->admin)->get(self::PANEL)->assertOk()->assertDontSee($application->email);
    }

    public function test_the_action_forms_post_with_a_csrf_token_and_a_reason_field(): void
    {
        $this->application();

        $application = OrganizerRequest::forOrganizers()->pending()->firstOrFail();
        $html = $this->actingAs($this->admin)->get(self::PANEL)->assertOk()->getContent();

        // Sans jeton, VerifyCsrfToken rejetterait les deux actions en production.
        // Le total de la page inclut la déconnexion : on compte les formulaires d'action.
        foreach (['approve', 'reject'] as $action) {
            $this->assertStringContainsString(
                'action="'.route('admin.panel.'.$action, $application->id).'"',
                $html,
            );
        }
        $this->assertSame(3, substr_count($html, 'name="_token"'));
        $this->assertStringContainsString('name="reason"', $html);
        $this->assertStringContainsString('method="POST"', $html);
        $this->assertStringContainsString(csrf_token(), $html);
    }

    private function application(array $attributes = [], string $status = OrganizerRequest::PENDING): OrganizerRequest
    {
        $index = ++$this->sequence;
        $application = new OrganizerRequest([
            'nom_utilisateur' => 'candidat_'.$index,
            'email' => 'candidat'.$index.'@example.test',
            'mot_de_passe_hash' => Hash::make('Password123!'),
            'prenom' => 'Camille', 'nom' => 'Dupont',
            'numero_telephone' => '0612345678', 'date_naissance' => '2000-01-01',
            ...$attributes,
        ]);
        $application->requestedRole()->associate(Role::where('code', Role::ORGANIZER_CODE)->firstOrFail());
        $application->statut = $status;
        $application->save();

        return $application->refresh();
    }
}
