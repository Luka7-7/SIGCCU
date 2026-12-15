<x-layout.main title="Congresos disponibles · SIGCCU">
  <div class="container-xl py-4">
    <div class="page-header mb-4">
      <div class="page-pretitle">{{ $usuario->carrera?->nombre_carrera ?? 'Carrera no especificada' }}</div>
      <h1 class="page-title">Explorar Congresos</h1>
    </div>

    @if (session('status'))
      <div class="alert alert-success" role="alert">{{ session('status') }}</div>
    @endif

    @error('congreso')
      <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    <div class="row row-cards">
      @forelse ($congresos as $congreso)
        @php
          $inscripcionesAbiertas = now()->between($congreso->registro_abre, $congreso->registro_cierre);
        @endphp
        <div class="col-12">
          <article class="card d-flex flex-column overflow-hidden">
            <div class="row row-0 flex-fill">
              {{-- Columna izquierda: Imagen / Logo del congreso --}}
              <div class="col-md-3 bg-body-tertiary d-flex align-items-center justify-content-center" style="min-height: 200px;">
                @if (!empty($congreso->logo_url))
                  <img
                    src="{{ $congreso->logo_url }}"
                    class="w-100 h-100 object-cover"
                    alt="Logo de {{ $congreso->nombre }}"
                  />
                @else
                  <div class="text-center p-4 text-secondary">
                    <i class="ti ti-calendar-event mb-2" style="font-size: 2.5rem;" aria-hidden="true"></i>
                    <div class="fw-bold">{{ $congreso->siglas }}</div>
                  </div>
                @endif
              </div>

              {{-- Columna derecha: Contenido y acciones --}}
              <div class="col">
                <div class="card-body h-100 d-flex flex-column">
                  {{-- Encabezado: Título, edición y estado --}}
                  <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                    <div>
                      <h2 class="card-title h2 mb-1">{{ $congreso->nombre }} · {{ $congreso->siglas }}</h2>
                      <div class="text-secondary small">
                        Edición {{ $congreso->edicion }} ·
                        {{ $congreso->fecha_inicio->format('d/m/Y') }}–{{ $congreso->fecha_fin->format('d/m/Y') }}
                      </div>
                    </div>

                    @if ($congreso->usuario_inscrito)
                      <span class="badge bg-green-lt">Ya estás inscrito</span>
                    @elseif (! $inscripcionesAbiertas)
                      <span class="badge bg-secondary-lt">
                        {{ now()->lt($congreso->registro_abre) ? 'Inscripción próximamente' : 'Inscripción cerrada' }}
                      </span>
                    @endif
                  </div>

                  {{-- Descripción y detalles --}}
                  <p class="text-secondary mb-2">{{ $congreso->descripcion }}</p>
                  <div class="small mb-1">
                    <strong>Eje temático:</strong> {{ $congreso->eje_tematico }}
                  </div>
                  <div class="text-secondary small">
                    Inscripción del {{ $congreso->registro_abre->format('d/m/Y H:i') }}
                    al {{ $congreso->registro_cierre->format('d/m/Y H:i') }}
                  </div>

                  {{-- Actividades seleccionadas (si está inscrito) --}}
                  @if ($congreso->usuario_inscrito)
                    <div class="mt-3 pt-3 border-top">
                      <h3 class="h4 mb-2">Actividades seleccionadas</h3>
                      @if ($congreso->conferenciasTalleres->isNotEmpty())
                        <ul class="mb-0 ps-3 small">
                          @foreach ($congreso->conferenciasTalleres as $actividad)
                            <li class="mb-1">
                              <strong>{{ ucfirst($actividad->tipo) }}:</strong> {{ $actividad->nombre ?: $actividad->descripcion }}
                              @if ($actividad->nombre)
                                <span>— {{ $actividad->descripcion }}</span>
                              @endif
                              <span class="text-secondary">
                                · {{ $actividad->fecha->format('d/m/Y') }}
                                · {{ substr($actividad->hora_inicio, 0, 5) }}–{{ substr($actividad->hora_fin, 0, 5) }}
                                · {{ $actividad->ubicacion }}
                              </span>
                            </li>
                          @endforeach
                        </ul>
                      @else
                        <p class="text-secondary small mb-0">No seleccionaste actividades para este congreso.</p>
                      @endif
                    </div>
                  @endif

                  {{-- Pie de tarjeta: Botones de acción alineados abajo --}}
                  <div class="d-flex flex-wrap align-items-center gap-2 pt-4 mt-auto">
                    @if ($congreso->usuario_inscrito)
                      @if ($usuario->rol === 'docente')
                        @if ($congreso->postulacion_staff)
                          <span class="badge bg-azure-lt">Postulación como organizador enviada</span>
                        @else
                          <form method="POST" action="{{ route('congresos.postulacion-staff.store', $congreso) }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-primary">Postularme como organizador</button>
                          </form>
                        @endif
                        <a class="btn btn-outline-primary" href="{{ route('congresos.activities', $congreso) }}">
                          Enviar propuesta de conferencia o taller
                        </a>
                      @endif

                      @if ($congreso->puede_descargar_constancia)
                        <a class="btn btn-outline-success" href="{{ route('congresos.constancia', $congreso) }}">
                          Descargar constancia PDF
                        </a>
                      @elseif ($congreso->puede_completar_satisfaccion && ! $congreso->satisfaccion_completada)
                        <a class="btn btn-primary" href="{{ route('congresos.satisfaccion', $congreso) }}">
                          Completar satisfacción
                        </a>
                      @endif
                    @elseif ($inscripcionesAbiertas)
                      <a class="btn btn-primary" href="{{ route('congresos.activities', $congreso) }}">
                        Seleccionar actividades
                      </a>
                    @endif
                  </div>
                </div>
              </div>
            </div>
          </article>
        </div>
      @empty
        <div class="col-12">
          <x-empty-state />
        </div>
      @endforelse
    </div>
  </div>
</x-layout.main>