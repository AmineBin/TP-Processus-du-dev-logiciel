<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Support\LeaderboardRank;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LeaderboardController extends Controller
{
    public function index(Request $request): View
    {
        $ranks = LeaderboardRank::all();

        $all = $this->board([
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
        ]);

        $boardsBySlug = [
            'jeux-video' => $this->board([
                ['player' => 'Nova', 'points' => 13200],
                ['player' => 'Pixel', 'points' => 11800],
                ['player' => 'Blitz', 'points' => 9600],
                ['player' => 'Glitch', 'points' => 8700],
                ['player' => 'Raven', 'points' => 8100],
                ['player' => 'Vega', 'points' => 7600],
                ['player' => 'Sora', 'points' => 6900],
                ['player' => 'Echo', 'points' => 6400],
                ['player' => 'Jinx', 'points' => 5900],
                ['player' => 'Nyx', 'points' => 5400],
                ['player' => 'Drift', 'points' => 4700],
                ['player' => 'Comet', 'points' => 4300],
                ['player' => 'Onyx', 'points' => 3900],
                ['player' => 'Frost', 'points' => 3600],
                ['player' => 'Ember', 'points' => 3200],
                ['player' => 'Rune', 'points' => 2700],
                ['player' => 'Ash', 'points' => 2200],
                ['player' => 'Quill', 'points' => 1800],
                ['player' => 'Zephyr', 'points' => 1400],
                ['player' => 'Sol', 'points' => 1100],
                ['player' => 'Mika', 'points' => 900],
                ['player' => 'Kai', 'points' => 700],
                ['player' => 'Tess', 'points' => 500],
                ['player' => 'Remy', 'points' => 300],
                ['player' => 'Iris', 'points' => 150],
            ]),
            'sports' => $this->board([
                ['player' => 'Astra', 'points' => 12500],
                ['player' => 'Kairo', 'points' => 10200],
                ['player' => 'Orion', 'points' => 9400],
                ['player' => 'Mistral', 'points' => 8600],
                ['player' => 'Lynx', 'points' => 7800],
                ['player' => 'Atlas', 'points' => 7300],
                ['player' => 'Jade', 'points' => 6700],
                ['player' => 'Valk', 'points' => 6200],
                ['player' => 'Sirocco', 'points' => 5700],
                ['player' => 'Bolt', 'points' => 5200],
                ['player' => 'Rex', 'points' => 4600],
                ['player' => 'Aria', 'points' => 4100],
                ['player' => 'Flint', 'points' => 3700],
                ['player' => 'Skye', 'points' => 3300],
                ['player' => 'Milo', 'points' => 2900],
                ['player' => 'Nora', 'points' => 2400],
                ['player' => 'Leo', 'points' => 2000],
                ['player' => 'Hugo', 'points' => 1600],
                ['player' => 'Noa', 'points' => 1200],
                ['player' => 'Lina', 'points' => 950],
                ['player' => 'Eva', 'points' => 750],
                ['player' => 'Tom', 'points' => 550],
                ['player' => 'Yanis', 'points' => 350],
                ['player' => 'Maya', 'points' => 200],
                ['player' => 'Zoé', 'points' => 100],
            ]),
        ];

        $categories = Category::query()
            ->whereNull('categorie_parent_id')
            ->orderBy('nom')
            ->get(['id', 'nom']);

        $categoryOptions = collect([
            ['value' => 'all', 'label' => 'Toutes les catégories'],
        ])->merge($categories->map(fn (Category $category): array => [
            'value' => (string) $category->id,
            'label' => $category->nom,
            'slug' => Str::slug($category->nom),
        ]))->all();

        $selectedCategory = (string) $request->query('categorie', 'all');
        $selectedLabel = 'Toutes les catégories';
        $leaderboard = $all;
        $matchedOption = false;

        foreach ($categoryOptions as $option) {
            $optionSlug = $option['slug'] ?? null;
            if ($option['value'] === $selectedCategory || ($optionSlug !== null && $optionSlug === $selectedCategory)) {
                $matchedOption = true;
                $selectedCategory = $option['value'];
                $selectedLabel = $option['label'];
                if ($option['value'] === 'all') {
                    $leaderboard = $all;
                } elseif ($optionSlug !== null && isset($boardsBySlug[$optionSlug])) {
                    $leaderboard = $boardsBySlug[$optionSlug];
                } else {
                    $leaderboard = [];
                }
                break;
            }
        }

        // Unknown category falls back to global leaderboard.
        if (! $matchedOption) {
            $selectedCategory = 'all';
            $selectedLabel = 'Toutes les catégories';
            $leaderboard = $all;
        }

        return view('leaderboard', compact('ranks', 'leaderboard', 'categoryOptions', 'selectedCategory', 'selectedLabel'));
    }

    /**
     * @param  list<array{player: string, points: int}>  $players
     * @return list<array{player: string, points: int, rank: string, class: string}>
     */
    private function board(array $players): array
    {
        return array_map(static function (array $player): array {
            $rank = LeaderboardRank::fromPoints($player['points']);

            return [...$player, 'rank' => $rank['name'], 'class' => $rank['class']];
        }, $players);
    }
}
