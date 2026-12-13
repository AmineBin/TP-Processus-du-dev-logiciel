<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Participants — {{ $tournoi->nom }}</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/tournament-participants.css') }}">
</head>
<body>
<header class="header">
    @include('partials.profile-link')
    <h1>Participants</h1>
    <p>{{ $tournoi->nom }}@if ($tournoi->category) · {{ $tournoi->category->nom }} @endif</p>
</header>

<main class="admin-panel">
    <a class="back" href="{{ route('home') }}">← Retour à l’accueil</a>

    @if (session('success'))
        <p class="admin-message admin-message-success" role="status">{{ session('success') }}</p>
    @endif
    @if (session('error'))
        <p class="admin-message admin-message-error" role="alert">{{ session('error') }}</p>
    @endif

    <section class="admin-card" aria-labelledby="participants-title">
        <div class="admin-card-header">
            <h2 id="participants-title">Inscrits</h2>
            <p>
                {{ $actifs }} place{{ $actifs > 1 ? 's' : '' }} occupée{{ $actifs > 1 ? 's' : '' }}
                sur {{ $tournoi->nombre_max_participants ?? 'un nombre non limité' }}
                @if ($tournoi->nombre_max_participants !== null)
                    ({{ max(0, $tournoi->nombre_max_participants - $actifs) }} restante(s))
                @endif
            </p>
            @if ($tournoi->isClosed())
                <p>
                    Tournoi {{ strtolower($tournoi->status?->libelle ?? $tournoi->status?->code ?? 'clôturé') }}.
                    @if ($tournoi->winner)
                        Gagnant : {{ $tournoi->winner->prenom }} {{ $tournoi->winner->nom }}
                        ({{ $tournoi->winner->nom_utilisateur }}).
                    @endif
                </p>
            @elseif ((int) $tournoi->organisateur_id === (int) auth()->id())
                <form method="POST" class="tournament-close-form"
                      action="{{ route('tournament.close', ['id' => $tournoi->id]) }}">
                    @csrf
                    <div class="tournament-close-form__intro">
                        <h3>Clôturer le tournoi</h3>
                        <p>Choisis le résultat du tournoi. Une clôture ne peut pas être annulée.</p>
                    </div>
                    <div class="tournament-close-form__field">
                        <label for="resultat">Résultat</label>
                        <select id="resultat" name="resultat" required>
                            <option value="TERMINE">Terminé</option>
                            <option value="ANNULE">Annulé</option>
                        </select>
                    </div>
                    <div class="tournament-close-form__field">
                        <label for="gagnant_id">Gagnant</label>
                        <select id="gagnant_id" name="gagnant_id">
                            <option value="">Choisir un gagnant</option>
                            @foreach ($participantsActifs as $participant)
                                <option value="{{ $participant->utilisateur_id }}">
                                    {{ $participant->user->prenom }} {{ $participant->user->nom }}
                                    ({{ $participant->user->nom_utilisateur }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <p class="tournament-close-form__hint">Obligatoire pour terminer le tournoi. Il faut au moins deux participants actifs.</p>
                    <button type="submit" class="tournament-close-form__submit">Clôturer le tournoi</button>
                </form>
            @endif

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

                        @if (! $tournoi->isClosed() && $inscription->isActive())
                            <div class="request-actions" aria-label="Actions pour {{ $inscription->user->nom_utilisateur }}">
                                {{-- Retirer annule l’inscription : la place est rendue, la trace conservée. --}}
                                <form method="POST"
                                      action="{{ route('tournament.participants.remove', ['id' => $tournoi->id, 'registrationId' => $inscription->id]) }}">
                                    @csrf
                                    <button type="submit" class="button-remove-participant">Retirer</button>
                                </form>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</main>

<footer class="footer">
    <p>© {{ date('Y') }} - Sport &amp; Tournois</p>
</footer>
</body>
</html>
