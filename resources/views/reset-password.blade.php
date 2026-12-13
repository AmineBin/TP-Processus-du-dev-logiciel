<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Nouveau mot de passe</title>

    <!-- Même feuilles de style que la connexion et l’inscription -->
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
    <link rel="stylesheet" href="{{ asset('css/register.css') }}">
</head>

<body class="register-page">

<header class="header">
    <h1>Nouveau mot de passe</h1>
</header>

<main class="container">

    <form method="POST" action="{{ route('password.update') }}" class="card form-card register-form">

        @csrf

        <!-- Jeton reçu dans le lien de l’e-mail -->
        <input type="hidden" name="token" value="{{ $token }}">

        @if ($errors->any())
            <div class="error-message">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <div style="grid-column: 1 / -1;">
            <label for="email">Adresse e-mail</label>
            <input type="email" id="email" name="email"
                value="{{ old('email', $email) }}" required>
        </div>

        <div>
            <label for="password">Nouveau mot de passe</label>
            <input type="password" id="password" name="password" minlength="8" required autofocus>
        </div>

        <div>
            <label for="password_confirmation">Confirmer le mot de passe</label>
            <input type="password" id="password_confirmation" name="password_confirmation" minlength="8" required>
        </div>

        <button type="submit">Enregistrer le mot de passe</button>

        <p>
            <a href="{{ route('login') }}">Retour à la connexion</a>
        </p>

    </form>

</main>

</body>
</html>