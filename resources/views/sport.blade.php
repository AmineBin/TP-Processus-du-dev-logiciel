<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $name }} - Tournois</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/registrations.css') }}">
    <link rel="stylesheet" href="{{ asset('css/filters.css') }}">
</head>
<body>
<header class="header">
    @include('partials.profile-link')
    <h1>{{ $category ? 'Tournois de '.$name : $name }}</h1>
    <p>Découvre les tournois disponibles et inscris-toi !</p>
</header>

<main class="container">
    <a class="back" href="{{ route('home') }}">← Retour à l'accueil</a>

    @if (session('success'))
        <p class="success" role="status">{{ session('success') }}</p>
    @endif
    @if (session('error'))
        <p class="error" role="alert">{{ session('error') }}</p>
    @endif

    <section class="registration-summary">
        <h2>Mes inscriptions dans cette catégorie</h2>
        @if ($mesInscriptions->isNotEmpty())
            <p class="registration-intro">{{ $mesInscriptions->count() }} inscription(s) active(s), en attente ou confirmée(s).</p>
            <div class="registration-list">
                @foreach ($mesInscriptions as $tournoi)
                    <article class="registration-item">
                        <h3>{{ $tournoi->nom }}</h3>
                        <p><strong>Date de début :</strong> {{ $tournoi->date_debut->format('d/m/Y à H:i') }}</p>
                        @include('partials.registration-status', ['inscription' => $inscriptions->get($tournoi->id)])
                        <p><a href="{{ route('tournament.registration', ['id' => $tournoi->id]) }}">Voir mon inscription</a></p>
                    </article>
                @endforeach
            </div>
        @else
            <p class="registration-empty">Tu n'es inscrit(e) à aucun tournoi dans cette catégorie pour le moment.</p>
        @endif
    </section>

    @php
        $actionFiltres = route('sport', $category ? ['name' => \Illuminate\Support\Str::slug($category->nom)] : []);
        $valeur = fn (string $champ) => old($champ, $filtres[$champ] ?? null);
    @endphp

    <form method="GET" action="{{ $actionFiltres }}" class="tournament-filters" role="search">
        <div class="filters-header">
            <h2>Filtrer les tournois</h2>
            @if ($filtresActifs > 0)
                <span class="filters-badge">{{ $filtresActifs }} filtre(s) actif(s)</span>
            @endif
        </div>

        @if ($errors->any())
            <div class="error" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <div class="filters-grid">
            <div class="filter-field filter-field-wide">
                <label for="filtre-recherche">Nom du tournoi</label>
                <input type="search" id="filtre-recherche" name="recherche" class="form-control"
                       value="{{ $valeur('recherche') }}" maxlength="100" placeholder="Ex. : Valorant, échecs…">
            </div>

            @if ($disciplines->count() > 1)
                <div class="filter-field">
                    <label for="filtre-discipline">Discipline</label>
                    <select id="filtre-discipline" name="discipline" class="form-control">
                        <option value="">Toutes</option>
                        @foreach ($disciplines as $discipline)
                            <option value="{{ $discipline->id }}" @selected((string) $valeur('discipline') === (string) $discipline->id)>{{ $discipline->nom }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="filter-field">
                <label for="filtre-statut">Statut</label>
                <select id="filtre-statut" name="statut" class="form-control">
                    <option value="">Tous</option>
                    @foreach ($statuts as $statut)
                        <option value="{{ $statut->id }}" @selected((string) $valeur('statut') === (string) $statut->id)>{{ $statut->libelle }}</option>
                    @endforeach
                </select>
            </div>

            <div class="filter-field">
                <label for="filtre-date-min">À partir du</label>
                <input type="date" id="filtre-date-min" name="date_min" class="form-control" value="{{ $valeur('date_min') }}">
            </div>

            <div class="filter-field">
                <label for="filtre-date-max">Jusqu’au</label>
                <input type="date" id="filtre-date-max" name="date_max" class="form-control" value="{{ $valeur('date_max') }}">
            </div>

            <div class="filter-field">
                <label for="filtre-tri">Trier par</label>
                <select id="filtre-tri" name="tri" class="form-control">
                    @foreach ($tris as $cle => $libelle)
                        <option value="{{ $cle }}" @selected($valeur('tri') === $cle)>{{ $libelle }}</option>
                    @endforeach
                </select>
            </div>

            <label class="filter-checkbox">
                <input type="checkbox" name="ouverts" value="1" @checked($valeur('ouverts'))>
                <span>Seulement les tournois où je peux encore m’inscrire</span>
            </label>
        </div>

        <div class="filters-actions">
            <button type="submit" class="btn-register">Filtrer</button>
            <a href="{{ $actionFiltres }}" class="btn-secondary">Réinitialiser</a>
        </div>
    </form>

    <h2>Tournois disponibles</h2>
    <p class="filters-result">{{ $tournois->count() }} tournoi(s) trouvé(s){{ $filtresActifs > 0 ? ' avec ces filtres' : '' }}.</p>
    @forelse ($tournois as $tournoi)
        @php
            $inscription = $inscriptions->get($tournoi->id);
            $complet = $tournoi->nombre_max_participants !== null && $tournoi->active_registrations_count >= $tournoi->nombre_max_participants;
        @endphp
        <article class="tournament-card">
            <div class="tournament-banner">{{ strtoupper($tournoi->nom) }}</div>
            <div class="tournament-content">
                @if ($inscription)
                    @include('partials.registration-status', ['inscription' => $inscription])
                @endif
                @if ($tournoi->isClosed() || $tournoi->registrationDeadlinePassed())
                    <p class="tournament-state-badge tournament-state-badge--closed">Clôturé</p>
                @elseif ($complet)
                    <p class="tournament-state-badge tournament-state-badge--full">Complet</p>
                @endif
                <h3>{{ $tournoi->nom }}</h3>
                <p class="description">{{ $tournoi->description ?? 'Aucune description disponible.' }}</p>
                <h4>Informations du tournoi</h4>
                <ul class="tournament-info">
                    <li><strong>Discipline :</strong> {{ $tournoi->category?->nom ?? 'Non renseignée' }}</li>
                    <li><strong>Date de début :</strong> {{ $tournoi->date_debut->format('d/m/Y à H:i') }}</li>
                    <li><strong>Date de fin :</strong> {{ $tournoi->date_fin?->format('d/m/Y à H:i') ?? 'Non définie' }}</li>
                    <li><strong>Date limite d'inscription :</strong> {{ $tournoi->date_limite_inscription?->format('d/m/Y à H:i') ?? 'Au début du tournoi' }}</li>
                    <li><strong>Participants :</strong> {{ $tournoi->active_registrations_count }} / {{ $tournoi->nombre_max_participants ?? 'Non limité' }}</li>
                </ul>
                <div class="eligibility">
                    <h4>Règlement du tournoi</h4>
                    <p>{{ $tournoi->regles ?? 'Aucun règlement disponible.' }}</p>
                </div>

                @if ((int) $tournoi->organisateur_id === (int) auth()->id())
                    <p class="registration-notice">Tu es l’organisateur de ce tournoi.</p>
                    <a href="{{ route('tournament.participants', ['id' => $tournoi->id]) }}" class="btn-register">Vue d’ensemble</a>
                @elseif ($inscription?->isActive())
                    <p class="already-registered">Ton inscription à ce tournoi est déjà enregistrée.</p>
                @elseif ($tournoi->isClosed())
                    <p class="registration-notice registration-notice--closed">
                        <span class="registration-notice__label">Inscriptions clôturées</span>
                        Le tournoi est clôturé.
                    </p>
                @elseif ($tournoi->registrationDeadlinePassed())
                    <p class="registration-notice registration-notice--closed">
                        <span class="registration-notice__label">Inscriptions clôturées</span>
                        La date limite d’inscription est dépassée.
                    </p>
                @elseif ($complet)
                    <p class="registration-notice registration-notice--full">
                        <span class="registration-notice__label">Tournoi complet</span>
                        Toutes les places ont été prises ({{ $tournoi->active_registrations_count }}/{{ $tournoi->nombre_max_participants }}).
                    </p>
                @elseif ($inscription && !$inscription->isCancelled())
                    <p class="registration-notice">Ce statut ne permet pas une nouvelle inscription.</p>
                @else
                    <a href="{{ route('tournament.registration', ['id' => $tournoi->id]) }}" class="btn-register">{{ $inscription?->isCancelled() ? 'Se réinscrire au tournoi' : "S'inscrire au tournoi" }}</a>
                @endif

                {{-- La liste des inscrits reste réservée à l’organisateur du tournoi et aux admins. --}}
                @if (auth()->user()->isAdmin() && (int) $tournoi->organisateur_id !== (int) auth()->id())
                    <p>
                        <a href="{{ route('tournament.participants', ['id' => $tournoi->id]) }}">Voir les participants</a>
                    </p>
                @endif
            </div>
        </article>
    @empty
        <div class="empty">
            @if ($filtresActifs > 0)
                <p>Aucun tournoi ne correspond à ces filtres.</p>
                <a href="{{ $actionFiltres }}" class="btn-register">Effacer les filtres</a>
            @else
                <p>Aucun tournoi n'est disponible pour cette catégorie pour le moment.</p>
                <a href="{{ route('home') }}" class="btn-register">Retour à l'accueil</a>
            @endif
        </div>
    @endforelse
</main>
<footer class="footer"><p>© {{ date('Y') }} - Sport &amp; Tournois</p></footer>
</body>
</html>
