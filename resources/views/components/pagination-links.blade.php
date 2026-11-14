@if ($paginator->hasPages())
    <nav aria-label="{{ $label ?? 'Paginación' }}">
        <ul class="pagination mb-0">
            <li class="page-item {{ $paginator->onFirstPage() ? 'disabled' : '' }}">
                @if ($paginator->onFirstPage())
                    <span class="page-link" aria-disabled="true">Anterior</span>
                @else
                    <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">Anterior</a>
                @endif
            </li>

            <li class="page-item disabled d-sm-none">
                <span class="page-link text-nowrap">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
            </li>

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="page-item disabled d-none d-sm-block"><span class="page-link" aria-hidden="true">{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li class="page-item d-none d-sm-block {{ $page === $paginator->currentPage() ? 'active' : '' }}">
                            @if ($page === $paginator->currentPage())
                                <span class="page-link" aria-current="page" aria-label="Página {{ $page }}">{{ $page }}</span>
                            @else
                                <a class="page-link" href="{{ $url }}" aria-label="Ir a la página {{ $page }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            <li class="page-item {{ $paginator->hasMorePages() ? '' : 'disabled' }}">
                @if ($paginator->hasMorePages())
                    <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">Siguiente</a>
                @else
                    <span class="page-link" aria-disabled="true">Siguiente</span>
                @endif
            </li>
        </ul>
    </nav>
@endif
