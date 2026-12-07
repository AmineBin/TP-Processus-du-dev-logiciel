<?php

namespace Tests\Unit;

use App\Support\LeaderboardRank;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class LeaderboardRankTest extends TestCase
{
    public function test_points_map_to_the_expected_rank_at_each_threshold(): void
    {
        $cases = [
            [0, 'Fer'],
            [999, 'Fer'],
            [1000, 'Bronze'],
            [1999, 'Bronze'],
            [2000, 'Argent'],
            [3499, 'Argent'],
            [3500, 'Or'],
            [4999, 'Or'],
            [5000, 'Platine'],
            [6499, 'Platine'],
            [6500, 'Diamant'],
            [7999, 'Diamant'],
            [8000, 'Immortel'],
            [9999, 'Immortel'],
            [10000, 'MAÎTRE'],
        ];

        foreach ($cases as [$points, $expectedRank]) {
            $this->assertSame($expectedRank, LeaderboardRank::fromPoints($points)['name']);
        }
    }

    public function test_negative_points_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        LeaderboardRank::fromPoints(-1);
    }
}
