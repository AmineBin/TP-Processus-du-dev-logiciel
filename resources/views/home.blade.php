@extends('layouts.app')

@section('title', 'Tournois')
@section('heading', 'Tournois')
@section('subheading', 'Choisissez une catégorie')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/leaderboard.css') }}">
@endpush

@section('content')
    {{-- Les accès par rôle sont dans la navigation ; on garde ici les raccourcis de parcours. --}}
    @if (auth()->user()->isOrganizer())
        <a class="btn btn-primary" href="{{ route('tournaments.create') }}">Créer un tournoi</a>
        <a class="btn btn-ghost" href="{{ route('organizer.registrations') }}">Valider les inscriptions</a>
    @endif
    @if (auth()->user()->isAdmin())
        <a class="btn btn-ghost" href="{{ route('admin.panel') }}">Valider les organisateurs</a>
    @endif
    <a class="btn-secondary" href="{{ route('leaderboard') }}">Voir le classement</a>
    <a class="back" href="{{ route('sport') }}">Voir tous les tournois</a>

    <section class="leaderboard-section home-leaderboard" aria-labelledby="home-leaderboard-title">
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
        <p class="home-leaderboard-more"><a class="btn-secondary" href="{{ route('leaderboard') }}">Voir le classement complet</a></p>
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
@endsection
