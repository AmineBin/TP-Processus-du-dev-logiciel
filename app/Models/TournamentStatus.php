<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Statuts de référence affichés dans le formulaire, sans supposer leurs IDs. */
class TournamentStatus extends Model
{
    public const EN_COURS = 'EN_COURS';

    public const TERMINE = 'TERMINE';

    public const ANNULE = 'ANNULE';

    protected $table = 'statut_tournoi';

    public $timestamps = false;
}
