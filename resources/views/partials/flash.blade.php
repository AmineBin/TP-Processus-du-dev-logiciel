{{--
    Messages flash unifiés. Avant, trois clés de session et cinq classes CSS
    coexistaient : un succès ne se présentait pas de la même façon selon la page.
    'status' reste accepté par compatibilité avec d'anciens appels.
--}}
@php($succes = session('success') ?? session('status'))

@if ($succes)
    <p class="alert alert-success" role="status">{{ $succes }}</p>
@endif

@if (session('error'))
    <p class="alert alert-error" role="alert">{{ session('error') }}</p>
@endif

@if ($errors->any())
    <div class="alert alert-error" role="alert">
        @if ($errors->count() > 1)
            <strong>Quelques informations sont à corriger.</strong>
        @endif
        <ul class="alert-list">
            @foreach ($errors->getMessages() as $champ => $messages)
                <li>
                    @if (is_string($champ) && ! is_numeric($champ))
                        <a href="#{{ $champ }}">{{ $messages[0] }}</a>
                    @else
                        {{ $messages[0] }}
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
@endif
