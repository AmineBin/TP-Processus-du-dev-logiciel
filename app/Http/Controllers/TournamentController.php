<?php

namespace App\Http\Controllers;

use App\Actions\Registrations\DecideTournamentRegistration;
use App\Exceptions\RegistrationDecisionException;
use App\Http\Requests\StoreTournamentRequest;
use App\Models\Category;
use App\Models\RegistrationStatus;
use App\Models\Tournament;
use App\Models\TournamentRegistration;
use App\Models\TournamentStatus;
use App\Services\RankingService;
use App\Support\ErrorHandler;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Consultation, création et inscription aux tournois ; accès contrôlé par les middlewares. */
class TournamentController extends Controller
{
    /** @var array<string, string> Tris proposés par la page ; aucune colonne ne vient du client. */
    private const TRIS = [
        'date_asc' => 'Date (les plus proches)',
        'date_desc' => 'Date (les plus lointaines)',
        'nom' => 'Nom (A → Z)',
    ];

    /** Charge uniquement les disciplines feuilles et les statuts de référence. */
    public function create(): View
    {
        return view('tournament', [
            'categories' => Category::disciplines()->with('parent')->orderBy('nom')->get(),
            'statuts' => TournamentStatus::query()->orderBy('id')->get(),
        ]);
    }

    /** Enregistre les données validées en imposant l’organisateur de la session. */
    public function store(StoreTournamentRequest $request): JsonResponse|RedirectResponse
    {
        try {
            $tournament = DB::transaction(function () use ($request): Tournament {
                $tournament = new Tournament($request->validated());
                $tournament->organizer()->associate($request->user());
                $tournament->save();

                return $tournament->load('category');
            });
        } catch (QueryException $exception) {
            report($exception);

            return ErrorHandler::respond(
                $request,
                ErrorHandler::TOURNAMENT_CREATION_FAILED,
                503,
                'tournaments.create',
                oldInput: $request->validated(),
            );
        }

        $url = route('sport', ['name' => Str::slug($tournament->category->nom)]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Tournoi créé avec succès.',
                'data' => ['id' => $tournament->getKey()],
                'redirect_url' => $url,
            ], 201);
        }

        return redirect($url)->with('success', 'Tournoi créé avec succès.');
    }

    /** Résout les slugs de l’accueil et enrichit la liste avec les seules inscriptions du compte. */
    public function index(Request $request, ?string $name = null): View|JsonResponse|RedirectResponse
    {
        $category = null;
        $query = Tournament::query()->with(['category', 'status'])
            ->withCount(['registrations as active_registrations_count' => fn ($registrations) => $registrations->active()]);
        $disciplines = Category::disciplines();

        if ($name !== null) {
            $category = Category::query()->get()->first(
                fn (Category $candidate) => Str::slug($candidate->nom) === Str::slug($name),
            );
            abort_unless($category, 404, 'Catégorie introuvable.');
            $query->whereIn('categorie_id', $category->subtreeIds());
            $disciplines->whereIn('categorie.id', $category->subtreeIds());
        }

        // 1. Validation des filtres (tous facultatifs)
        $validator = Validator::make($request->query(), [
            'recherche' => ['nullable', 'string', 'max:100'],
            'discipline' => [
                'nullable', 'integer',
                Rule::exists('categorie', 'id')->where(
                    fn (QueryBuilder $q) => $q->whereIn('id', Category::disciplines()->select('categorie.id')),
                ),
            ],
            'statut' => ['nullable', 'integer', 'exists:statut_tournoi,id'],
            'date_min' => ['nullable', 'date'],
            'date_max' => ['nullable', 'date', 'after_or_equal:date_min'],
            'ouverts' => ['nullable', 'boolean'],
            'tri' => ['nullable', 'string', Rule::in(array_keys(self::TRIS))],
        ], [
            'discipline.exists' => 'Choisis une discipline valide.',
            'statut.exists' => 'Choisis un statut de tournoi valide.',
            'tri.in' => 'Choisis un tri valide.',
            'date_max.after_or_equal' => 'La date « jusqu’au » doit être après la date « à partir du ».',
        ]);

        if ($validator->fails()) {
            return ErrorHandler::respond(
                $request, ErrorHandler::VALIDATION_FAILED, 422, 'sport',
                $validator->errors()->messages(),
                $request->only(['recherche', 'discipline', 'statut', 'date_min', 'date_max', 'ouverts', 'tri']),
                $name !== null ? ['name' => $name] : [],
            );
        }

        $data = $validator->validated();
        $filtres = [
            'recherche' => isset($data['recherche']) && trim($data['recherche']) !== '' ? trim($data['recherche']) : null,
            'discipline' => isset($data['discipline']) ? (int) $data['discipline'] : null,
            'statut' => isset($data['statut']) ? (int) $data['statut'] : null,
            'date_min' => $data['date_min'] ?? null,
            'date_max' => $data['date_max'] ?? null,
            'ouverts' => (bool) ($data['ouverts'] ?? false),
            'tri' => $data['tri'] ?? 'date_asc',
        ];

        // 2. Toute la catégorie (pour « Mes inscriptions ») + liste filtrée
        $tousLesTournois = (clone $query)->orderBy('date_debut')->get();
        $tournois = $this->appliquerFiltres(clone $query, $filtres)->get();

        $inscriptions = $request->user()->registrations()->with('status')
            ->whereIn('tournoi_id', $tousLesTournois->modelKeys())->get()->keyBy('tournoi_id');
        $mesInscriptions = $tousLesTournois->filter(fn (Tournament $tournoi) => $inscriptions->get($tournoi->id)?->isActive());

        return view('sport', [
            'name' => $category?->nom ?? 'Tous les tournois',
            'category' => $category,
            'tournois' => $tournois,
            'inscriptions' => $inscriptions,
            'mesInscriptions' => $mesInscriptions,
            'filtres' => $filtres,
            'filtresActifs' => collect($filtres)->except('tri')->filter()->count(),
            'disciplines' => $disciplines->orderBy('nom')->get(['categorie.id', 'categorie.nom']),
            'statuts' => TournamentStatus::query()->orderBy('id')->get(['id', 'libelle']),
            'tris' => self::TRIS,
        ]);
    }

    /**
     * Applique les filtres déjà validés ; le tri vient de self::TRIS, jamais du client.
     *
     * @param  Builder<Tournament>  $query
     * @param  array<string, mixed>  $filtres
     * @return Builder<Tournament>
     */
    private function appliquerFiltres(Builder $query, array $filtres): Builder
    {
        // « ! » échappe %, _ et ! tapés par l’utilisateur
        $recherche = $filtres['recherche'] !== null
            ? '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filtres['recherche']).'%'
            : null;

        $query
            ->when($recherche, fn (Builder $q, string $motif) => $q->whereRaw("tournoi.nom LIKE ? ESCAPE '!'", [$motif]))
            ->when($filtres['discipline'], fn (Builder $q, int $id) => $q->where('tournoi.categorie_id', $id))
            ->when($filtres['statut'], fn (Builder $q, int $id) => $q->where('tournoi.statut_id', $id))
            ->when($filtres['date_min'], fn (Builder $q, string $d) => $q->where('tournoi.date_debut', '>=', Carbon::parse($d)->startOfDay()))
            ->when($filtres['date_max'], fn (Builder $q, string $d) => $q->where('tournoi.date_debut', '<=', Carbon::parse($d)->endOfDay()))
            ->when($filtres['ouverts'], function (Builder $q): void {
                $now = now();
                $q->whereDoesntHave('status', fn (Builder $status) => $status->whereIn('code', [
                    TournamentStatus::TERMINE,
                    TournamentStatus::ANNULE,
                ]));
                // Date limite non dépassée...
                $q->where(fn (Builder $date) => $date
                    ->where('tournoi.date_limite_inscription', '>=', $now)
                    ->orWhere(fn (Builder $sansLimite) => $sansLimite
                        ->whereNull('tournoi.date_limite_inscription')
                        ->where('tournoi.date_debut', '>=', $now)))
                // ...et au moins une place libre
                    ->where(fn (Builder $places) => $places
                        ->whereNull('tournoi.nombre_max_participants')
                        ->orWhere('tournoi.nombre_max_participants', '>', function (QueryBuilder $count): void {
                            $count->from('inscription')
                                ->join('statut_inscription', 'statut_inscription.id', '=', 'inscription.statut_id')
                                ->whereColumn('inscription.tournoi_id', 'tournoi.id')
                                ->whereIn('statut_inscription.code', RegistrationStatus::ACTIVE_CODES)
                                ->selectRaw('count(*)');
                        }));
            });

        return match ($filtres['tri']) {
            'date_desc' => $query->orderByDesc('tournoi.date_debut'),
            'nom' => $query->orderBy('tournoi.nom'),
            default => $query->orderBy('tournoi.date_debut'),
        };
    }

    /**
     * Liste les inscrits d’un tournoi, réservée à son organisateur et aux administrateurs.
     * Les participants ne voient jamais l’identité des autres joueurs.
     */
    public function participants(Request $request, int $id): View|JsonResponse|RedirectResponse
    {
        $tournoi = Tournament::query()->with(['category', 'organizer', 'status', 'winner'])->findOrFail($id);
        $utilisateur = $request->user();

        if (! $utilisateur->isAdmin() && $tournoi->organisateur_id !== $utilisateur->id) {
            return ErrorHandler::respond($request, ErrorHandler::TOURNAMENT_FORBIDDEN, 403, 'home');
        }

        $statut = $request->query('statut');
        $connus = [RegistrationStatus::PENDING, RegistrationStatus::CONFIRMED, RegistrationStatus::CANCELLED];

        $inscriptions = $tournoi->registrations()->with(['user', 'status'])
            ->when(
                in_array($statut, $connus, true),
                fn ($query) => $query->whereHas('status', fn ($s) => $s->where('code', $statut)),
            )
            ->orderBy('date_inscription')->orderBy('id')->get();
        $participantsActifs = $tournoi->registrations()->active()
            ->with('user')->orderBy('date_inscription')->orderBy('id')->get();

        // Les compteurs décrivent le tournoi entier, indépendamment du filtre affiché.
        $parStatut = $tournoi->registrations()->with('status')->get()
            ->countBy(fn (TournamentRegistration $inscription) => $inscription->status?->code);

        return view('tournament-participants', [
            'tournoi' => $tournoi,
            'inscriptions' => $inscriptions,
            'participantsActifs' => $participantsActifs,
            'statut' => in_array($statut, $connus, true) ? $statut : null,
            'statuts' => $connus,
            'parStatut' => $parStatut,
            'actifs' => $parStatut->only(RegistrationStatus::ACTIVE_CODES)->sum(),
        ]);
    }

    /** Exclut un inscrit du tournoi : la ligne est annulée, la place se libère. */
    public function removeParticipant(
        Request $request,
        int $id,
        int $registrationId,
        DecideTournamentRegistration $decide,
    ): RedirectResponse {
        // L’inscription est résolue dans le tournoi de l’URL : on ne modère jamais celle d’un autre.
        $appartient = TournamentRegistration::query()
            ->where('id', $registrationId)->where('tournoi_id', $id)->exists();

        if (! $appartient) {
            /** @var RedirectResponse $response */
            $response = ErrorHandler::respond(
                $request,
                ErrorHandler::REGISTRATION_NOT_FOUND,
                404,
                'tournament.participants',
                routeParameters: ['id' => $id],
            );

            return $response;
        }

        $tournoi = Tournament::query()->with('status')->findOrFail($id);
        if ($tournoi->isClosed()
            && ($request->user()->isAdmin() || (int) $tournoi->organisateur_id === (int) $request->user()->id)) {
            /** @var RedirectResponse $response */
            $response = ErrorHandler::respond(
                $request,
                ErrorHandler::TOURNAMENT_ALREADY_CLOSED,
                409,
                'tournament.participants',
                routeParameters: ['id' => $id],
            );

            return $response;
        }

        try {
            $decide->remove((string) $registrationId, $request->user());
        } catch (RegistrationDecisionException $exception) {
            /** @var RedirectResponse $response */
            $response = ErrorHandler::respond(
                $request,
                $exception->errorCode,
                $exception->httpStatus,
                'tournament.participants',
                routeParameters: ['id' => $id],
            );

            return $response;
        } catch (QueryException $exception) {
            report($exception);

            /** @var RedirectResponse $response */
            $response = ErrorHandler::respond(
                $request,
                ErrorHandler::REGISTRATION_DECISION_FAILED,
                503,
                'tournament.participants',
                routeParameters: ['id' => $id],
            );

            return $response;
        }

        return redirect()->route('tournament.participants', ['id' => $id])
            ->with('success', 'Participant retiré du tournoi.');
    }

    /** Clôture un tournoi et applique les points du résultat sans autoriser une seconde attribution. */
    public function close(
        Request $request,
        int $id,
        RankingService $ranking,
    ): JsonResponse|RedirectResponse {
        $tournoi = Tournament::query()->with('status')->findOrFail($id);
        if ((int) $tournoi->organisateur_id !== (int) $request->user()->id) {
            return ErrorHandler::respond(
                $request,
                ErrorHandler::TOURNAMENT_CLOSE_FORBIDDEN,
                403,
                'tournament.participants',
                routeParameters: ['id' => $id],
            );
        }
        if ($tournoi->isClosed()) {
            return ErrorHandler::respond(
                $request,
                ErrorHandler::TOURNAMENT_ALREADY_CLOSED,
                409,
                'tournament.participants',
                routeParameters: ['id' => $id],
            );
        }

        $validator = Validator::make($request->all(), [
            'resultat' => ['required', 'string', Rule::in([TournamentStatus::TERMINE, TournamentStatus::ANNULE])],
            'gagnant_id' => ['nullable', 'integer'],
        ]);
        if ($validator->fails()) {
            return ErrorHandler::respond(
                $request,
                ErrorHandler::TOURNAMENT_CLOSE_INVALID_RESULT,
                422,
                'tournament.participants',
                routeParameters: ['id' => $id],
            );
        }
        $data = $validator->validated();

        $resultat = $data['resultat'];
        if ($resultat === TournamentStatus::TERMINE && empty($data['gagnant_id'])) {
            return ErrorHandler::respond(
                $request,
                ErrorHandler::TOURNAMENT_CLOSE_WINNER_REQUIRED,
                422,
                'tournament.participants',
                routeParameters: ['id' => $id],
            );
        }

        try {
            $error = DB::transaction(function () use ($request, $id, $resultat, $data, $ranking): ?string {
                $tournoi = Tournament::query()->with('status')->lockForUpdate()->findOrFail($id);
                if ((int) $tournoi->organisateur_id !== (int) $request->user()->id) {
                    return ErrorHandler::TOURNAMENT_CLOSE_FORBIDDEN;
                }
                if ($tournoi->isClosed()) {
                    return ErrorHandler::TOURNAMENT_ALREADY_CLOSED;
                }

                $participants = $tournoi->registrations()->active()->with('user')->get();
                $gagnantId = $resultat === TournamentStatus::TERMINE ? (int) $data['gagnant_id'] : null;
                if ($resultat === TournamentStatus::TERMINE && $participants->count() < 2) {
                    return ErrorHandler::TOURNAMENT_CLOSE_INSUFFICIENT_PARTICIPANTS;
                }
                if ($gagnantId !== null && ! $participants->contains('utilisateur_id', $gagnantId)) {
                    return ErrorHandler::TOURNAMENT_CLOSE_WINNER_INVALID;
                }

                $statutCode = $resultat === TournamentStatus::TERMINE
                    ? TournamentStatus::TERMINE
                    : TournamentStatus::ANNULE;
                $statut = TournamentStatus::query()->where('code', $statutCode)->first();
                if ($statut === null) {
                    return ErrorHandler::TOURNAMENT_CLOSE_FAILED;
                }

                $tournoi->status()->associate($statut);
                $tournoi->gagnant_id = $gagnantId;
                $tournoi->save();

                if ($resultat === TournamentStatus::TERMINE) {
                    foreach ($participants as $inscription) {
                        $participant = $inscription->user;
                        if ((int) $participant->id === $gagnantId) {
                            $ranking->recordWin($participant, $tournoi);
                        } else {
                            $ranking->recordLoss($participant, $tournoi);
                        }
                    }
                }

                return null;
            });
        } catch (QueryException $exception) {
            report($exception);
            $error = ErrorHandler::TOURNAMENT_CLOSE_FAILED;
        }

        if ($error !== null) {
            $status = match ($error) {
                ErrorHandler::TOURNAMENT_CLOSE_FORBIDDEN => 403,
                ErrorHandler::TOURNAMENT_ALREADY_CLOSED => 409,
                ErrorHandler::TOURNAMENT_CLOSE_FAILED => 503,
                default => 422,
            };

            return ErrorHandler::respond(
                $request,
                $error,
                $status,
                'tournament.participants',
                routeParameters: ['id' => $id],
            );
        }

        $message = $resultat === TournamentStatus::TERMINE
            ? 'Tournoi terminé et points attribués.'
            : 'Tournoi annulé.';
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'redirect_url' => route('tournament.participants', ['id' => $id]),
            ]);
        }

        return redirect()->route('tournament.participants', ['id' => $id])->with('success', $message);
    }

    /** Affiche la situation réelle et le formulaire seulement lorsque la participation est possible. */
    public function showRegistration(Request $request, int $id): View
    {
        $tournoi = Tournament::query()->with('category')
            ->withCount(['registrations as active_registrations_count' => fn ($registrations) => $registrations->active()])
            ->findOrFail($id);
        $inscription = $request->user()->registrations()->with('status')->where('tournoi_id', $id)->first();

        return view('inscription', [
            'tournoi' => $tournoi,
            'utilisateur' => $request->user(),
            'inscription' => $inscription,
            'dejaInscrit' => $inscription?->isActive() ?? false,
            'estOrganisateur' => (int) $tournoi->organisateur_id === (int) $request->user()->id,
            'inscriptionsFermees' => $tournoi->isClosed() || $tournoi->registrationDeadlinePassed(),
            'tournoiCloture' => $tournoi->isClosed(),
            'tournoiComplet' => $tournoi->nombre_max_participants !== null
                && $tournoi->active_registrations_count >= $tournoi->nombre_max_participants,
        ]);
    }

    /** Inscrit ou réactive une participation annulée, sans doublon ni ID de statut fixe. */
    public function register(Request $request, int $id): JsonResponse|RedirectResponse
    {
        try {
            $error = DB::transaction(function () use ($request, $id): ?string {
                // Sur MySQL, le verrou du tournoi sérialise les dernières places et les doublons.
                $tournoi = Tournament::query()->lockForUpdate()->findOrFail($id);
                $inscription = $request->user()->registrations()->with('status')->where('tournoi_id', $id)->first();

                if ((int) $tournoi->organisateur_id === (int) $request->user()->id) {
                    return ErrorHandler::TOURNAMENT_ORGANIZER_CANNOT_REGISTER;
                }
                if ($tournoi->isClosed()) {
                    return ErrorHandler::TOURNAMENT_REGISTRATION_CLOSED;
                }
                if ($inscription?->isActive()) {
                    return ErrorHandler::TOURNAMENT_ALREADY_REGISTERED;
                }
                if ($tournoi->registrationDeadlinePassed()) {
                    return ErrorHandler::TOURNAMENT_REGISTRATION_CLOSED;
                }
                if ($tournoi->nombre_max_participants !== null
                    && $tournoi->registrations()->active()->count() >= $tournoi->nombre_max_participants) {
                    return ErrorHandler::TOURNAMENT_FULL;
                }

                $pending = RegistrationStatus::where('code', RegistrationStatus::PENDING)->first();
                if (! $pending || ($inscription && ! $inscription->isCancelled())) {
                    return ErrorHandler::TOURNAMENT_REGISTRATION_UNAVAILABLE;
                }

                // Réutiliser le pivot annulé conserve son ID et respecte l’unicité utilisateur/tournoi.
                $inscription ??= new TournamentRegistration;
                $inscription->user()->associate($request->user());
                $inscription->tournament()->associate($tournoi);
                $inscription->status()->associate($pending);
                $inscription->date_inscription = now();
                $inscription->save();

                return null;
            });
        } catch (QueryException $exception) {
            report($exception);
            $error = ErrorHandler::TOURNAMENT_REGISTRATION_FAILED;
        }

        if ($error !== null) {
            $status = match ($error) {
                ErrorHandler::TOURNAMENT_REGISTRATION_UNAVAILABLE, ErrorHandler::TOURNAMENT_REGISTRATION_FAILED => 503,
                ErrorHandler::TOURNAMENT_ORGANIZER_CANNOT_REGISTER => 403,
                default => 409,
            };

            return ErrorHandler::respond($request, $error, $status, 'tournament.registration', routeParameters: ['id' => $id]);
        }

        $message = 'Inscription enregistrée, en attente de confirmation.';
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'redirect_url' => route('tournament.registration', ['id' => $id])]);
        }

        return redirect()->route('tournament.registration', ['id' => $id])->with('success', $message);
    }
}
