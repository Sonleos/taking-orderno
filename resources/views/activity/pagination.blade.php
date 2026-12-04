@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Paginación de la bitácora">
        <p class="pagination__summary">
            Mostrando {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}
            de {{ $paginator->total() }} registros
        </p>

        <div class="pagination__links">
            @if ($paginator->onFirstPage())
                <span class="pagination__item is-disabled" aria-disabled="true">Anterior</span>
            @else
                <a class="pagination__item" href="{{ $paginator->previousPageUrl() }}" rel="prev">Anterior</a>
            @endif

            @foreach ($paginator->getUrlRange(
                max(1, $paginator->currentPage() - 2),
                min($paginator->lastPage(), $paginator->currentPage() + 2),
            ) as $page => $url)
                @if ($page === $paginator->currentPage())
                    <span class="pagination__item is-current" aria-current="page">{{ $page }}</span>
                @else
                    <a class="pagination__item" href="{{ $url }}">{{ $page }}</a>
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a class="pagination__item" href="{{ $paginator->nextPageUrl() }}" rel="next">Siguiente</a>
            @else
                <span class="pagination__item is-disabled" aria-disabled="true">Siguiente</span>
            @endif
        </div>
    </nav>
@endif
