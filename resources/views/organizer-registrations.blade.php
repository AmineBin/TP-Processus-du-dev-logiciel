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
        <p class="error" role="alert">{{ session('error') }}</p>
    @endif
    @if (session('success'))
        <p class="success" role="status">{{ session('success') }}</p>
    @endif

    <section class="admin-card" aria-labelledby="registration-requests-title">
        <div class="admin-card-header">
            <h2 id="registration-requests-title">Inscriptions en attente</h2>
            <p>Les demandes affichées concernent uniquement tes tournois.</p>
        </div>

        @if ($demandes->isEmpty())
            <p class="registration-empty">Aucune inscription en attente pour tes tournois.</p>
        @else
            <ul class="request-list">
                @foreach ($demandes as $demande)
                    <li class="request-row">
                        <div class="user-details">
                            <div class="user-name">{{ $demande->user->prenom }} {{ $demande->user->nom }} ({{ $demande->user->nom_utilisateur }})</div>
                            <div class="user-email">{{ $demande->user->email }}</div>
                            <div class="user-email">Tournoi : {{ $demande->tournament->nom }}</div>
                        </div>
                        <div class="request-actions" aria-label="Actions pour {{ $demande->user->nom_utilisateur }}">
                            <form method="POST" action="{{ route('organizer.registrations.approve', ['id' => $demande->id]) }}">
                                @csrf
                                <button type="submit" class="button-accept">Accepter</button>
                            </form>
                            <form method="POST" action="{{ route('organizer.registrations.reject', ['id' => $demande->id]) }}">
                                @csrf
                                <button type="submit" class="button-refuse">Refuser</button>
                            </form>
                        </div>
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
