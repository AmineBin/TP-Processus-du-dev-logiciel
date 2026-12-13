@extends('layouts.app')

@section('title', 'Participants — '.$tournoi->nom)
@section('heading', 'Participants')
@section('subheading', $tournoi->nom.($tournoi->category ? ' · '.$tournoi->category->nom : ''))
@section('main-class', 'admin-panel')

@section('content')
    <section class="admin-card" aria-labelledby="participants-title">
        <div class="admin-card-header">
            <h2 id="participants-title">Inscrits</h2>
            <p><a href="{{ route('tournament.results', ['id' => $tournoi->id]) }}">Saisir les résultats du tournoi →</a></p>
            <p>
                {{ $actifs }} place{{ $actifs > 1 ? 's' : '' }} occupée{{ $actifs > 1 ? 's' : '' }}
                sur {{ $tournoi->nombre_max_participants ?? 'un nombre non limité' }}
                @if ($tournoi->nombre_max_participants !== null)
                    ({{ max(0, $tournoi->nombre_max_participants - $actifs) }} restante(s))
                @endif
            </p>

            <nav class="admin-filters" aria-label="Filtrer par statut">
                <a class="admin-filter {{ $statut === null ? 'is-active' : '' }}"
                   href="{{ route('tournament.participants', ['id' => $tournoi->id]) }}"
                   @if ($statut === null) aria-current="page" @endif>
                    Tous ({{ $parStatut->sum() }})
                </a>
                @foreach ($statuts as $code)
                    <a class="admin-filter {{ $statut === $code ? 'is-active' : '' }}"
                       href="{{ route('tournament.participants', ['id' => $tournoi->id, 'statut' => $code]) }}"
                       @if ($statut === $code) aria-current="page" @endif>
                        {{ str_replace('_', ' ', $code) }} ({{ $parStatut->get($code, 0) }})
                    </a>
                @endforeach
            </nav>
        </div>

        @if ($inscriptions->isEmpty())
            <p class="admin-empty">Aucun inscrit à afficher pour ce filtre.</p>
        @else
            <ul class="request-list">
                @foreach ($inscriptions as $inscription)
                    <li class="request-row">
                        <div class="user-details">
                            <div class="user-name">
                                {{ $inscription->user->prenom }} {{ $inscription->user->nom }}
                                ({{ $inscription->user->nom_utilisateur }})
                            </div>
                            <div class="user-email">{{ $inscription->user->email }}</div>
                            <div class="user-meta">
                                Statut : {{ $inscription->status?->code }}
                                @if ($inscription->date_inscription)
                                    · Inscrit le {{ $inscription->date_inscription->format('d/m/Y à H:i') }}
                                @endif
                                @if ($inscription->user->numero_telephone)
                                    · Tél. : {{ $inscription->user->numero_telephone }}
                                @endif
                            </div>
                        </div>

                        @if ($inscription->isActive())
                            <div class="request-actions" aria-label="Actions pour {{ $inscription->user->nom_utilisateur }}">
                                {{-- Retirer annule l'inscription : la place est rendue, la trace conservée. --}}
                                <form method="POST"
                                      action="{{ route('tournament.participants.remove', ['id' => $tournoi->id, 'registrationId' => $inscription->id]) }}">
                                    @csrf
                                    <button type="submit" class="btn button-refuse">Retirer</button>
                                </form>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{ $inscriptions->links() }}
@endsection
