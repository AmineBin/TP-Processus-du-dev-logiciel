<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Role;
use App\Models\User;
use App\Support\LeaderboardRank;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LeaderboardController extends Controller
{
    public function index(Request $request): View
    {
        $ranks = LeaderboardRank::all();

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
        $selectedCategoryId = null;
        $matchedOption = false;

        foreach ($categoryOptions as $option) {
            $optionSlug = $option['slug'] ?? null;
            if ($option['value'] === $selectedCategory || ($optionSlug !== null && $optionSlug === $selectedCategory)) {
                $matchedOption = true;
                $selectedCategory = $option['value'];
                $selectedLabel = $option['label'];
                $selectedCategoryId = $option['value'] === 'all' ? null : (int) $option['value'];
                break;
            }
        }

        if (! $matchedOption) {
            $selectedCategory = 'all';
            $selectedLabel = 'Toutes les catégories';
            $selectedCategoryId = null;
        }

        $leaderboard = $this->board($this->playersForCategory($selectedCategoryId));

        return view('leaderboard', compact('ranks', 'leaderboard', 'categoryOptions', 'selectedCategory', 'selectedLabel'));
    }

    /**
     * @return Collection<int, array{player: string, points: int}>
     */
    private function playersForCategory(?int $categoryId): Collection
    {
        if ($categoryId === null) {
            return User::query()
                ->leftJoin('classement_general', 'classement_general.utilisateur_id', '=', 'utilisateur.id')
                // Seuls les joueurs sont classés : ni admins ni organisateurs.
                ->whereHas('role', fn ($role) => $role->where('code', Role::USER_CODE))
                ->select('utilisateur.nom_utilisateur as player')
                ->selectRaw('COALESCE(classement_general.score, 0) as points')
                ->orderByDesc('points')
                ->orderBy('utilisateur.nom_utilisateur')
                ->get()
                ->map(fn (User $user): array => [
                    'player' => (string) $user->player,
                    'points' => (int) $user->points,
                ]);
        }

        $category = Category::query()->find($categoryId);
        if ($category === null) {
            return collect();
        }

        $categoryIds = $category->subtreeIds();

        return DB::table('classement_tournoi')
            ->join('utilisateur', 'utilisateur.id', '=', 'classement_tournoi.utilisateur_id')
            ->join('tournoi', 'tournoi.id', '=', 'classement_tournoi.tournoi_id')
            ->whereIn('tournoi.categorie_id', $categoryIds)
            ->groupBy('utilisateur.id', 'utilisateur.nom_utilisateur')
            ->select('utilisateur.nom_utilisateur as player')
            ->selectRaw('SUM(classement_tournoi.score) as points')
            ->orderByDesc('points')
            ->orderBy('utilisateur.nom_utilisateur')
            ->get()
            ->map(fn (object $row): array => [
                'player' => (string) $row->player,
                'points' => max(0, (int) $row->points),
            ]);
    }

    /**
     * @param  Collection<int, array{player: string, points: int}>  $players
     * @return list<array{player: string, points: int, rank: string, class: string}>
     */
    private function board(Collection $players): array
    {
        return $players->map(static function (array $player): array {
            $rank = LeaderboardRank::fromPoints(max(0, $player['points']));

            return [...$player, 'points' => max(0, $player['points']), 'rank' => $rank['name'], 'class' => $rank['class']];
        })->values()->all();
    }
}
