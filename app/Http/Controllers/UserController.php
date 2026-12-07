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

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Compte créé avec succès.'], 201);
        }

        return redirect()->route('login')->with('success', 'Compte créé avec succès.');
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
}
