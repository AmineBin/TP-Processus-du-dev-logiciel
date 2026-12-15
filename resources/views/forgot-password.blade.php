@extends('layouts.app')

@section('title', 'Mot de passe oublié')
@section('heading', 'Mot de passe oublié')
@section('body-class', 'register-page')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
    <link rel="stylesheet" href="{{ asset('css/register.css') }}">
@endpush

@section('content')
    <form method="POST" action="{{ route('password.email') }}" class="card form-card register-form">
        @csrf

        <p class="form-intro">Saisis l’adresse e-mail de ton compte : tu recevras un lien pour choisir un nouveau mot de passe.</p>

        <div style="grid-column: 1 / -1;">
            <label for="email">Adresse e-mail</label>
            <input type="email" id="email" name="email"
                value="{{ old('email') }}" placeholder="dio.brando@gmail.com" required autofocus>
        </div>

        <button type="submit" class="btn btn-primary">Envoyer le lien</button>

        <p>
            <a href="{{ route('login') }}">Retour à la connexion</a>
        </p>
    </form>
@endsection
