<?php

namespace App\Http\Controllers;

use App\Models\RegistrationStatus;
use App\Models\TournamentRegistration;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class OrganizerRegistrationController extends Controller
{
    public function index(Request $request): View
    {
        $demandes = TournamentRegistration::query()
            ->with(['user', 'tournament'])
            ->whereHas('tournament', fn ($query) => $query->where('organisateur_id', $request->user()->id))
            ->whereHas('status', fn ($query) => $query->where('code', RegistrationStatus::PENDING))
            ->orderByDesc('date_inscription')
            ->get();

        return view('organizer-registrations', compact('demandes'));
    }
}
