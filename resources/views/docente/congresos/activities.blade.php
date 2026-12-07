<x-layout.main title="Conferencias y talleres · SIGCCU">
    <div class="container-xl py-4">
        <div class="page-header mb-4">
            <div class="row g-3 align-items-center">
                <nav aria-label="Ruta de navegación" class="mb-3">
                <ol class="breadcrumb breadcrumb-arrows">
                    <li class="breadcrumb-item"><a href="{{ route('docente.dashboard') }}">Portal docente</a></li>
                    <li class="breadcrumb-item">{{ $congreso->nombre }}</li>
                    <li class="breadcrumb-item active" aria-current="page">Actividades</li>
                </ol>
            </nav>
                <div class="col">
                    <div class="page-pretitle">Gestionar actividades</div>
                    <h1 class="page-title">{{ $congreso->nombre }}</h1>
                </div>
                <div class="col-auto ms-auto d-print-none">
                    <div class="btn-list">
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createActivityModal">
                            <i class="ti ti-plus" aria-hidden="true"></i><span class="d-none d-sm-inline ms-2">Agregar actividad</span>
                        </button>
                        <a class="btn btn-outline-success" href="{{ route('docente.congresos.bitacora', $congreso) }}" aria-label="Descargar bitácora de asistencias en Excel">
                            <i class="ti ti-download" aria-hidden="true"></i><span class="d-none d-sm-inline ms-2">Descargar bitácora</span>
                        </a>
                        @if ($esOrganizador)
                            <a class="btn btn-outline-primary" href="{{ route('docente.congresos.asistencia-lista', $congreso) }}" target="_blank" rel="noopener">
                                Imprimir lista de asistentes
                            </a>
                        @endif
                        @if ($esCreador)
                            <a class="btn btn-outline-secondary" href="{{ route('docente.congresos.organizers', $congreso) }}">
                                Equipo organizador
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif

        @if ($esCreador)
            <section class="card mb-4" aria-labelledby="propuestas-pendientes-title">
                <div class="card-header">
                    <h2 class="card-title mb-0" id="propuestas-pendientes-title">Propuestas de actividades</h2>
                </div>
                <div class="list-group list-group-flush">
                    @forelse ($propuestasRevision as $propuesta)
                        <article class="list-group-item">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                                <div>
                                    <h3 class="h4 mb-1">{{ $propuesta->titulo ?? 'Propuesta #'.$propuesta->id }}</h3>
                                    <p class="text-secondary mb-2">
                                        {{ ucfirst($propuesta->tipo_actividad ?? 'actividad') }}
                                        · {{ $propuesta->usuario?->nombre_completo ?? 'Docente' }}
                                        · Estado: {{ $propuesta->resumen_estado }}
                                    </p>
                                    <a href="{{ asset('storage/'.$propuesta->resumen_url) }}" target="_blank" rel="noopener">
                                        Ver resumen PDF
                                    </a>
                                    @if ($propuesta->extenso_url)
                                        <span class="mx-1">·</span>
                                        <a href="{{ asset('storage/'.$propuesta->extenso_url) }}" target="_blank" rel="noopener">
                                            Ver documento extenso
                                        </a>
                                    @endif
                                </div>
                                @if (in_array($propuesta->resumen_estado, ['Enviado', 'En revision'], true))
                                    <div class="d-flex flex-wrap gap-2">
                                        @foreach (['Aceptado' => 'Aceptar', 'Rechazado' => 'Rechazar'] as $decision => $etiqueta)
                                            <form method="POST" action="{{ route('docente.congresos.propuestas.review', [$congreso, $propuesta]) }}">
                                                @csrf
                                                <input type="hidden" name="decision" value="{{ $decision }}">
                                                <button type="submit" class="btn {{ $decision === 'Aceptado' ? 'btn-success' : 'btn-outline-danger' }}">
                                                    {{ $etiqueta }}
                                                </button>
                                            </form>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </article>
                    @empty
                        <p class="list-group-item text-secondary mb-0">No hay propuestas enviadas para este congreso.</p>
                    @endforelse
                </div>
            </section>
        @endif

        <section class="mb-3" id="actividades" aria-labelledby="activities-title">
            <h2 class="h3 mb-3" id="activities-title">Actividades habilitadas</h2>
            <div class="card mb-3"><div class="card-body">
                <x-activities.filters :action="route('docente.congresos.activities', $congreso)" :busqueda="$busqueda" :tipo="$tipo" />
            </div></div>
            <x-activities.list :actividades="$actividades" :filtrado="$busqueda !== '' || $tipo !== ''" />
        </section>

        <x-pagination :paginator="$actividades" label="Paginación de actividades" />

    </div>
    <x-modals.create-activity
        :congreso="$congreso"
        :propuestas="$propuestas"
        :puede-crear-sin-propuesta="$puedeCrearSinPropuesta"
    />
</x-layout.main>
