<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\RejectOrganizerRequest;

/**
 * Variante Blade du refus : mêmes règles que l’API, mais un motif manquant
 * renvoie l’admin vers sa file d’attente plutôt que vers l’accueil.
 */
class RejectOrganizerRequestForm extends RejectOrganizerRequest
{
    protected $redirectRoute = 'admin.panel';
}
