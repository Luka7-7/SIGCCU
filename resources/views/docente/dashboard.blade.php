@php
    $activeTab = request()->query('tab') === 'propuestas' || request()->has('page')
        ? 'propuestas'
        : 'congresos';
@endphp

<x-layout.main title="Portal docente · SIGCCU">
    <div class="container-xl py-4">
        <div class="page-header mb-4">
            <div class="page-pretitle">Docente</div>
            <div class="row align-items-center">
                <div class="col"><h1 class="page-title">Mis congresos y propuestas</h1></div>
                <div class="col-auto">
                    <a class="btn btn-primary" href="{{ route('docente.congresos.create') }}">
                        <i class="ti ti-plus me-2" aria-hidden="true"></i>Crear congreso
                    </a>
                </div>
            </div>
        </div>

        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif

        {{-- Contenedor principal tipo Card de Tabler --}}
        <div class="card">
            <div class="card-header">
                <ul class="nav nav-tabs card-header-tabs" data-bs-toggle="tabs" id="docenteDashboardTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <a
                            href="#pane-congresos"
                            class="nav-link {{ $activeTab === 'congresos' ? 'active' : '' }}"
                            id="tab-congresos"
                            data-bs-toggle="tab"
                            role="tab"
                            aria-controls="pane-congresos"
                            aria-selected="{{ $activeTab === 'congresos' ? 'true' : 'false' }}"
                        >
                            <i class="ti ti-calendar-event me-2" aria-hidden="true"></i>
                            Congresos que organizas
                            <span class="badge bg-azure-lt ms-2">{{ $congresos->count() }}</span>
                        </a>
                    </li>
                    <li class="nav-item" role="presentation">
                        <a
                            href="#pane-propuestas"
                            class="nav-link {{ $activeTab === 'propuestas' ? 'active' : '' }}"
                            id="tab-propuestas"
                            data-bs-toggle="tab"
                            role="tab"
                            aria-controls="pane-propuestas"
                            aria-selected="{{ $activeTab === 'propuestas' ? 'true' : 'false' }}"
                        >
                            <i class="ti ti-file-text me-2" aria-hidden="true"></i>
                            Mis propuestas
                            <span class="badge bg-azure-lt ms-2">{{ $propuestas->total() }}</span>
                        </a>
                    </li>
                </ul>
            </div>

            <div class="card-body">
                <div class="tab-content" id="docenteDashboardTabsContent">
                    {{-- Pestaña 1: Congresos --}}
                    <div
                        class="tab-pane fade {{ $activeTab === 'congresos' ? 'show active' : '' }}"
                        id="pane-congresos"
                        role="tabpanel"
                        aria-labelledby="tab-congresos"
                    >
                        <div class="row row-cards">
                            @forelse ($congresos as $congreso)
                                <div class="col-12 col-md-6">
                                    <article class="card h-100">
                                        <div class="card-body d-flex flex-column justify-content-between">
                                            <div>
                                                <h2 class="h3 mb-1">{{ $congreso->nombre }}</h2>
                                                <p class="text-secondary mb-3">{{ $congreso->siglas }} · {{ $congreso->fecha_inicio->format('d/m/Y') }}</p>
                                            </div>
                                            <div class="d-flex flex-wrap gap-2">
                                                @if ((int) $congreso->creador_id === (int) auth()->id())
                                                    <a class="btn btn-outline-primary" href="{{ route('docente.congresos.organizers', $congreso) }}">
                                                        <i class="ti ti-users-group me-2" aria-hidden="true"></i>Equipo organizador
                                                    </a>
                                                @endif
                                                <a class="btn btn-outline-primary" href="{{ route('docente.congresos.activities', $congreso) }}">
                                                    <i class="ti ti-list-details me-2" aria-hidden="true"></i>Gestionar actividades
                                                </a>
                                            </div>
                                        </div>
                                    </article>
                                </div>
                            @empty
                                <div class="col-12">
                                    <div class="empty">
                                        <div class="empty-icon">
                                            <i class="ti ti-calendar-event text-primary" aria-hidden="true"></i>
                                        </div>
                                        <p class="empty-title">Aún no organizas congresos.</p>
                                        <p class="empty-subtitle text-secondary">Crea un congreso para configurar su equipo organizador y sus actividades.</p>
                                        <div class="empty-action">
                                            <a class="btn btn-primary" href="{{ route('docente.congresos.create') }}">
                                                <i class="ti ti-plus me-2" aria-hidden="true"></i>Crear congreso
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @endforelse
                        </div>
                    </div>

                    {{-- Pestaña 2: Propuestas --}}
                    <div
                        class="tab-pane fade {{ $activeTab === 'propuestas' ? 'show active' : '' }}"
                        id="pane-propuestas"
                        role="tabpanel"
                        aria-labelledby="tab-propuestas"
                    >
                        <div class="row row-cards">
                            @forelse ($propuestas as $propuesta)
                                <div class="col-12">
                                    <article class="card">
                                        <div class="card-body">
                                            <div class="d-flex flex-wrap justify-content-between gap-2">
                                                <div>
                                                    <h2 class="h3 mb-0">Propuesta #{{ $propuesta->id }}</h2>
                                                    @if ($propuesta->titulo)
                                                        <p class="text-secondary mb-0 mt-1">{{ $propuesta->titulo }}</p>
                                                    @endif
                                                </div>
                                                <span class="badge bg-azure-lt align-self-start">{{ $propuesta->resumen_estado }}</span>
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
                                    <div class="empty">
                                        <div class="empty-icon">
                                            <i class="ti ti-file-text text-primary" aria-hidden="true"></i>
                                        </div>
                                        <p class="empty-title">No tienes propuestas registradas.</p>
                                        <p class="empty-subtitle text-secondary">Las propuestas asociadas a tu cuenta aparecerán aquí.</p>
                                    </div>
                                </div>
                            @endforelse
                        </div>

                        <div class="mt-3">
                            <x-pagination :paginator="$propuestas" label="Paginación de mis propuestas" />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layout.main>