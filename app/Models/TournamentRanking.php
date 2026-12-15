<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Score de classement d'un utilisateur pour un tournoi donné. */
class TournamentRanking extends Model
{
    protected $table = 'classement_tournoi';

    public $incrementing = false;

    public $timestamps = false;

    protected $primaryKey = null;

    protected $fillable = ['tournoi_id', 'utilisateur_id', 'rang', 'score'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tournoi_id' => 'integer',
            'utilisateur_id' => 'integer',
            'rang' => 'integer',
            'score' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'utilisateur_id');
    }

    /** @return BelongsTo<Tournament, $this> */
    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class, 'tournoi_id');
    }
}
