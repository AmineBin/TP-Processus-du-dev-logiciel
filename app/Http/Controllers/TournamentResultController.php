<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTournamentResultsRequest;
use App\Models\RegistrationStatus;
use App\Models\Tournament;
use App\Models\TournamentRanking;
use App\Services\RankingService;
use App\Support\ErrorHandler;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Saisie des rangs d’un tournoi par son organisateur (ou un admin), qui clôture le tournoi. */
class TournamentResultController extends Controller
{
    public function edit(Request $request, int $id): View|JsonResponse|RedirectResponse
    {
        $tournoi = Tournament::query()->with('category')->findOrFail($id);

        if ($denied = $this->deny($request, $tournoi)) {
            return $denied;
        }

        $participants = $tournoi->registrations()->with('user')
            ->whereHas('status', fn ($status) => $status->where('code', RegistrationStatus::CONFIRMED))
            ->get()->sortBy(fn ($inscription) => $inscription->user->nom_utilisateur)->values();

        return view('tournament-results', [
            'tournoi' => $tournoi,
            'participants' => $participants,
            'resultats' => TournamentRanking::query()->where('tournoi_id', $id)->get()->keyBy('utilisateur_id'),
            'commence' => $this->started($tournoi),
        ]);
    }

    public function store(StoreTournamentResultsRequest $request, int $id, RankingService $ranking): JsonResponse|RedirectResponse
    {
        $tournoi = Tournament::query()->with('status')->findOrFail($id);

        if ($denied = $this->deny($request, $tournoi)) {
            return $denied;
        }

        $ranking->recordResults($tournoi, $request->ranks());

        return redirect()->route('tournament.results', ['id' => $id])
            ->with('success', 'Résultats enregistrés : le tournoi est clôturé et les points sont attribués.');
    }

    /** Refuse les autres comptes, puis toute saisie sur un tournoi annulé ou pas encore commencé. */
    private function deny(Request $request, Tournament $tournoi): JsonResponse|RedirectResponse|null
    {
        $utilisateur = $request->user();

        if (! $utilisateur->isAdmin() && $tournoi->organisateur_id !== $utilisateur->id) {
            return ErrorHandler::respond($request, ErrorHandler::TOURNAMENT_FORBIDDEN, 403, 'home');
        }

        if ($request->isMethod('post') && $tournoi->isCancelled()) {
            return ErrorHandler::respond(
                $request,
                ErrorHandler::TOURNAMENT_ALREADY_CLOSED,
                409,
                'tournament.results',
                routeParameters: ['id' => $tournoi->id],
            );
        }

        if ($request->isMethod('post') && ! $this->started($tournoi)) {
            return ErrorHandler::respond(
                $request,
                ErrorHandler::TOURNAMENT_NOT_STARTED,
                409,
                'tournament.results',
                routeParameters: ['id' => $tournoi->id],
            );
        }

        return null;
    }

    private function started(Tournament $tournoi): bool
    {
        return $tournoi->date_debut->isPast();
    }
}
