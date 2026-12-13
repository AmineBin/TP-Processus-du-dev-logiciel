<?php

namespace App\Services;

use App\Models\GeneralRanking;
use App\Models\Tournament;
use App\Models\TournamentRanking;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Applique les règles de points de classement (victoire/défaite). */
class RankingService
{
    public const BASE_POINTS = 0;

    public const WIN_POINTS = 200;

    public const LOSS_POINTS = 150;

    public const RESULT_WIN = 'VICTOIRE';

    public const RESULT_LOSS = 'DEFAITE';

    /** Garantit qu'un utilisateur possède une ligne de classement général (base 0). */
    public function ensureGeneralRanking(User $user): GeneralRanking
    {
        $ranking = GeneralRanking::query()->find($user->id);

        if ($ranking !== null) {
            return $ranking;
        }

        return GeneralRanking::query()->create([
            'utilisateur_id' => $user->id,
            'score' => self::BASE_POINTS,
        ]);
    }

    /** Enregistre une victoire : +200 pts (général et tournoi si fourni). */
    public function recordWin(User $user, ?Tournament $tournament = null): GeneralRanking
    {
        return $this->applyResult($user, self::RESULT_WIN, $tournament);
    }

    /** Enregistre une défaite : -150 pts (général et tournoi si fourni), sans passer sous 0. */
    public function recordLoss(User $user, ?Tournament $tournament = null): GeneralRanking
    {
        return $this->applyResult($user, self::RESULT_LOSS, $tournament);
    }

    /**
     * Applique le résultat d'un tournoi au classement.
     * Le score ne descend jamais en dessous de 0.
     */
    public function applyResult(User $user, string $result, ?Tournament $tournament = null): GeneralRanking
    {
        $delta = match ($result) {
            self::RESULT_WIN => self::WIN_POINTS,
            self::RESULT_LOSS => -self::LOSS_POINTS,
            default => throw new InvalidArgumentException("Résultat de classement invalide: {$result}"),
        };

        return DB::transaction(function () use ($user, $tournament, $delta): GeneralRanking {
            $general = $this->ensureGeneralRanking($user);
            $general->score = max(0, $general->score + $delta);
            $general->save();

            if ($tournament !== null) {
                $this->applyTournamentDelta($user, $tournament, $delta);
            }

            return $general;
        });
    }

    /** Met à jour le score par tournoi (créé à 0 si absent). */
    private function applyTournamentDelta(User $user, Tournament $tournament, int $delta): void
    {
        $existing = TournamentRanking::query()
            ->where('tournoi_id', $tournament->id)
            ->where('utilisateur_id', $user->id)
            ->first();

        $currentScore = $existing?->score ?? 0;
        $newScore = max(0, $currentScore + $delta);

        if ($existing === null) {
            TournamentRanking::query()->create([
                'tournoi_id' => $tournament->id,
                'utilisateur_id' => $user->id,
                'score' => $newScore,
            ]);

            return;
        }

        TournamentRanking::query()
            ->where('tournoi_id', $tournament->id)
            ->where('utilisateur_id', $user->id)
            ->update(['score' => $newScore]);
    }
}
