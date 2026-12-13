{{--
    Navigation unique, affichée sur toutes les pages d'un compte connecté.
    Les entrées réservées à un rôle ne sont rendues que pour ce rôle :
    le contrôle d'accès reste assuré par les middlewares, pas par l'affichage.
--}}
@php($utilisateur = auth()->user())

<nav class="nav" aria-label="Navigation principale">
    <div class="nav-inner">
        <a class="nav-brand" href="{{ route('home') }}">Sport &amp; Tournois</a>

        <ul class="nav-links">
            <li>
                <a href="{{ route('home') }}" @if (request()->routeIs('home')) class="is-active" aria-current="page" @endif>Accueil</a>
            </li>
            <li>
                <a href="{{ route('sport') }}" @if (request()->routeIs('sport')) class="is-active" aria-current="page" @endif>Tournois</a>
            </li>
            <li>
                <a href="{{ route('leaderboard') }}" @if (request()->routeIs('leaderboard')) class="is-active" aria-current="page" @endif>Classement</a>
            </li>

            @if ($utilisateur->isOrganizer())
                <li>
                    <a href="{{ route('tournaments.create') }}" @if (request()->routeIs('tournaments.create')) class="is-active" aria-current="page" @endif>Créer un tournoi</a>
                </li>
                <li>
                    <a href="{{ route('organizer.registrations') }}" @if (request()->routeIs('organizer.registrations')) class="is-active" aria-current="page" @endif>Valider les inscriptions</a>
                </li>
            @endif

            @if ($utilisateur->isAdmin())
                <li>
                    <a href="{{ route('admin.panel') }}" @if (request()->routeIs('admin.panel')) class="is-active" aria-current="page" @endif>Valider les organisateurs</a>
                </li>
            @endif
        </ul>

        <div class="nav-account">
            <a class="nav-profile" href="{{ route('profil') }}" @if (request()->routeIs('profil')) aria-current="page" @endif>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <circle cx="12" cy="8" r="4"></circle>
                    <path d="M5 21v-2a7 7 0 0 1 14 0v2"></path>
                </svg>
                <span>{{ $utilisateur->nom_utilisateur }}</span>
                <span class="role-badge">{{ $utilisateur->isAdmin() ? 'Admin' : ($utilisateur->isOrganizer() ? 'Organisateur' : 'Joueur') }}</span>
            </a>

            <form class="nav-logout" method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-ghost">Déconnexion</button>
            </form>
        </div>
    </div>
</nav>
