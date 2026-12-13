<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Score global de classement d'un utilisateur (0 par défaut). */
class GeneralRanking extends Model
{
    protected $table = 'classement_general';

    protected $primaryKey = 'utilisateur_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['utilisateur_id', 'score'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'utilisateur_id' => 'integer',
            'score' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'utilisateur_id');
    }
}
