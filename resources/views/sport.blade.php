@extends('layouts.app')

@section('title', $name.' - Tournois')
@section('heading', $category ? 'Tournois de '.$name : $name)
@section('subheading', 'Découvre les tournois disponibles et inscris-toi !')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/registrations.css') }}">
    <link rel="stylesheet" href="{{ asset('css/filters.css') }}">
@endpush

@section('content')
    <a class="back" href="{{ route('home') }}">← Retour à l'accueil</a>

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

        {{-- Les erreurs de filtres sont affichées par partials/flash, en haut du contenu. --}}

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
    {{-- total() et non count() : avec la pagination, count() ne décrirait que la page. --}}
    <p class="filters-result">{{ $tournois->total() }} tournoi(s) trouvé(s){{ $filtresActifs > 0 ? ' avec ces filtres' : '' }}.</p>
    <div class="tournament-grid">
    @forelse ($tournois as $tournoi)
        @php
            $inscription = $inscriptions->get($tournoi->id);
            $complet = $tournoi->nombre_max_participants !== null && $tournoi->active_registrations_count >= $tournoi->nombre_max_participants;
            $detail = route('tournament.registration', ['id' => $tournoi->id]);
        @endphp
        {{-- Carte résumée : le règlement et les infos pratiques sont sur la page du tournoi. --}}
        <article class="tournament-card tournament-card--compact">
            <div class="tournament-banner">{{ $tournoi->category?->nom ?? 'Tournoi' }}</div>
            <div class="tournament-content">
                <div class="tournament-badges">
                    @if ($inscription)
                        @include('partials.registration-status', ['inscription' => $inscription])
                    @endif
                    @if ($tournoi->isCancelled())
                        <p class="tournament-state-badge tournament-state-badge--closed">Annulé</p>
                    @elseif ($tournoi->isClosed() || $tournoi->registrationDeadlinePassed())
                        <p class="tournament-state-badge tournament-state-badge--closed">Clôturé</p>
                    @elseif ($complet)
                        <p class="tournament-state-badge tournament-state-badge--full">Complet</p>
                    @endif
                </div>
                <h3><a href="{{ $detail }}">{{ $tournoi->nom }}</a></h3>
                <p class="description">{{ $tournoi->description ?? 'Aucune description disponible.' }}</p>
                <ul class="tournament-info">
                    <li><strong>Début :</strong> {{ $tournoi->date_debut->format('d/m/Y à H:i') }}</li>
                    <li><strong>Inscriptions jusqu’au :</strong> {{ $tournoi->date_limite_inscription?->format('d/m/Y') ?? 'début du tournoi' }}</li>
                    <li><strong>Places :</strong> {{ $tournoi->active_registrations_count }} / {{ $tournoi->nombre_max_participants ?? '∞' }}</li>
                </ul>

                <div class="tournament-actions">
                    @if ($inscription?->isActive())
                        <a href="{{ $detail }}" class="btn-secondary">Voir mon inscription</a>
                    @elseif ((int) $tournoi->organisateur_id === (int) auth()->id() || $tournoi->isClosed() || $tournoi->registrationDeadlinePassed() || $complet || ($inscription && ! $inscription->isCancelled()))
                        <a href="{{ $detail }}" class="btn-secondary">Voir le tournoi</a>
                    @else
                        <a href="{{ $detail }}" class="btn-register">{{ $inscription?->isCancelled() ? 'Se réinscrire au tournoi' : "S'inscrire au tournoi" }}</a>
                    @endif

                    {{-- La liste des inscrits reste réservée à l’organisateur du tournoi et aux admins. --}}
                    @if (auth()->user()->isAdmin() || $tournoi->organisateur_id === auth()->id())
                        <p class="tournament-owner-links">
                            <a href="{{ route('tournament.participants', ['id' => $tournoi->id]) }}">Participants</a>
                            · <a href="{{ route('tournament.results', ['id' => $tournoi->id]) }}">Résultats</a>
                        </p>
                    @endif
                </div>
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
    </div>

    {{ $tournois->links() }}
@endsection
