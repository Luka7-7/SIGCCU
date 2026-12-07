<x-layout.main title="Congresos disponibles · SIGCCU">
  <div class="container-xl py-4">

    <div class="col">
      <div class="page-pretitle">{{ $usuario->carrera?->nombre_carrera ?? 'no especificada' }}</div>
      <h1 class="page-title">Explorar Congresos</h1>
    </div>

    @if (session('status'))
      <div class="alert alert-success" role="alert">{{ session('status') }}</div>
    @endif

    @error('congreso')
      <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    @forelse ($congresos as $congreso)
      @php
        $inscripcionesAbiertas = now()->between($congreso->registro_abre, $congreso->registro_cierre);
      @endphp
      <article class="card mb-3">
        <div class="card-body">
          <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
              <h2 class="h2 mb-1">{{ $congreso->nombre }} · {{ $congreso->siglas }}</h2>
              <p class="text-secondary mb-2">
                Edición {{ $congreso->edicion }} ·
                {{ $congreso->fecha_inicio->format('d/m/Y') }}–{{ $congreso->fecha_fin->format('d/m/Y') }}
              </p>
              <p class="mb-2">{{ $congreso->descripcion }}</p>
              <p class="mb-0"><strong>Eje temático:</strong> {{ $congreso->eje_tematico }}</p>
              <p class="text-secondary mb-0">
                Inscripción del {{ $congreso->registro_abre->format('d/m/Y H:i') }}
                al {{ $congreso->registro_cierre->format('d/m/Y H:i') }}
              </p>
            </div>

            <div class="d-flex flex-wrap gap-2">
              @if ($congreso->usuario_inscrito)
                <span class="badge bg-green-lt">Ya estás inscrito</span>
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
              @else
                <span class="badge bg-secondary-lt">
                  {{ now()->lt($congreso->registro_abre) ? 'Inscripción próximamente' : 'Inscripción cerrada' }}
                </span>
              @endif

            </div>
          </div>
          @if ($congreso->usuario_inscrito)
            <div class="mt-4">
              <h3 class="h3">Actividades seleccionadas</h3>
              @if ($congreso->conferenciasTalleres->isNotEmpty())
                <ul class="mb-0">
                  @foreach ($congreso->conferenciasTalleres as $actividad)
                    <li>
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
                <p class="text-secondary mb-0">No seleccionaste actividades para este congreso.</p>
              @endif
            </div>
          @endif

        </div>
      </article>
    @empty
      <x-empty-state />
    @endforelse
  </div>
</x-layout.main>
