<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Tournois')</title>

    {{-- tokens.css d'abord : il définit les variables que les autres feuilles consomment. --}}
    <link rel="stylesheet" href="{{ asset('css/tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    @stack('styles')
</head>
<body class="@yield('body-class') @auth role-{{ strtolower(auth()->user()->role?->code ?? '') }} @endauth">
<a class="skip-link" href="#contenu">Aller au contenu</a>

@includeWhen(auth()->check(), 'partials.nav')

<header class="header">
    <h1>@yield('heading', 'Tournois')</h1>
    @hasSection('subheading')
        <p>@yield('subheading')</p>
    @endif
</header>

<main id="contenu" class="@yield('main-class', 'container')">
    @include('partials.flash')
    @yield('content')
</main>

<footer class="footer">
    <p>© {{ date('Y') }} - Sport &amp; Tournois</p>
</footer>
@stack('scripts')
</body>
</html>
