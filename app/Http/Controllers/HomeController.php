<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Support\LeaderboardRank;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

/** Présentation des catégories ; aucun traitement d’authentification ici. */
class HomeController extends Controller
{
    /** Charge les catégories racines et leurs sous-catégories pour l’accueil. */
    public function index(): View
    {
        $categories = DB::table('categorie')->whereNull('categorie_parent_id')->get();

        foreach ($categories as $categorie) {
            $categorie->sous_categories = DB::table('categorie')
                ->where('categorie_parent_id', $categorie->id)
                ->get();
        }

        $topPlayers = User::query()
            ->leftJoin('classement_general', 'classement_general.utilisateur_id', '=', 'utilisateur.id')
            // Comme la page Classement : ni admins ni organisateurs.
            ->whereHas('role', fn ($role) => $role->where('code', Role::USER_CODE))
            ->select('utilisateur.nom_utilisateur as player')
            ->selectRaw('COALESCE(classement_general.score, 0) as points')
            ->orderByDesc('points')
            ->orderBy('utilisateur.nom_utilisateur')
            ->limit(10)
            ->get()
            ->map(static function (User $user): array {
                $points = max(0, (int) $user->points);
                $rank = LeaderboardRank::fromPoints($points);

                return [
                    'player' => (string) $user->player,
                    'points' => $points,
                    'rank' => $rank['name'],
                    'class' => $rank['class'],
                ];
            });

        return view('home', compact('categories', 'topPlayers'));
    }
}
