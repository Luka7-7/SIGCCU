<x-layout.main title="Mis propuestas · SIGCCU">
    <div class="container-xl py-4">
        <div class="page-header mb-4">
            <div class="page-pretitle">Docente</div>
            <h1 class="page-title">Mis propuestas</h1>
        </div>

        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif

        <div class="row row-cards">
            @forelse ($propuestas as $propuesta)
                <div class="col-12">
                    <article class="card">
                        <div class="card-body">
                            <div class="d-flex flex-wrap justify-content-between gap-2">
                                <h2 class="h3 mb-0">Propuesta #{{ $propuesta->id }}</h2>
                                <span class="badge bg-azure-lt">{{ $propuesta->resumen_estado }}</span>
                            </div>

                            @if ($propuesta->extenso_url)
                                <p class="text-secondary mt-3 mb-0">Propuesta extensa registrada.</p>
                            @endif

                            @if ($propuesta->comentarios->isNotEmpty())
                                <div class="mt-3">
                                    <h3 class="h4">Comentarios</h3>
                                    <ul class="mb-0">
                                        @foreach ($propuesta->comentarios as $comentario)
                                            <li>{{ $comentario->Comentario }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12">
                    <div class="card">
                        <div class="empty">
                            <p class="empty-title">No tienes propuestas registradas.</p>
                            <p class="empty-subtitle text-secondary">Las propuestas asociadas a tu cuenta aparecerán aquí.</p>
                        </div>
                    </div>
                </div>
            @endforelse
        </div>

        <x-pagination :paginator="$propuestas" label="Paginación de mis propuestas" />
    </div>
</x-layout.main>
