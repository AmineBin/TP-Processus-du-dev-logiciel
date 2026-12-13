<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tournois</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/leaderboard.css') }}">
</head>
<body>
<header class="header">
    @include('partials.profile-link')
    <h1>Tournois</h1>
    <p>Choisissez une catégorie</p>
</header>

<main class="container">
    @if (session('error'))
        <p class="error" role="alert">{{ session('error') }}</p>
    @endif

    @if (auth()->user()->isOrganizer())
        <a class="back" href="{{ route('tournaments.create') }}">Créer un tournoi</a>
        <a class="btn-secondary" href="{{ route('organizer.registrations') }}">Valider les inscriptions</a>
    @endif
    @if (auth()->user()->isAdmin())
        <a class="btn-secondary" href="{{ route('admin.panel') }}">Valider les organisateurs</a>
    @endif
    <a class="btn-secondary" href="{{ route('leaderboard') }}">Voir le classement</a>
    <a class="back" href="{{ route('sport') }}">Voir tous les tournois</a>

    <section class="leaderboard-section" aria-labelledby="home-leaderboard-title">
        <h2 id="home-leaderboard-title">Top 10 du classement</h2>
        <p class="leaderboard-intro">Les joueurs les mieux classés selon leurs points.</p>
        @if ($topPlayers->isEmpty())
            <p>Aucun joueur à afficher.</p>
        @else
            <ol class="leaderboard-track" aria-label="Top 10 des joueurs par points">
                @foreach ($topPlayers as $index => $entry)
                    <li class="leaderboard-player-card">
                        <span class="leaderboard-position">#{{ $index + 1 }}</span>
                        <h3 class="leaderboard-player">{{ $entry['player'] }}</h3>
                        <span class="leaderboard-rank rank-{{ $entry['class'] }}">{{ $entry['rank'] }}</span>
                        <p class="leaderboard-points">{{ number_format($entry['points'], 0, ',', ' ') }} pts</p>
                    </li>
                @endforeach
            </ol>
        @endif
        <a class="btn-secondary" href="{{ route('leaderboard') }}">Voir le classement complet</a>
    </section>

    @foreach ($categories as $categorie)
        <section class="section">
            <h2>{{ $categorie->nom }}</h2>
            <p>{{ $categorie->description }}</p>
            <ul class="grid">
                @forelse ($categorie->sous_categories as $sousCategorie)
                    <li class="card">
                        <a href="{{ route('sport', ['name' => \Illuminate\Support\Str::slug($sousCategorie->nom)]) }}">{{ $sousCategorie->nom }}</a>
                    </li>
                @empty
                    <li class="card">Aucune sous-catégorie disponible.</li>
                @endforelse
            </ul>
        </section>
    @endforeach
</main>
</body>
</html>
