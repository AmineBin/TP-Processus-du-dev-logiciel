<?php

namespace App\Http\Controllers;

use App\Actions\Registrations\DecideTournamentRegistration;
use App\Exceptions\RegistrationDecisionException;
use App\Models\RegistrationStatus;
use App\Models\TournamentRegistration;
use App\Support\ErrorHandler;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * File des inscriptions des tournois de l’organisateur connecté.
 * La propriété du tournoi est filtrée en SQL, puis revérifiée dans l’Action.
 */
class OrganizerRegistrationController extends Controller
{
    /** Demandes en attente par défaut ; le filtre donne accès à l’historique. */
    public function index(Request $request): View
    {
        $statut = $request->query('status');
        $connus = [RegistrationStatus::PENDING, RegistrationStatus::CONFIRMED, RegistrationStatus::CANCELLED];
        if (! in_array($statut, $connus, true)) {
            $statut = RegistrationStatus::PENDING;
        }

        $demandes = $this->ownedRegistrations($request)
            ->whereHas('status', fn ($query) => $query->where('code', $statut))
            ->orderByDesc('date_inscription')->orderByDesc('id')
            ->paginate(10)->withQueryString();

        return view('organizer-registrations', [
            'demandes' => $demandes,
            'statut' => $statut,
            'statuts' => $connus,
            'enAttente' => $this->ownedRegistrations($request)
                ->whereHas('status', fn ($query) => $query->where('code', RegistrationStatus::PENDING))->count(),
        ]);
    }

    /** Confirme la participation du joueur au tournoi de l’organisateur. */
    public function confirm(Request $request, string $id, DecideTournamentRegistration $decide): RedirectResponse
    {
        return $this->process($request, function () use ($decide, $id, $request): void {
            $inscription = $decide->confirm($id, $request->user());

            try {
                $inscription->envoyerMailValidation();
            } catch (Throwable $exception) {
                report($exception); // une panne d’e-mail ne doit pas annuler la validation
            }
        }, 'Inscription confirmée.');
    }

    /** Refuse la demande : l’inscription est annulée et la place se libère. */
    public function reject(Request $request, string $id, DecideTournamentRegistration $decide): RedirectResponse
    {
        return $this->process($request, fn () => $decide->reject($id, $request->user()), 'Inscription refusée.');
    }

    /** @return Builder<TournamentRegistration> Inscriptions des tournois possédés. */
    private function ownedRegistrations(Request $request)
    {
        return TournamentRegistration::query()->with(['user', 'tournament', 'status'])
            ->whereHas('tournament', fn ($query) => $query->where('organisateur_id', $request->user()->id));
    }

    /** Traduit les conflits métier et les erreurs SQL en messages flash de la page. */
    private function process(Request $request, Closure $action, string $message): RedirectResponse
    {
        try {
            $action();

            return redirect()->route('organizer.registrations')->with('success', $message);
        } catch (RegistrationDecisionException $exception) {
            /** @var RedirectResponse $response */
            $response = ErrorHandler::respond(
                $request,
                $exception->errorCode,
                $exception->httpStatus,
                'organizer.registrations'
            );

            return $response;
        } catch (QueryException $exception) {
            report($exception);

            /** @var RedirectResponse $response */
            $response = ErrorHandler::respond(
                $request,
                ErrorHandler::REGISTRATION_DECISION_FAILED,
                503,
                'organizer.registrations'
            );

            return $response;
        }
    }
}
