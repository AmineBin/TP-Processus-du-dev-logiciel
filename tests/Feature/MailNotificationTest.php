<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Les e-mails passent par notify() : le modèle User doit être notifiable. */
class MailNotificationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Base SQLite en mémoire, comme les autres tests d'intégration.
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Artisan::call('migrate', ['--force' => true]);
        $this->seed(DatabaseSeeder::class);
        Notification::fake();
    }

    public function test_forgot_password_sends_the_reset_link(): void
    {
        $user = User::where('email', 'test@example.com')->firstOrFail();

        $this->post(route('password.email'), ['email' => $user->email])->assertRedirect();

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_resend_verification_sends_the_confirmation_link(): void
    {
        $user = User::where('email', 'test@example.com')->firstOrFail();
        $user->forceFill(['email_verified_at' => null])->save();

        $this->post(route('verification.send'), ['email' => $user->email])->assertRedirect();

        Notification::assertSentTo($user, VerifyEmail::class);
    }
}
