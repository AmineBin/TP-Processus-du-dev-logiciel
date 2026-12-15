<?php

namespace Tests\Feature;

use App\Models\Tournament;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Rôle visible dans la navigation et tri par défaut de la liste des tournois. */
class RoleBadgeAndSortTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Artisan::call('migrate', ['--force' => true]);
        $this->seed(DatabaseSeeder::class);
    }

    public function test_the_navigation_shows_the_role_of_the_connected_account(): void
    {
        $this->actingAs(User::where('email', 'admin@example.com')->firstOrFail())->get('/home')
            ->assertSee('role-admin', false)->assertSee('<span class="role-badge">Admin</span>', false);

        $this->actingAs(User::where('email', 'test@example.com')->firstOrFail())->get('/home')
            ->assertSee('role-utilisateur', false)->assertSee('<span class="role-badge">Joueur</span>', false);
    }

    public function test_upcoming_tournaments_come_before_finished_ones(): void
    {
        $base = Tournament::firstOrFail();
        $make = function (string $name, int $days) use ($base): void {
            $copy = $base->replicate();
            $copy->nom = $name;
            $copy->date_debut = now()->addDays($days);
            $copy->date_fin = now()->addDays($days)->addHours(4);
            $copy->save();
        };
        $make('Passé ancien', -30);
        $make('Passé récent', -2);
        $make('Bientôt', 1);

        $noms = $this->actingAs(User::where('email', 'test@example.com')->firstOrFail())
            ->get('/sport')->assertOk()->viewData('tournois')->pluck('nom')->all();

        $this->assertSame('Bientôt', $noms[0]);
        $this->assertSame(['Passé récent', 'Passé ancien'], array_slice($noms, -2));
    }
}
