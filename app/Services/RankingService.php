<?php

namespace App\Services;

use App\Models\GeneralRanking;
use App\Models\Tournament;
use App\Models\TournamentRanking;
use App\Models\TournamentStatus;
use Illuminate\Support\Facades\DB;

/** Convertit les rangs d’un tournoi en points et tient le classement général à jour. */
class RankingService
{
    public const FIRST_PLACE_POINTS = 1000;

    public const SECOND_PLACE_POINTS = 700;

    public const THIRD_PLACE_POINTS = 500;

    public const TOP_HALF_POINTS = 250;

    public const PARTICIPATION_POINTS = 100;

    public const FINISHED_STATUS = 'TERMINE';

    /** Barème : podium, puis moitié haute du classement, puis participation. */
    public static function pointsFor(int $rank, int $participants): int
    {
        return match (true) {
            $rank === 1 => self::FIRST_PLACE_POINTS,
            $rank === 2 => self::SECOND_PLACE_POINTS,
            $rank === 3 => self::THIRD_PLACE_POINTS,
            $rank <= intdiv($participants + 1, 2) => self::TOP_HALF_POINTS,
            default => self::PARTICIPATION_POINTS,
        };
    }

    /**
     * Remplace les résultats du tournoi, le clôture et recalcule le total des joueurs concernés.
     * Réenregistrer des résultats corrige les points au lieu de les additionner.
     *
     * @param  array<int, int>  $ranks  Rang de chaque joueur, indexé par son ID.
     */
    public function recordResults(Tournament $tournament, array $ranks): void
    {
        DB::transaction(function () use ($tournament, $ranks): void {
            $previousPlayers = TournamentRanking::query()
                ->where('tournoi_id', $tournament->id)->pluck('utilisateur_id')->all();

            TournamentRanking::query()->where('tournoi_id', $tournament->id)->delete();

            foreach ($ranks as $userId => $rank) {
                TournamentRanking::query()->create([
                    'tournoi_id' => $tournament->id,
                    'utilisateur_id' => $userId,
                    'rang' => $rank,
                    'score' => self::pointsFor($rank, count($ranks)),
                ]);
            }

            $tournament->statut_id = TournamentStatus::query()->where('code', self::FINISHED_STATUS)->value('id');
            $tournament->save();

            $this->syncGeneralRanking([...$previousPlayers, ...array_keys($ranks)]);
        });
    }

    /** @param  list<int>  $userIds */
    private function syncGeneralRanking(array $userIds): void
    {
        foreach (array_unique($userIds) as $userId) {
            GeneralRanking::query()->updateOrCreate(
                ['utilisateur_id' => $userId],
                ['score' => (int) TournamentRanking::query()->where('utilisateur_id', $userId)->sum('score')],
            );
        }
    }
}
