<?php

namespace App\Http\Controllers;

use App\Support\LeaderboardRank;
use Illuminate\Contracts\View\View;

class LeaderboardController extends Controller
{
    public function index(): View
    {
        $ranks = LeaderboardRank::all();

        $leaderboard = [
            ['player' => 'Astra', 'points' => 14000],
            ['player' => 'Raven', 'points' => 11000],
            ['player' => 'Kairo', 'points' => 9800],
            ['player' => 'Nyx', 'points' => 8500],
            ['player' => 'Orion', 'points' => 7900],
            ['player' => 'Mistral', 'points' => 7500],
            ['player' => 'Pixel', 'points' => 7000],
            ['player' => 'Echo', 'points' => 6600],
            ['player' => 'Vega', 'points' => 6400],
            ['player' => 'Sora', 'points' => 6000],
            ['player' => 'Blitz', 'points' => 5500],
            ['player' => 'Lynx', 'points' => 5100],
            ['player' => 'Comet', 'points' => 4900],
            ['player' => 'Drift', 'points' => 4500],
            ['player' => 'Jade', 'points' => 3800],
            ['player' => 'Onyx', 'points' => 3600],
            ['player' => 'Frost', 'points' => 3400],
            ['player' => 'Ember', 'points' => 3000],
            ['player' => 'Quill', 'points' => 2500],
            ['player' => 'Rune', 'points' => 2100],
            ['player' => 'Nova', 'points' => 1900],
            ['player' => 'Ash', 'points' => 1700],
            ['player' => 'Zephyr', 'points' => 1300],
            ['player' => 'Sol', 'points' => 1050],
            ['player' => 'Vale', 'points' => 950],
            ['player' => 'Kai', 'points' => 800],
            ['player' => 'Mika', 'points' => 600],
            ['player' => 'Tess', 'points' => 400],
            ['player' => 'Remy', 'points' => 200],
            ['player' => 'Iris', 'points' => 100],
        ];
        $leaderboard = array_map(static function (array $player): array {
            $rank = LeaderboardRank::fromPoints($player['points']);

            return [...$player, 'rank' => $rank['name'], 'class' => $rank['class']];
        }, $leaderboard);

        return view('leaderboard', compact('ranks', 'leaderboard'));
    }
}
