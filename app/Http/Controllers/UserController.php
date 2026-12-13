<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\OrganizerRequest;
use App\Models\Role;
use App\Models\User;
use App\Support\ErrorHandler;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Throwable;

/** Orchestre l’authentification ; validation et contrôle d’accès restent séparés. */
class UserController extends Controller
{
    /** Oriente le visiteur vers la connexion ou l’accueil selon sa session. */
    public function index(Request $request): RedirectResponse
    {
        return redirect()->route($request->user() ? 'home' : 'login');
    }

    /** Affiche le formulaire de connexion, réservé aux visiteurs. */
    public function showLoginForm(): View
    {
        return view('login');
    }

    /** Authentifie les données déjà validées par LoginRequest. */
    public function login(LoginRequest $request): JsonResponse|RedirectResponse
    {
        // Même message pour un compte absent, désactivé ou un mauvais mot de passe.
        if (! Auth::attempt([...$request->validated(), 'est_actif' => true])) {
            return ErrorHandler::respond(
                $request,
                ErrorHandler::AUTH_INVALID_CREDENTIALS,
                401,
                'login',
                ['email' => [ErrorHandler::message(ErrorHandler::AUTH_INVALID_CREDENTIALS)]],
                $request->only('email'),
            );
        }

        // Mot de passe correct mais adresse non confirmée : pas de session ouverte.
        if (! Auth::user()->hasVerifiedEmail()) {
            Auth::logout();

            return ErrorHandler::respond(
                $request,
                ErrorHandler::AUTH_EMAIL_NOT_VERIFIED,
                403,
                'login',
                ['email' => [ErrorHandler::message(ErrorHandler::AUTH_EMAIL_NOT_VERIFIED)]],
                $request->only('email'),
            );
        }

        // Empêche la réutilisation d’un identifiant de session connu avant connexion.
        $request->session()->regenerate();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Connexion réussie.']);
        }

        return redirect()->intended(route('home'));
    }

    /** Affiche le formulaire de création d’un compte. */
    public function showRegistrationForm(Request $request): View
    {
        $roleDemande = $request->query('role');
        $rolesAutorises = [Role::USER_CODE, Role::ORGANIZER_CODE];

        return view('register', [
            'roleParDefaut' => in_array($roleDemande, $rolesAutorises, true) ? $roleDemande : Role::USER_CODE,
        ]);
    }

    /**
     * Crée un compte standard, ou une demande en attente si le parcours organisateur est choisi.
     * Le rôle ORGANISATEUR n’est jamais attribué ici : seul un administrateur l’accorde.
     */
    public function register(RegisterRequest $request): JsonResponse|RedirectResponse
    {
        $data = $request->validated();

        if ($request->wantsOrganizer()) {
            return $this->registerOrganizerRequest($request, $data);
        }

        try {
            // Les IDs varient selon les bases ; le code métier reste stable.
            $role = Role::query()->where('code', Role::USER_CODE)->first();

            if (! $role) {
                return ErrorHandler::respond($request, ErrorHandler::AUTH_ROLE_UNAVAILABLE, 503, 'register');
            }

            $user = new User([
                'nom_utilisateur' => $data['username'],
                'nom' => $data['last_name'] ?? null,
                'prenom' => $data['first_name'] ?? null,
                'email' => $data['email'],
                'numero_telephone' => $data['phone'],
                'date_naissance' => $data['birth_date'],
                'mot_de_passe_hash' => Hash::make($data['password']),
            ]);
            $user->role()->associate($role);
            $user->save();
        } catch (UniqueConstraintViolationException $exception) {
            // La contrainte SQL protège aussi contre deux inscriptions simultanées.
            return ErrorHandler::respond($request, ErrorHandler::AUTH_ACCOUNT_CONFLICT, 409, 'register');
        } catch (QueryException $exception) {
            // Les détails techniques restent dans les logs, jamais dans la réponse.
            report($exception);

            return ErrorHandler::respond($request, ErrorHandler::AUTH_REGISTRATION_FAILED, 503, 'register');
        }

        try {
            $user->sendEmailVerificationNotification();
        } catch (Throwable $exception) {
            report($exception); // le compte existe : le lien pourra être renvoyé depuis la connexion
        }

        $message = 'Compte créé. Clique sur le lien reçu par e-mail pour confirmer ton adresse, puis connecte-toi.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 201);
        }

        return redirect()->route('login')->with('success', $message);
    }

    /**
     * Dépose une préinscription organisateur : aucun compte, aucune session, aucun privilège.
     * Le mot de passe est haché immédiatement et l’approbation créera le compte.
     *
     * @param  array<string, mixed>  $data  Données déjà validées par RegisterRequest.
     */
    private function registerOrganizerRequest(RegisterRequest $request, array $data): JsonResponse|RedirectResponse
    {
        $message = 'Demande enregistrée, en attente de validation par un administrateur.';

        try {
            $role = Role::query()->where('code', Role::ORGANIZER_CODE)->first();
            if (! $role) {
                return ErrorHandler::respond($request, ErrorHandler::ORGANIZER_REQUEST_ROLE_UNAVAILABLE, 503, 'register');
            }

            DB::transaction(function () use ($data, $role): void {
                $application = new OrganizerRequest([
                    'nom_utilisateur' => $data['username'],
                    'email' => $data['email'],
                    'mot_de_passe_hash' => Hash::make($data['password']),
                    'nom' => $data['last_name'] ?? null,
                    'prenom' => $data['first_name'] ?? null,
                    'date_naissance' => $data['birth_date'],
                    'numero_telephone' => $data['phone'],
                ]);
                $application->requestedRole()->associate($role);
                $application->statut = OrganizerRequest::PENDING;
                $application->save();
            });
        } catch (UniqueConstraintViolationException $exception) {
            // Deux dépôts simultanés sur la même identité : la contrainte SQL tranche.
            return ErrorHandler::respond($request, ErrorHandler::ORGANIZER_REQUEST_CONFLICT, 409, 'register');
        } catch (QueryException $exception) {
            report($exception);

            return ErrorHandler::respond($request, ErrorHandler::ORGANIZER_REQUEST_FAILED, 503, 'register');
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 201);
        }

        return redirect()->route('login')->with('success', $message);
    }

    /** Supprime l’authentification, les données de session et l’ancien jeton CSRF. */
    public function logout(Request $request): JsonResponse|RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Tu as été déconnecté.']);
        }

        return redirect()->route('login')->with('success', 'Tu as été déconnecté.');
    }

    /* ========================================================
       MOT DE PASSE OUBLIÉ
    ======================================================== */

    /** Formulaire « Mot de passe oublié ? » : l’utilisateur saisit son adresse e-mail. */
    public function showForgotPasswordForm(): View
    {
        return view('forgot-password');
    }

    /** Envoie le lien de réinitialisation. Même réponse que le compte existe ou non. */
    public function sendResetLink(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate(
            ['email' => ['required', 'string', 'email', 'max:100']],
            ['email.required' => 'Saisis ton adresse e-mail.', 'email.email' => 'Saisis une adresse e-mail valide.'],
        );

        try {
            Password::sendResetLink($request->only('email'));
        } catch (Throwable $exception) {
            report($exception);
        }

        // Message identique dans tous les cas : on ne révèle pas quelles adresses ont un compte.
        $message = 'Si un compte correspond à cette adresse, un e-mail de réinitialisation vient d’être envoyé.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return back()->with('success', $message);
    }

    /** Formulaire du nouveau mot de passe, ouvert depuis le lien reçu par e-mail. */
    public function showResetPasswordForm(Request $request, string $token): View
    {
        return view('reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    /** Vérifie le jeton puis enregistre le nouveau mot de passe. */
    public function resetPassword(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:100'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.required' => 'Saisis ton adresse e-mail.',
            'email.email' => 'Saisis une adresse e-mail valide.',
            'password.required' => 'Saisis un nouveau mot de passe.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'password.confirmed' => 'Les deux mots de passe ne correspondent pas.',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->mot_de_passe_hash = Hash::make($password);
                // Le lien a été reçu sur cette adresse : elle est donc confirmée.
                $user->email_verified_at ??= now();
                $user->save();
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            $message = 'Ce lien de réinitialisation est invalide ou a expiré. Refais une demande.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message, 'errors' => ['email' => [$message]]], 422);
            }

            return back()->withErrors(['email' => $message])->withInput($request->only('email'));
        }

        $message = 'Ton mot de passe a été modifié. Tu peux te connecter.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return redirect()->route('login')->with('success', $message);
    }

    /* ========================================================
       CONFIRMATION DE L’ADRESSE E-MAIL
    ======================================================== */

    /** Lien reçu par e-mail : la signature de l’URL est vérifiée par le middleware « signed ». */
    public function verifyEmail(int $id, string $hash): RedirectResponse
    {
        $user = User::query()->findOrFail($id);

        // Le hash doit correspondre à l’adresse actuelle du compte.
        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403, 'Lien de confirmation invalide.');

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return redirect()->route(Auth::check() ? 'home' : 'login')
            ->with('success', 'Ton adresse e-mail est confirmée. Tu peux te connecter.');
    }

    /** Renvoie le lien de confirmation. Même réponse que le compte existe ou non. */
    public function resendVerification(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate(
            ['email' => ['required', 'string', 'email', 'max:100']],
            ['email.required' => 'Saisis ton adresse e-mail.', 'email.email' => 'Saisis une adresse e-mail valide.'],
        );

        $user = User::query()->where('email', $request->input('email'))->first();

        if ($user && ! $user->hasVerifiedEmail()) {
            try {
                $user->sendEmailVerificationNotification();
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        $message = 'Si ce compte existe et n’est pas encore confirmé, un nouvel e-mail de confirmation vient d’être envoyé.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return redirect()->route('login')->with('success', $message);
    }
}
