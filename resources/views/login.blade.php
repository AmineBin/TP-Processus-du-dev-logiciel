@extends('layouts.app')

@section('title', 'Connexion')
@section('heading', 'Connexion')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
@endpush

@section('content')
    <form method="POST" action="{{ route('login.store') }}" class="card form-card">
        @csrf

        <div>
            <label for="email">Adresse e-mail</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required>
        </div>

        <div>
            <label for="password">Mot de passe</label>
            <input type="password" id="password" name="password" required>
        </div>

        <button type="submit" class="btn btn-primary">Se connecter</button>

        <p>
            <a href="{{ route('password.request') }}">Mot de passe oublié ?</a>
        </p>

        <div class="account-choice">
            <p>Pas encore de compte ? Je veux&nbsp;:</p>
            <div class="account-choice-buttons">
                <a class="account-choice-btn" href="{{ route('register', ['role' => 'UTILISATEUR']) }}">
                    <span>Participer</span>
                    <small>Compte utilisateur</small>
                </a>
                <a class="account-choice-btn" href="{{ route('register', ['role' => 'ORGANISATEUR']) }}">
                    <span>Organiser</span>
                    <small>Compte organisateur</small>
                </a>
            </div>
        </div>
    </form>

    <details class="card form-card" @if ($errors->first('email') === \App\Support\ErrorHandler::message(\App\Support\ErrorHandler::AUTH_EMAIL_NOT_VERIFIED)) open @endif>
        <summary>Pas reçu l’e-mail de confirmation ?</summary>
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <label for="verification-email">Adresse e-mail</label>
            <input type="email" id="verification-email" name="email" value="{{ old('email') }}" required>
            <button type="submit" class="btn">Renvoyer le lien</button>
        </form>
    </details>
@endsection
