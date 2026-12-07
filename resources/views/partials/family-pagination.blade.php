@if ($pages->hasPages())
    <nav aria-label="Paginación">
        @if ($pages->previousPageUrl())
            <a class="button button-secondary" href="{{ $pages->previousPageUrl() }}" rel="prev">Anterior</a>
        @endif
        @if ($pages->nextPageUrl())
            <a class="button button-secondary" href="{{ $pages->nextPageUrl() }}" rel="next">Siguiente</a>
        @endif
    </nav>
@endif
