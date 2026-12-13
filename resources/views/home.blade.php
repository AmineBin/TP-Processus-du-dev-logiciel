@extends('layouts.app')

@section('title', 'Tournois')
@section('heading', 'Tournois')
@section('subheading', 'Choisissez une catégorie')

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
