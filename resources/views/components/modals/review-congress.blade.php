@props(['congreso', 'docentes'])

<div class="modal modal-blur fade" id="revision-congreso-{{ $congreso->id }}" tabindex="-1" aria-labelledby="revision-titulo-{{ $congreso->id }}" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title" id="revision-titulo-{{ $congreso->id }}">{{ $congreso->nombre }}</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="px-3 pt-2">
        <div class="nav nav-tabs" role="tablist" aria-label="Secciones de la solicitud">
          <button type="button" class="nav-link active" id="revision-datos-{{ $congreso->id }}-tab"
            data-bs-toggle="tab" data-bs-target="#revision-datos-{{ $congreso->id }}" role="tab"
            aria-controls="revision-datos-{{ $congreso->id }}" aria-selected="true">
            <i class="ti ti-info-circle icon me-1" aria-hidden="true"></i>
            Datos del congreso
          </button>
          <button type="button" class="nav-link" id="revision-propuestas-{{ $congreso->id }}-tab"
            data-bs-toggle="tab" data-bs-target="#revision-propuestas-{{ $congreso->id }}" role="tab"
            aria-controls="revision-propuestas-{{ $congreso->id }}" aria-selected="false">
            <i class="ti ti-files icon me-1" aria-hidden="true"></i>
            Propuestas
          </button>
          <button type="button" class="nav-link" id="revision-dictamen-{{ $congreso->id }}-tab"
            data-bs-toggle="tab" data-bs-target="#revision-dictamen-{{ $congreso->id }}" role="tab"
            aria-controls="revision-dictamen-{{ $congreso->id }}" aria-selected="false">
            <i class="ti ti-clipboard-check icon me-1" aria-hidden="true"></i>
            Dictamen
          </button>
        </div>
      </div>
      <div class="modal-body tab-content">
        <div class="tab-pane active" id="revision-datos-{{ $congreso->id }}" role="tabpanel" aria-labelledby="revision-datos-{{ $congreso->id }}-tab" tabindex="0">
      <p><strong>Edición:</strong> {{ $congreso->edicion }}</p>
      <p><strong>Solicitante:</strong> {{ $congreso->solicitante?->nombre_completo ?? 'Usuario eliminado' }}</p>
      @if ($congreso->solicitante)
        <p><strong>Correo:</strong> {{ $congreso->solicitante->correo_electronico }}</p>
        <p><strong>Programa del solicitante:</strong> {{ $congreso->solicitante->nombre_carrera }}</p>
      @endif
      <p><strong>Fechas:</strong> {{ $congreso->fecha_inicio->format('d/m/Y') }} al {{ $congreso->fecha_fin->format('d/m/Y') }}</p>
      <p><strong>Registro:</strong> {{ $congreso->registro_abre->format('d/m/Y H:i') }} al {{ $congreso->registro_cierre->format('d/m/Y H:i') }}</p>
      <p><strong>Eje temático:</strong> {{ $congreso->eje_tematico }}</p>
      <p><strong>Descripción:</strong> {{ $congreso->descripcion }}</p>
      <p><strong>Programas participantes:</strong> {{ $congreso->programas->pluck('programa')->join(', ') ?: 'No especificados' }}</p>

      <div class="d-flex flex-wrap gap-2 mb-3">
        @if ($congreso->solicitud_pdf)
          <a class="btn btn-outline-primary" href="{{ route('administracion.congresos.solicitud', $congreso) }}">
            Descargar solicitud PDF
          </a>
        @endif
      </div>

        </div>
        <div class="tab-pane" id="revision-propuestas-{{ $congreso->id }}" role="tabpanel" aria-labelledby="revision-propuestas-{{ $congreso->id }}-tab" tabindex="0">
      @forelse ($congreso->propuestas->reject(fn ($propuesta) => $propuesta->extenso_url && $propuesta->resumen_estado === 'Aceptado') as $propuesta)
        <section class="border rounded p-3 mb-3">
          <h3 class="h3">Evaluación de propuesta de {{ $propuesta->usuario?->nombre_completo ?? 'Usuario eliminado' }}</h3>
          <p><strong>Estado de la propuesta:</strong> {{ $propuesta->resumen_estado }}</p>
          <div class="d-flex flex-wrap gap-2 mb-3">
            <a class="btn btn-outline-primary" href="{{ route('administracion.congresos.propuesta', $propuesta) }}">
              Descargar resumen PDF
            </a>
            @if ($propuesta->extenso_url)
              <a class="btn btn-outline-primary" href="{{ route('administracion.congresos.propuesta.extenso', $propuesta) }}">
                Descargar propuesta extensa PDF
              </a>
            @endif
          </div>
          <p>
            <strong>Estado:</strong>
            @if ($propuesta->evaluador)
              {{ $propuesta->evaluador->usuario?->nombre_completo ?? 'Docente eliminado' }}
              — {{ $propuesta->evaluador_aceptado ? 'Asignación aceptada' : 'Pendiente de aceptación' }}
            @else
              Sin evaluador asignado
            @endif
          </p>
          <form method="POST" action="{{ route('administracion.propuestas.assign-evaluator', $propuesta) }}" class="d-flex flex-wrap align-items-end gap-2">
            @csrf
            @method('PATCH')
            <div>
              <label class="form-label" for="evaluador-{{ $propuesta->id }}">Docente evaluador</label>
              <select id="evaluador-{{ $propuesta->id }}" name="evaluador_id" class="form-select" required>
                <option value="">Selecciona un docente</option>
                @foreach ($docentes as $docente)
                  @if ($docente->id !== $propuesta->usuario_id)
                    <option value="{{ $docente->id }}" @selected($propuesta->evaluador?->usuario_id === $docente->id)>
                      {{ $docente->nombre_completo }} — {{ $docente->nombre_carrera }}
                    </option>
                  @endif
                @endforeach
              </select>
            </div>
            <button type="submit" class="btn btn-outline-primary">Asignar evaluador</button>
          </form>
        </section>
      @empty
        @if ($congreso->propuestas->isEmpty())
          <p class="text-secondary">Esta solicitud aún no tiene propuestas académicas.</p>
        @else
          <p class="text-secondary">Todas las propuestas de esta solicitud están en el historial.</p>
        @endif
      @endforelse
        </div>

        <div class="tab-pane" id="revision-dictamen-{{ $congreso->id }}" role="tabpanel" aria-labelledby="revision-dictamen-{{ $congreso->id }}-tab" tabindex="0">
      @if ($congreso->propuestas->contains(fn ($propuesta) => $propuesta->extenso_url && $propuesta->resumen_estado === 'Aceptado'))
        <p class="mb-0"><strong>Dictamen:</strong> <span class="badge bg-green-lt">Aceptada</span></p>
      @else
        <form method="POST" action="{{ route('administracion.congresos.update', $congreso) }}" class="d-flex flex-wrap align-items-end gap-2">
          @csrf
          @method('PATCH')
          <div>
            <label class="form-label" for="dictamen-{{ $congreso->id }}">Dictamen</label>
            <select id="dictamen-{{ $congreso->id }}" name="dictamen" class="form-select" required>
              <option value="aceptada" @selected($congreso->dictamen === 'aceptada')>Aceptada</option>
              <option value="con observaciones" @selected($congreso->dictamen === 'con observaciones')>Con observaciones</option>
              <option value="rechazada" @selected($congreso->dictamen === 'rechazada')>Rechazada</option>
            </select>
          </div>
          <button type="submit" class="btn btn-primary">Guardar dictamen</button>
        </form>
      @endif
      </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>
