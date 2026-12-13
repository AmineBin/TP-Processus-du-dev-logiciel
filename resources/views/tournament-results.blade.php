@extends('layouts.app')

@section('title', 'Résultats — '.$tournoi->nom)
@section('heading', 'Résultats')
@section('subheading', $tournoi->nom.($tournoi->category ? ' · '.$tournoi->category->nom : ''))
@section('main-class', 'admin-panel')

@section('content')
    <section class="admin-card" aria-labelledby="results-title">
        <div class="admin-card-header">
            <h2 id="results-title">Classement du tournoi</h2>
            <p>
                Donne un rang à chaque participant confirmé (1 = vainqueur). L’enregistrement clôture le tournoi
                et attribue les points : 1<sup>er</sup> {{ \App\Services\RankingService::FIRST_PLACE_POINTS }} pts,
                2<sup>e</sup> {{ \App\Services\RankingService::SECOND_PLACE_POINTS }} pts,
                3<sup>e</sup> {{ \App\Services\RankingService::THIRD_PLACE_POINTS }} pts,
                moitié haute {{ \App\Services\RankingService::TOP_HALF_POINTS }} pts,
                participation {{ \App\Services\RankingService::PARTICIPATION_POINTS }} pts.
            </p>
            <p><a href="{{ route('tournament.participants', ['id' => $tournoi->id]) }}">← Retour aux participants</a></p>
        </div>

        @if (! $commence)
            <p class="admin-empty">Le tournoi n’a pas encore commencé : les résultats se saisissent après son début.</p>
        @elseif ($participants->isEmpty())
            <p class="admin-empty">Aucun participant confirmé à classer.</p>
        @else
            @error('ranks')
                <p class="registration-notice" role="alert">{{ $message }}</p>
            @enderror

            <form method="POST" action="{{ route('tournament.results.store', ['id' => $tournoi->id]) }}">
                @csrf
                <ul class="request-list">
                    @foreach ($participants as $inscription)
                        @php($resultat = $resultats->get($inscription->utilisateur_id))
                        <li class="request-row">
                            <div class="user-details">
                                <label class="user-name" for="rank-{{ $inscription->utilisateur_id }}">
                                    {{ $inscription->user->nom_utilisateur }}
                                </label>
                                @if ($resultat)
                                    <div class="user-meta">Enregistré : {{ $resultat->rang }}<sup>{{ $resultat->rang === 1 ? 'er' : 'e' }}</sup> · {{ $resultat->score }} pts</div>
                                @endif
                                @error('ranks.'.$inscription->utilisateur_id)
                                    <div class="user-meta" role="alert">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="request-actions">
                                <input type="number" class="rank-input" min="1" max="{{ $participants->count() }}" required
                                       id="rank-{{ $inscription->utilisateur_id }}"
                                       name="ranks[{{ $inscription->utilisateur_id }}]"
                                       value="{{ old('ranks.'.$inscription->utilisateur_id, $resultat?->rang) }}"
                                       aria-label="Rang de {{ $inscription->user->nom_utilisateur }}">
                            </div>
                        </li>
                    @endforeach
                </ul>
                <button type="submit" class="btn btn-primary">Enregistrer les résultats et clôturer</button>
            </form>
        @endif
    </section>
@endsection
