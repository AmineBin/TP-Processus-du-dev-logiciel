<?php

namespace App\Support;

use InvalidArgumentException;

final class LeaderboardRank
{
    /**
     * @var list<array{name: string, class: string, min_points: int, max_points: int|null}>
     */
    private const RANKS = [
        ['name' => 'Fer', 'class' => 'iron', 'min_points' => 0, 'max_points' => 999],
        ['name' => 'Bronze', 'class' => 'bronze', 'min_points' => 1000, 'max_points' => 1999],
        ['name' => 'Argent', 'class' => 'silver', 'min_points' => 2000, 'max_points' => 3499],
        ['name' => 'Or', 'class' => 'gold', 'min_points' => 3500, 'max_points' => 4999],
        ['name' => 'Platine', 'class' => 'platinum', 'min_points' => 5000, 'max_points' => 6499],
        ['name' => 'Diamant', 'class' => 'diamond', 'min_points' => 6500, 'max_points' => 7999],
        ['name' => 'Immortel', 'class' => 'immortal', 'min_points' => 8000, 'max_points' => 9999],
        ['name' => 'MAÎTRE', 'class' => 'master', 'min_points' => 10000, 'max_points' => null],
    ];

    /**
     * @return list<array{name: string, class: string, min_points: int, max_points: int|null}>
     */
    public static function all(): array
    {
        return self::RANKS;
    }

    /**
     * @return array{name: string, class: string, min_points: int, max_points: int|null}
     */
    public static function fromPoints(int $points): array
    {
        if ($points < 0) {
            throw new InvalidArgumentException('Les points ne peuvent pas être négatifs.');
        }

        foreach (array_reverse(self::RANKS) as $rank) {
            if ($points >= $rank['min_points']) {
                return $rank;
            }
        }

        throw new InvalidArgumentException('Aucun rang ne correspond à ce nombre de points.');
    }
}
