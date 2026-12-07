<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Classement - Sport &amp; Tournois</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/leaderboard.css') }}">
</head>
<body>
<header class="header">
    @include('partials.profile-link')
    <h1>Classement</h1>
    <p>Découvre les joueurs les mieux classés et les rangs à gravir.</p>
</header>

<main class="leaderboard-container">
    <a class="back" href="{{ route('home') }}">← Retour à l’accueil</a>

    <section class="leaderboard-section" aria-labelledby="rank-progression-title">
        <h2 id="rank-progression-title">Progression des rangs</h2>
        <p class="leaderboard-intro">Les rangs sont présentés du premier au plus élevé.</p>
        <ol class="rank-grid">
            @foreach ($ranks as $index => $rank)
                <li class="rank-card">
                    <span class="rank-number">RANG {{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                    <span class="rank-name rank-{{ $rank['class'] }}">{{ $rank['name'] }}</span>
                    <span class="rank-range">
                        {{ number_format($rank['min_points'], 0, ',', ' ') }}
                        @if ($rank['max_points'] !== null)
                            – {{ number_format($rank['max_points'], 0, ',', ' ') }}
                        @else
                            +
                        @endif
                        pts
                    </span>
                </li>
            @endforeach
        </ol>
    </section>

    <section class="leaderboard-section" aria-labelledby="leaderboard-title">
        <h2 id="leaderboard-title">Meilleurs joueurs</h2>
        <p class="leaderboard-intro">Classement de démonstration par catégorie de tournoi.</p>

        <div class="leaderboard-category-bar">
            <form method="GET" action="{{ route('leaderboard') }}" class="leaderboard-category-form" id="leaderboard-category-form">
                <label for="leaderboard-category">Catégorie</label>
                <select id="leaderboard-category" name="categorie" data-autosubmit="true">
                    @foreach ($categoryOptions as $option)
                        <option value="{{ $option['value'] }}" @selected($selectedCategory === $option['value'])>{{ $option['label'] }}</option>
                    @endforeach
                </select>
                <noscript><button type="submit" class="btn-secondary leaderboard-category-submit">Afficher</button></noscript>
            </form>
            <p class="leaderboard-current-category" aria-live="polite">
                Catégorie affichée : <span class="leaderboard-category-name">{{ $selectedLabel }}</span>
            </p>
        </div>

        <div class="leaderboard-controls">
            <label for="leaderboard-limit">Nombre de joueurs</label>
            <select id="leaderboard-limit">
                <option value="10" selected>10</option>
                <option value="20">20</option>
                <option value="30">30</option>
            </select>
            <div class="leaderboard-arrows">
                <button type="button" id="leaderboard-previous" class="leaderboard-arrow" aria-label="Page précédente" aria-controls="leaderboard-track" disabled>
                    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m15 18-6-6 6-6"></path></svg>
                </button>
                <button type="button" id="leaderboard-next" class="leaderboard-arrow" aria-label="Page suivante" aria-controls="leaderboard-track">
                    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m9 18 6-6-6-6"></path></svg>
                </button>
            </div>
        </div>
        <ul class="leaderboard-track" id="leaderboard-track" aria-label="Classement des joueurs">
            @foreach ($leaderboard as $index => $entry)
                <li class="leaderboard-player-card" data-leaderboard-index="{{ $index }}" @if ($index >= 10) hidden @endif>
                    <span class="leaderboard-position">#{{ $index + 1 }}</span>
                    <h3 class="leaderboard-player">{{ $entry['player'] }}</h3>
                    <span class="leaderboard-rank rank-{{ $entry['class'] }}">{{ $entry['rank'] }}</span>
                    <p class="leaderboard-points">{{ number_format($entry['points'], 0, ',', ' ') }} pts</p>
                </li>
            @endforeach
        </ul>
        <p class="leaderboard-range" id="leaderboard-range" aria-live="polite">
            @if (count($leaderboard) === 0)
                Aucun joueur à afficher.
            @else
                Affichage 1 à {{ min(10, count($leaderboard)) }} sur {{ count($leaderboard) }}
            @endif
        </p>
        <noscript><p class="leaderboard-intro">Active JavaScript pour choisir le nombre de joueurs et utiliser les flèches.</p></noscript>
    </section>
</main>

<footer class="footer"><p>© {{ date('Y') }} - Sport &amp; Tournois</p></footer>
<script src="{{ asset('js/leaderboard.js') }}" defer></script>
</body>
</html>
