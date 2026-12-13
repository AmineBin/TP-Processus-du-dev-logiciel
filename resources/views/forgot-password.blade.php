<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Mot de passe oublié</title>

    <!-- Même feuilles de style que la connexion et l’inscription -->
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
    <link rel="stylesheet" href="{{ asset('css/register.css') }}">
</head>

<body class="register-page">

<header class="header">
    <h1>Mot de passe oublié</h1>
</header>

<main class="container">

    <form method="POST" action="{{ route('password.email') }}" class="card form-card register-form">

        @csrf

        @if (session('success'))
            <p class="success">{{ session('success') }}</p>
        @endif

        @if ($errors->any())
            <div class="error-message">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <p>Saisis l’adresse e-mail de ton compte : tu recevras un lien pour choisir un nouveau mot de passe.</p>

        <div style="grid-column: 1 / -1;">
            <label for="email">Adresse e-mail</label>
            <input type="email" id="email" name="email"
                value="{{ old('email') }}" placeholder="dio.brando@gmail.com" required autofocus>
        </div>

        <button type="submit">Envoyer le lien</button>

        <p>
            <a href="{{ route('login') }}">Retour à la connexion</a>
        </p>

    </form>

</main>

</body>
</html>