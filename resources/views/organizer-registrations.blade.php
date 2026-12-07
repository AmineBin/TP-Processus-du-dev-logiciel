<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Demandes de participation</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>
<header class="header">
    @include('partials.profile-link')
    <h1>Demandes de participation</h1>
    <p>Consultez les utilisateurs souhaitant rejoindre vos tournois.</p>
</header>

<main class="admin-panel">
    <a class="back" href="{{ route('home') }}">← Retour à l’accueil</a>

    @if (session('error'))
        <p class="admin-message admin-message-error" role="alert">{{ session('error') }}</p>
    @endif
    @if (session('success'))
        <p class="admin-message admin-message-success" role="status">{{ session('success') }}</p>
    @endif

    <section class="admin-card" aria-labelledby="registration-requests-title">
        <div class="admin-card-header">
            <h2 id="registration-requests-title">Inscriptions en attente</h2>
            <p>Les demandes affichées concernent uniquement tes tournois.</p>

            <nav class="admin-filters" aria-label="Filtrer par statut">
                @foreach ($statuts as $code)
                    <a class="admin-filter {{ $statut === $code ? 'is-active' : '' }}"
                       href="{{ route('organizer.registrations', ['status' => $code]) }}"
                       @if ($statut === $code) aria-current="page" @endif>
                        {{ str_replace('_', ' ', $code) }}
                        @if ($code === \App\Models\RegistrationStatus::PENDING)
                            ({{ $enAttente }})
                        @endif
                    </a>
                @endforeach
            </nav>
        </div>

        @if ($demandes->isEmpty())
            <p class="admin-empty">Aucune inscription à afficher pour ce statut.</p>
        @else
            <ul class="request-list">
                @foreach ($demandes as $demande)
                    <li class="request-row">
                        <div class="user-details">
                            <div class="user-name">{{ $demande->user->prenom }} {{ $demande->user->nom }} ({{ $demande->user->nom_utilisateur }})</div>
                            <div class="user-email">{{ $demande->user->email }}</div>
                            <div class="user-meta">
                                Tournoi :
                                <a href="{{ route('tournament.participants', ['id' => $demande->tournament->id]) }}">{{ $demande->tournament->nom }}</a>
                                @if ($demande->date_inscription)
                                    · Demandée le {{ $demande->date_inscription->format('d/m/Y à H:i') }}
                                @endif
                                · Statut : {{ $demande->status?->code }}
                            </div>
                        </div>

                        @if ($demande->status?->code === \App\Models\RegistrationStatus::PENDING)
                            <div class="request-actions" aria-label="Actions pour {{ $demande->user->nom_utilisateur }}">
                                <form method="POST" action="{{ route('organizer.registrations.confirm', $demande->id) }}">
                                    @csrf
                                    <button type="submit" class="button-accept">Accepter</button>
                                </form>
                                <form method="POST" action="{{ route('organizer.registrations.reject', $demande->id) }}">
                                    @csrf
                                    <button type="submit" class="button-refuse">Refuser</button>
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
