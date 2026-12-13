@extends('layouts.app')

@section('title', 'Nouveau mot de passe')
@section('heading', 'Nouveau mot de passe')
@section('body-class', 'register-page')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
    <link rel="stylesheet" href="{{ asset('css/register.css') }}">
@endpush

@section('content')
    <form method="POST" action="{{ route('password.update') }}" class="card form-card register-form">
        @csrf

        {{-- Jeton reçu dans le lien de l’e-mail --}}
        <input type="hidden" name="token" value="{{ $token }}">

        <div style="grid-column: 1 / -1;">
            <label for="email">Adresse e-mail</label>
            <input type="email" id="email" name="email" value="{{ old('email', $email) }}" required>
        </div>

        <div>
            <label for="password">Nouveau mot de passe</label>
            <input type="password" id="password" name="password" minlength="8" required autofocus>
        </div>

        <div>
            <label for="password_confirmation">Confirmer le mot de passe</label>
            <input type="password" id="password_confirmation" name="password_confirmation" minlength="8" required>
        </div>

        <button type="submit" class="btn btn-primary">Enregistrer le mot de passe</button>

        <p>
            <a href="{{ route('login') }}">Retour à la connexion</a>
        </p>
    </form>
@endsection
