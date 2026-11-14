@props(['paginator', 'label' => 'Paginación', 'showSummary' => true])

@if ($paginator->total() > 0)
    <div {{ $attributes->class(['d-flex flex-column flex-sm-row align-items-center justify-content-between gap-3 my-3']) }}>
        @if ($showSummary)
            <p class="text-secondary small mb-0">
                Mostrando <strong>{{ $paginator->firstItem() }}</strong>–<strong>{{ $paginator->lastItem() }}</strong>
                de <strong>{{ $paginator->total() }}</strong> registros
            </p>
        @endif
        {{ $paginator->onEachSide(1)->links('components.pagination-links', ['label' => $label]) }}
    </div>
@endif
