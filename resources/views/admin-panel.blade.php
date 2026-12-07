<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Panneau d'administration</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>
<header class="header">
    <h1>Panneau d'administration</h1>
    <p>Demandes d'inscription en attente</p>
</header>

<main class="admin-panel">
    <a class="back" href="{{ route('home') }}">Retour aux catégories</a>

    @if (session('status'))
        <p class="admin-message admin-message-success" role="status">{{ session('status') }}</p>
    @endif

    @if (session('error'))
        <p class="admin-message admin-message-error" role="alert">{{ session('error') }}</p>
    @endif

    @if ($errors->any())
        <div class="admin-message admin-message-error" role="alert">
            <ul>
                @foreach ($errors->getMessages() as $messages)
                    <li>{{ $messages[0] }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="admin-card" aria-labelledby="registration-requests-title">
        <div class="admin-card-header">
            <h2 id="registration-requests-title">Demandes d'inscription</h2>
            <p>Consultez les utilisateurs souhaitant devenir organisateur de tournois.</p>

            <nav class="admin-filters" aria-label="Filtrer par statut">
                @foreach ($statuts as $code)
                    <a class="admin-filter {{ $statut === $code ? 'is-active' : '' }}"
                       href="{{ route('admin.panel', ['status' => $code]) }}"
                       @if ($statut === $code) aria-current="page" @endif>
                        {{ __(str_replace('_', ' ', $code)) }}
                        @if ($code === \App\Models\OrganizerRequest::PENDING)
                            ({{ $enAttente }})
                        @endif
                    </a>
                @endforeach
            </nav>
        </div>

        @if ($demandes->isEmpty())
            <p class="admin-empty">Aucune demande à afficher pour ce statut.</p>
        @else
            <ul class="request-list">
                @foreach ($demandes as $demande)
                    <li class="request-row">
                        <div class="user-details">
                            <div class="user-name">{{ $demande->prenom }} {{ $demande->nom }}</div>
                            <div class="user-email">{{ $demande->email }}</div>
                            <div class="user-meta">
                                Pseudo : {{ $demande->nom_utilisateur }}
                                @if ($demande->numero_telephone)
                                    · Tél. : {{ $demande->numero_telephone }}
                                @endif
                                @if ($demande->date_creation)
                                    · Déposée le {{ $demande->date_creation->format('d/m/Y à H:i') }}
                                @endif
                            </div>

                            @if ($demande->statut !== \App\Models\OrganizerRequest::PENDING)
                                <div class="user-meta">
                                    {{ $demande->statut }}
                                    @if ($demande->date_traitement)
                                        le {{ $demande->date_traitement->format('d/m/Y à H:i') }}
                                    @endif
                                    @if ($demande->reviewer)
                                        par {{ $demande->reviewer->nom_utilisateur }}
                                    @endif
                                    @if ($demande->motif_refus)
                                        — motif : {{ $demande->motif_refus }}
                                    @endif
                                </div>
                            @endif
                        </div>

                        @if ($demande->statut === \App\Models\OrganizerRequest::PENDING)
                            <div class="request-actions" aria-label="Actions pour {{ $demande->prenom }} {{ $demande->nom }}">
                                <form method="POST" action="{{ route('admin.panel.approve', $demande->id) }}">
                                    @csrf
                                    <button type="submit" class="button-accept">Accepter</button>
                                </form>

                                {{-- Le motif est obligatoire côté serveur : il doit être saisi avant le refus. --}}
                                <details class="reject-details">
                                    <summary class="button-refuse">Refuser</summary>
                                    <form method="POST" action="{{ route('admin.panel.reject', $demande->id) }}" class="reject-form">
                                        @csrf
                                        <label for="reason-{{ $demande->id }}">Motif du refus</label>
                                        <textarea id="reason-{{ $demande->id }}" name="reason" rows="3" maxlength="500" required></textarea>
                                        <button type="submit" class="button-refuse">Confirmer le refus</button>
                                    </form>
                                </details>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    @if ($demandes->hasPages())
        <div class="admin-pagination">
            {{ $demandes->links() }}
        </div>
    @endif
</main>

<footer class="footer">
    <p>© {{ date('Y') }} - Sport &amp; Tournois</p>
</footer>
</body>
</html>
