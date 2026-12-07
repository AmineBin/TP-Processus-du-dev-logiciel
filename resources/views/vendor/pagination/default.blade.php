{{--
    Pagination maison : la vue livrée par Laravel émet des classes Tailwind,
    absentes des pages qui chargent style.css. Celle-ci n'utilise que nos tokens.
--}}
@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Pagination">
        <p class="pagination-count" aria-live="polite">
            {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} sur {{ $paginator->total() }}
        </p>

        <ul class="pagination-list">
            @if ($paginator->onFirstPage())
                <li><span class="pagination-link is-disabled" aria-disabled="true">Précédent</span></li>
            @else
                <li><a class="pagination-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">Précédent</a></li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="pagination-ellipsis" aria-hidden="true">{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li><span class="pagination-link is-current" aria-current="page">{{ $page }}</span></li>
                        @else
                            <li><a class="pagination-link" href="{{ $url }}" aria-label="Page {{ $page }}">{{ $page }}</a></li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li><a class="pagination-link" href="{{ $paginator->nextPageUrl() }}" rel="next">Suivant</a></li>
            @else
                <li><span class="pagination-link is-disabled" aria-disabled="true">Suivant</span></li>
            @endif
        </ul>
    </nav>
@endif
