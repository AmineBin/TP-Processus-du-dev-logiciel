<?php

use App\Http\Controllers\Admin\OrganizerRequestController as AdminOrganizerRequestController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\OrganizerRegistrationController;
use App\Http\Controllers\OrganizerRequestController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\TournamentController;
use App\Http\Controllers\TournamentResultController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Demandes organisateur : routes web, session et CSRF existants, réponses JSON pour le frontend.
Route::middleware(['json', 'active'])->group(function (): void {
    Route::post('/organizer-requests', [OrganizerRequestController::class, 'store'])
        ->middleware(['guest', 'throttle:6,1,organizer-requests'])->name('organizer-requests.store');

    Route::prefix('admin/organizer-requests')->middleware(['auth', 'admin'])->name('admin.organizer-requests.')->group(function (): void {
        Route::get('/', [AdminOrganizerRequestController::class, 'index'])->name('index');
        Route::get('/{id}', [AdminOrganizerRequestController::class, 'show'])->whereNumber('id')->name('show');
        Route::post('/{id}/approve', [AdminOrganizerRequestController::class, 'approve'])->whereNumber('id')->name('approve');
        Route::post('/{id}/reject', [AdminOrganizerRequestController::class, 'reject'])->whereNumber('id')->name('reject');
    });
});

// Ce fichier ne déclare que les URL, leurs contrôleurs et les contrôles d’accès.
Route::middleware('active')->group(function (): void {
    Route::get('/', [UserController::class, 'index'])->name('index');

    Route::middleware('guest')->group(function (): void {
        Route::get('/login', [UserController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [UserController::class, 'login'])->middleware('throttle:6,1')->name('login.store');
        Route::get('/register', [UserController::class, 'showRegistrationForm'])->name('register');
        Route::post('/register', [UserController::class, 'register'])->name('register.store');

        // Mot de passe oublié
        Route::get('/mot-de-passe-oublie', [UserController::class, 'showForgotPasswordForm'])->name('password.request');
        Route::post('/mot-de-passe-oublie', [UserController::class, 'sendResetLink'])
            ->middleware('throttle:6,1')->name('password.email');
        Route::get('/reinitialiser-mot-de-passe/{token}', [UserController::class, 'showResetPasswordForm'])
            ->name('password.reset');
        Route::post('/reinitialiser-mot-de-passe', [UserController::class, 'resetPassword'])
            ->middleware('throttle:6,1')->name('password.update');

        // Nouvel envoi du lien de confirmation
        Route::post('/email/renvoyer', [UserController::class, 'resendVerification'])
            ->middleware('throttle:6,1')->name('verification.send');
    });
    // Lien de confirmation reçu par e-mail (fonctionne connecté ou non)
    Route::get('/email/verifier/{id}/{hash}', [UserController::class, 'verifyEmail'])
        ->middleware(['signed', 'throttle:6,1'])->whereNumber('id')->name('verification.verify');
    Route::middleware('auth')->group(function (): void {
        Route::middleware('organizer')->group(function (): void {
            Route::get('/tournament', [TournamentController::class, 'create'])->name('tournaments.create');
            Route::post('/tournament', [TournamentController::class, 'store'])->name('tournaments.store');
            Route::get('/organizer/registrations', [OrganizerRegistrationController::class, 'index'])
                ->name('organizer.registrations');
            Route::post('/organizer/registrations/{id}/confirmer', [OrganizerRegistrationController::class, 'confirm'])
                ->whereNumber('id')->name('organizer.registrations.confirm');
            Route::post('/organizer/registrations/{id}/refuser', [OrganizerRegistrationController::class, 'reject'])
                ->whereNumber('id')->name('organizer.registrations.reject');
        });

        Route::post('/logout', [UserController::class, 'logout'])->name('logout');
        Route::get('/home', [HomeController::class, 'index'])->name('home');
        Route::get('/leaderboard', [LeaderboardController::class, 'index'])->name('leaderboard');
        Route::get('/sport/{name?}', [TournamentController::class, 'index'])->name('sport');
        Route::get('/tournoi/{id}/inscription', [TournamentController::class, 'showRegistration'])
            ->whereNumber('id')->name('tournament.registration');
        Route::post('/tournoi/{id}/inscription', [TournamentController::class, 'register'])
            ->whereNumber('id')->name('tournament.registration.store');
        Route::get('/profil', [ProfilController::class, 'index'])->name('profil');

        // Liste des inscrits d’un tournoi : l’accès organisateur/admin est vérifié dans le contrôleur,
        // car un administrateur n’a pas le rôle ORGANISATEUR exigé par le middleware.
        Route::get('/tournoi/{id}/participants', [TournamentController::class, 'participants'])
            ->whereNumber('id')->name('tournament.participants');
        Route::post('/tournoi/{id}/annuler', [TournamentController::class, 'cancel'])
            ->whereNumber('id')->name('tournament.cancel');
        Route::post('/tournoi/{id}/participants/{registrationId}/retirer', [TournamentController::class, 'removeParticipant'])
            ->whereNumber('id')->whereNumber('registrationId')->name('tournament.participants.remove');
        // Résultats : même contrôle organisateur/admin que la liste des inscrits.
        Route::get('/tournoi/{id}/resultats', [TournamentResultController::class, 'edit'])
            ->whereNumber('id')->name('tournament.results');
        Route::post('/tournoi/{id}/resultats', [TournamentResultController::class, 'store'])
            ->whereNumber('id')->name('tournament.results.store');

        // Le panel est une page admin : 'auth' seul laisserait entrer n’importe quel compte connecté.
        Route::middleware('admin')->group(function (): void {
            Route::get('/admin-panel', [AdminController::class, 'index'])->name('admin.panel');
            Route::post('/admin-panel/demandes/{id}/approuver', [AdminController::class, 'approve'])
                ->whereNumber('id')->name('admin.panel.approve');
            Route::post('/admin-panel/demandes/{id}/refuser', [AdminController::class, 'reject'])
                ->whereNumber('id')->name('admin.panel.reject');
        });
    });
});
