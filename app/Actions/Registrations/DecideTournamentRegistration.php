<?php

namespace App\Actions\Registrations;

use App\Exceptions\RegistrationDecisionException;
use App\Models\RegistrationStatus;
use App\Models\TournamentRegistration;
use App\Models\User;
use App\Support\ErrorHandler;
use Illuminate\Support\Facades\DB;

/**
 * Décision d’un organisateur sur une inscription en attente à l’un de ses tournois.
 * Le verrou empêche deux décisions concurrentes sur la même ligne.
 */
class DecideTournamentRegistration
{
    /** Confirme l’inscription : la place était déjà réservée en attente. */
    public function confirm(string $id, User $organizer): TournamentRegistration
    {
        return $this->decide($id, $organizer, RegistrationStatus::CONFIRMED);
    }

    /** Refuse l’inscription : la ligne devient annulée et libère la place. */
    public function reject(string $id, User $organizer): TournamentRegistration
    {
        return $this->decide($id, $organizer, RegistrationStatus::CANCELLED);
    }

    /**
     * Exclut un participant déjà confirmé : contrairement à reject(), accepte aussi CONFIRMEE.
     * La ligne est annulée, jamais supprimée, pour conserver la trace de la participation.
     */
    public function remove(string $id, User $organizer): TournamentRegistration
    {
        return $this->decide($id, $organizer, RegistrationStatus::CANCELLED, RegistrationStatus::ACTIVE_CODES);
    }

    /**
     * L’appartenance du tournoi est revérifiée ici : l’URL ne fait jamais autorité.
     *
     * @param  list<string>|null  $allowedFrom  Statuts de départ acceptés ; EN_ATTENTE seul par défaut.
     */
    private function decide(
        string $id,
        User $organizer,
        string $targetCode,
        ?array $allowedFrom = null,
    ): TournamentRegistration {
        // Un administrateur modère n’importe quel tournoi ; un organisateur, seulement les siens.
        $isAdmin = $organizer->isAdmin();
        if (! $organizer->est_actif || (! $organizer->isOrganizer() && ! $isAdmin)) {
            throw new RegistrationDecisionException(ErrorHandler::TOURNAMENT_FORBIDDEN, 403);
        }

        $allowedFrom ??= [RegistrationStatus::PENDING];

        return DB::transaction(function () use ($id, $organizer, $targetCode, $isAdmin, $allowedFrom): TournamentRegistration {
            /** @var TournamentRegistration|null $registration */
            $registration = TournamentRegistration::query()->lockForUpdate()->find($id);
            if (! $registration) {
                throw new RegistrationDecisionException(ErrorHandler::REGISTRATION_NOT_FOUND, 404);
            }

            $registration->loadMissing(['tournament', 'status']);
            if (! $isAdmin && $registration->tournament?->organisateur_id !== $organizer->id) {
                // Un organisateur n’énumère ni ne modifie les tournois des autres.
                throw new RegistrationDecisionException(ErrorHandler::REGISTRATION_NOT_OWNED, 403);
            }
            if (! in_array($registration->status?->code, $allowedFrom, true)) {
                throw new RegistrationDecisionException(ErrorHandler::REGISTRATION_ALREADY_DECIDED);
            }

            $target = RegistrationStatus::where('code', $targetCode)->first();
            if (! $target) {
                throw new RegistrationDecisionException(ErrorHandler::REGISTRATION_STATUS_UNAVAILABLE, 503);
            }

            $registration->status()->associate($target);
            $registration->save();

            return $registration->refresh()->loadMissing(['user', 'tournament', 'status']);
        });
    }
}
