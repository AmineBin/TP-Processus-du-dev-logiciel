<?php

namespace App\Http\Controllers;

use App\Models\RegistrationStatus;
use App\Models\TournamentRegistration;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Throwable;

class OrganizerRegistrationController extends Controller
{
    public function index(Request $request): View
    {
        $demandes = TournamentRegistration::query()
            ->with(['user', 'tournament'])
            ->whereHas('tournament', fn ($query) => $query->where('organisateur_id', $request->user()->id))
            ->whereHas('status', fn ($query) => $query->where('code', RegistrationStatus::PENDING))
            ->orderByDesc('date_inscription')
            ->get();

        return view('organizer-registrations', compact('demandes'));
    }

        /** L’organisateur valide une demande : statut « Confirmée » + e-mail au joueur. */
    public function approve(Request $request, int $id): RedirectResponse
    {
        $inscription = $this->demandeEnAttente($request, $id);

        $inscription->status()->associate(
            RegistrationStatus::where('code', RegistrationStatus::CONFIRMED)->firstOrFail(),
        );
        $inscription->save();

        try {
            $inscription->envoyerMailValidation();
        } catch (Throwable $exception) {
            report($exception); // une panne d’e-mail ne doit pas annuler la validation
        }

        return back()->with('success', 'Inscription de '.$inscription->user->nom_utilisateur.' validée : un e-mail lui a été envoyé.');
    }

    /** L’organisateur refuse une demande : statut « Annulée », la place est libérée. */
    public function reject(Request $request, int $id): RedirectResponse
    {
        $inscription = $this->demandeEnAttente($request, $id);

        $inscription->status()->associate(
            RegistrationStatus::where('code', RegistrationStatus::CANCELLED)->firstOrFail(),
        );
        $inscription->save();

        return back()->with('success', 'Inscription de '.$inscription->user->nom_utilisateur.' refusée.');
    }

    /** Demande en attente d’un tournoi de CET organisateur ; sinon 404. */
    private function demandeEnAttente(Request $request, int $id): TournamentRegistration
    {
        return TournamentRegistration::query()
            ->with(['user', 'tournament'])
            ->whereHas('tournament', fn ($query) => $query->where('organisateur_id', $request->user()->id))
            ->whereHas('status', fn ($query) => $query->where('code', RegistrationStatus::PENDING))
            ->findOrFail($id);
    }
}
