<x-layout.main title="Portal docente · SIGCCU">
  <div class="container-xl py-4">
        <!-- HEADER DE PÁGINA -->
        <div class="row g-2 align-items-center">
          
            <div class="col">
                <div class="page-pretitle">Docente</div>
                <h1 class="page-title">Mis Congresos</h1>
            </div>

            <div class="col-auto ms-auto d-print-none">

                <div class="btn-list">
                    {{-- Botón Solicitar nuevo (Desktop) --}}
                    <button type="button" class="btn btn-primary d-none d-sm-inline-block" data-bs-toggle="modal" data-bs-target="#requestCongressModal">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="icon">
                            <path d="M12 5l0 14"></path>
                            <path d="M5 12l14 0"></path>
                        </svg>
                        Solicitar nuevo
                    </button>

                    {{-- Botón Solicitar nuevo (Mobile) --}}
                    <button type="button" class="btn btn-primary d-sm-none btn-icon" data-bs-toggle="modal" data-bs-target="#requestCongressModal" aria-label="Solicitar nuevo congreso">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="icon">
                            <path d="M12 5l0 14"></path>
                            <path d="M5 12l14 0"></path>
                        </svg>
                    </button>
                </div>
            </div>
        </div>


    @if (session('status'))
      <div class="alert alert-success" role="alert">{{ session('status') }}</div>
    @endif

    <div class="row row-cards mt-3 mb-4" id="mis-congresos">
      @forelse ($congresos as $congreso)
        <div class="col-12 col-md-6 col-xl-4">
          <x-congress-card :congreso="$congreso">
                  <div class="mb-3"><h4 class="subheader mb-2">Programas participantes</h4>{{ $congreso->programas->pluck('programa')->join(', ') }}</div>
                  <div class="mb-3"><h4 class="subheader mb-2">Estado de revisión</h4>
                  @if ($congreso->dictamen === null)
                    Pendiente de revisión
                  @else
                    {{ ucfirst($congreso->dictamen) }}
                  @endif
                </div>
                  <div class="mb-3"><h4 class="subheader mb-2">Propuesta académica</h4>{{ $congreso->propuestas->first()?->resumen_estado ?? 'Sin propuesta' }}</div>
                  <div class="mb-3"><h4 class="subheader mb-2">Devolución del evaluador</h4>
                  @forelse ($congreso->propuestas->flatMap->comentarios as $comentario)
                    <p class="mb-1">{{ $comentario->Comentario }}</p>
                  @empty
                    <span class="text-secondary">Sin comentarios</span>
                  @endforelse
                </div>
                  <div class="mb-3"><h4 class="subheader mb-2">Propuesta extensa</h4>
                  @forelse ($congreso->propuestas as $propuesta)
                    @if ($propuesta->extenso_url)
                      <p>
                        <a href="{{ route('docente.propuestas.extenso', $propuesta) }}" target="_blank" rel="noopener">
                          Leer propuesta extensa (PDF)
                        </a>
                      </p>
                    @endif

                    @if (! $propuesta->extenso_url && $propuesta->resumen_estado === 'Aceptado')
                      <form
                        method="POST"
                        action="{{ route('docente.propuestas.extenso.store', $propuesta) }}"
                        enctype="multipart/form-data"
                        class="mb-3"
                      >
                        @csrf
                        <label for="extenso-pdf-{{ $propuesta->id }}" class="form-label">Subir PDF extenso</label>
                        <input
                          id="extenso-pdf-{{ $propuesta->id }}"
                          name="extenso_pdf"
                          type="file"
                          accept=".pdf,application/pdf"
                          class="form-control"
                          required
                        >
                        <div class="form-hint">PDF de hasta 10 MB.</div>
                        @error('extenso_pdf')
                          <div class="text-danger mt-1" role="alert">{{ $message }}</div>
                        @enderror
                        <button type="submit" class="btn btn-primary btn-sm mt-2">Enviar propuesta extensa</button>
                      </form>
                    @elseif ($propuesta->extenso_url && $propuesta->resumen_estado === 'Aceptado')
                      <span class="badge bg-green-lt">Propuesta extensa aceptada. No se permiten cambios.</span>
                    @elseif ($propuesta->extenso_url && $propuesta->resumen_estado === 'A corregir')
                      <form
                        method="POST"
                        action="{{ route('docente.propuestas.extenso.store', $propuesta) }}"
                        enctype="multipart/form-data"
                        class="mb-3"
                      >
                        @csrf
                        <label for="extenso-pdf-{{ $propuesta->id }}" class="form-label">Corregir PDF extenso</label>
                        <input
                          id="extenso-pdf-{{ $propuesta->id }}"
                          name="extenso_pdf"
                          type="file"
                          accept=".pdf,application/pdf"
                          class="form-control"
                          required
                        >
                        <div class="form-hint">PDF de hasta 10 MB.</div>
                        @error('extenso_pdf')
                          <div class="text-danger mt-1" role="alert">{{ $message }}</div>
                        @enderror
                        <button type="submit" class="btn btn-primary btn-sm mt-2">Enviar corrección</button>
                      </form>
                    @elseif ($propuesta->extenso_url)
                      <span class="text-secondary">Propuesta extensa en revisión; no se puede modificar.</span>
                    @else
                      <span class="text-secondary">Disponible cuando el resumen sea aceptado.</span>
                    @endif
                  @empty
                    <span class="text-secondary">Sin propuesta</span>
                  @endforelse
                </div>
                  <div class="mb-3"><h4 class="subheader mb-2">Staff organizador</h4>
                  @forelse ($congreso->inscripciones as $inscripcion)
                    <div class="mb-2">
                      <strong>{{ $inscripcion->usuario?->nombre_completo ?? 'Usuario eliminado' }}</strong>
                      @if ($inscripcion->aceptado)
                        <span class="badge bg-green-lt">Aceptado</span>
                      @else
                        <span class="badge bg-yellow-lt">Pendiente</span>
                        <form
                          method="POST"
                          action="{{ route('docente.congresos.organizador.accept', [$congreso, $inscripcion->usuario]) }}"
                          class="mt-1"
                        >
                          @csrf
                          @method('PATCH')
                          <button type="submit" class="btn btn-primary btn-sm">Aceptar postulación</button>
                        </form>
                      @endif
                    </div>
                  @empty
                    <span class="text-secondary">Sin postulaciones</span>
                  @endforelse
                </div>
          </x-congress-card>
        </div>
      @empty
        <div class="col-12"><div class="card"><div class="empty">
          <p class="empty-title">Aún no has enviado solicitudes.</p>
          <p class="empty-subtitle text-secondary">Solicita tu primer congreso para consultar su seguimiento aquí.</p>
          <div class="empty-action"><button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#requestCongressModal">Solicitar nuevo</button></div>
        </div></div></div>
      @endforelse
    </div>

    <x-pagination :paginator="$congresos" label="Paginación de mis congresos" />

    @php
      $historialEvaluaciones = $evaluaciones->filter(
        fn ($evaluacion) => $evaluacion->extenso_url && $evaluacion->resumen_estado === 'Aceptado'
      );
      $evaluacionesActivas = $evaluaciones->reject(
        fn ($evaluacion) => $evaluacion->extenso_url && $evaluacion->resumen_estado === 'Aceptado'
      );
    @endphp

    @if ($evaluacionesActivas->isNotEmpty())
      <div class="card mb-4">
        <div class="card-header">
          <h2 class="card-title">Solicitudes de evaluación</h2>
        </div>
        <div class="list-group list-group-flush">
          @foreach ($evaluacionesActivas as $evaluacion)
            <div class="list-group-item">
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                  <h3 class="h3 mb-1">{{ $evaluacion->congreso?->nombre ?? 'Congreso' }}</h3>
                  <p class="text-secondary mb-1">
                    Propuesta de {{ $evaluacion->usuario?->nombre_completo ?? 'Usuario eliminado' }}
                  </p>
                  <span class="badge {{ $evaluacion->evaluador_aceptado ? 'bg-green-lt' : 'bg-yellow-lt' }}">
                    {{ $evaluacion->evaluador_aceptado ? 'Asignación aceptada' : 'Pendiente de aceptación' }}
                  </span>
                  @if ($evaluacion->evaluador_aceptado)
                    <span class="badge bg-azure-lt">{{ $evaluacion->resumen_estado }}</span>
                  @endif
                </div>
                @unless ($evaluacion->evaluador_aceptado)
                  <form method="POST" action="{{ route('docente.propuestas.accept', $evaluacion) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-primary">Aceptar evaluación</button>
                  </form>
                @endunless
              </div>
              @if ($evaluacion->evaluador_aceptado)
                <div class="mt-3">
                  <a
                    class="btn btn-outline-primary"
                    href="{{ route('docente.propuestas.pdf', $evaluacion) }}"
                    target="_blank"
                    rel="noopener"
                  >Leer resumen (PDF)</a>
                  @if ($evaluacion->extenso_url)
                    <a
                      class="btn btn-outline-primary ms-2"
                      href="{{ route('docente.propuestas.extenso', $evaluacion) }}"
                      target="_blank"
                      rel="noopener"
                    >Leer propuesta extensa (PDF)</a>
                  @endif
                </div>

                @if ($evaluacion->comentarios->isNotEmpty())
                  <div class="mt-3">
                    <h4 class="h4">Devoluciones anteriores</h4>
                    <ul class="mb-0">
                      @foreach ($evaluacion->comentarios as $comentario)
                        <li>{{ $comentario->Comentario }}</li>
                      @endforeach
                    </ul>
                  </div>
                @endif

                <form
                  method="POST"
                  action="{{ route('docente.propuestas.comments.store', $evaluacion) }}"
                  class="mt-3"
                >
                  @csrf
                  <label for="comentario-{{ $evaluacion->id }}" class="form-label">Devolución para el autor</label>
                  <textarea
                    id="comentario-{{ $evaluacion->id }}"
                    name="comentario"
                    class="form-control"
                    rows="3"
                    maxlength="256"
                    required
                  >{{ old('comentario') }}</textarea>
                  @error('comentario')
                    <div class="text-danger mt-1" role="alert">{{ $message }}</div>
                  @enderror
                  <label for="estado-{{ $evaluacion->id }}" class="form-label mt-3">
                    {{ $evaluacion->extenso_url ? 'Estado de la propuesta extensa' : 'Estado del resumen' }}
                  </label>
                  <select
                    id="estado-{{ $evaluacion->id }}"
                    name="resumen_estado"
                    class="form-select"
                    required
                  >
                    <option value="">Selecciona un estado</option>
                    @foreach (['A corregir', 'Aceptado', 'Rechazado'] as $estado)
                      <option
                        value="{{ $estado }}"
                        @selected(old('resumen_estado', $evaluacion->resumen_estado) === $estado)
                      >{{ $estado }}</option>
                    @endforeach
                  </select>
                  @error('resumen_estado')
                    <div class="text-danger mt-1" role="alert">{{ $message }}</div>
                  @enderror
                  <button type="submit" class="btn btn-primary mt-2">Enviar comentarios</button>
                </form>
              @endif
            </div>
          @endforeach
        </div>
      </div>
    @endif

    @if ($historialEvaluaciones->isNotEmpty())
      <div class="card mb-4">
        <div class="card-header">
          <h2 class="card-title">Historial de propuestas evaluadas</h2>
        </div>
        <div class="list-group list-group-flush">
          @foreach ($historialEvaluaciones as $evaluacion)
            <div class="list-group-item">
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                  <h3 class="h3 mb-1">{{ $evaluacion->congreso?->nombre ?? 'Congreso' }}</h3>
                  <p class="text-secondary mb-1">
                    Propuesta de {{ $evaluacion->usuario?->nombre_completo ?? 'Usuario eliminado' }}
                  </p>
                  <span class="badge bg-green-lt">Propuesta extensa aceptada</span>
                </div>
                <div>
                  <a
                    class="btn btn-outline-primary"
                    href="{{ route('docente.propuestas.pdf', $evaluacion) }}"
                    target="_blank"
                    rel="noopener"
                  >Leer resumen (PDF)</a>
                  <a
                    class="btn btn-outline-primary ms-2"
                    href="{{ route('docente.propuestas.extenso', $evaluacion) }}"
                    target="_blank"
                    rel="noopener"
                  >Leer propuesta extensa (PDF)</a>
                </div>
              </div>
              @if ($evaluacion->comentarios->isNotEmpty())
                <div class="mt-3">
                  <h4 class="h4">Historial de devoluciones</h4>
                  <ul class="mb-0">
                    @foreach ($evaluacion->comentarios as $comentario)
                      <li>{{ $comentario->Comentario }}</li>
                    @endforeach
                  </ul>
                </div>
              @endif
              <p class="text-secondary mt-3 mb-0">Evaluación finalizada. No se permiten más cambios.</p>
            </div>
          @endforeach
        </div>
      </div>
    @endif

  </div>
  <x-modals.request-congress :carreras="$carreras" />
</x-layout.main>
