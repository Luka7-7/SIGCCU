<x-layout.main title="Solicitudes de congresos · SIGCCU">
  <div class="container-xl py-4">
    <div class="page-header mb-4">
      <h1 class="page-title">Solicitudes de congresos</h1>
      <p class="text-secondary mb-0">Revisa solicitudes, asigna docentes evaluadores y registra el dictamen de cada congreso.</p>
    </div>

    @if (session('status'))
      <div class="alert alert-success" role="alert">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
      <div class="alert alert-danger" role="alert">
        <ul class="mb-0">
          @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <section class="card mb-4" id="solicitudes-congresos" aria-label="Solicitudes de congresos">
      <div class="card-body">
        <form method="GET" action="{{ route('administracion.congresos.index') }}" role="search" class="row g-2 align-items-center justify-content-start">
          <div class="col-12 col-sm-6 col-lg-5">
            <label for="buscar-congresos" class="visually-hidden">Buscar solicitudes</label>
            <div class="input-icon">
              <span class="input-icon-addon" aria-hidden="true">
                <i class="ti ti-search icon"></i>
              </span>
              <input type="search" class="form-control" id="buscar-congresos" name="buscar"
                value="{{ $busqueda }}" maxlength="120" placeholder="Nombre, siglas o solicitante">
            </div>
          </div>
          <div class="col-auto">
            <button type="submit" class="btn btn-primary">Buscar</button>
          </div>
          <div class="col-auto ms-lg-auto">
            <div class="form-selectgroup form-selectgroup-pills" role="group" aria-label="Filtrar por dictamen">
              @foreach ([
                '' => ['Todos', 'filter'],
                'pendiente' => ['Pendiente', 'clock'],
                'rechazada' => ['Rechazada', 'circle-x'],
                'aceptada' => ['Aceptada', 'circle-check'],
              ] as $valor => [$etiqueta, $icono])
                <label class="form-selectgroup-item">
                  <input type="radio" name="estado" value="{{ $valor }}" class="form-selectgroup-input"
                    @checked($estado === $valor) onchange="this.form.requestSubmit()">
                  <span class="form-selectgroup-label">
                    <i class="ti ti-{{ $icono }} icon me-1" aria-hidden="true"></i>
                    {{ $etiqueta }}
                  </span>
                </label>
              @endforeach
            </div>
          </div>
        </form>
      </div>
      <div class="table-responsive">
        <table class="table table-vcenter">
          <thead>
            <tr>
              <th scope="col">Congreso</th>
              <th scope="col">Solicitante</th>
              <th scope="col">Fechas</th>
              <th scope="col">Dictamen</th>
              <th scope="col" class="w-1"><span class="visually-hidden">Acciones</span></th>
            </tr>
          </thead>
          <tbody>
            @forelse ($congresos as $congreso)
              @php
                $dictamenColor = match ($congreso->dictamen) {
                    'aceptada' => 'green',
                    'rechazada' => 'red',
                    'con observaciones' => 'orange',
                    default => 'yellow',
                };
              @endphp
              <tr>
                <th scope="row">
                  <div class="text-truncate" style="max-width: min(32ch, 55vw)" title="{{ $congreso->nombre }}">{{ $congreso->nombre }}</div>
                  <div class="text-secondary fw-normal">{{ $congreso->siglas }} · Edición {{ $congreso->edicion }}</div>
                </th>
                <td class="text-secondary">
                  <div class="d-flex align-items-center gap-2">
                    @if ($solicitante = $congreso->solicitante)
                      <div class="avatar-list" aria-hidden="true">
                        <span class="avatar avatar-sm">{{ mb_strtoupper(mb_substr(trim($solicitante->nombres ?? ''), 0, 1).mb_substr(trim($solicitante->apellidos ?? ''), 0, 1)) }}</span>
                      </div>
                    @endif
                    <span>{{ $solicitante?->nombre_completo ?? 'Usuario eliminado' }}</span>
                  </div>
                </td>
                <td class="text-secondary text-nowrap">{{ $congreso->fecha_inicio->format('d/m/Y') }} al {{ $congreso->fecha_fin->format('d/m/Y') }}</td>
                <td><span class="badge bg-{{ $dictamenColor }} text-{{ $dictamenColor }}-fg">{{ ucfirst($congreso->dictamen ?? 'pendiente') }}</span></td>
                <td class="pe-4">
                  <a href="#revision-congreso-{{ $congreso->id }}" data-bs-toggle="modal" class="d-inline-flex align-items-center gap-1 text-nowrap"
                    aria-label="Revisar {{ $congreso->nombre }}">
                    <i class="ti ti-eye icon" aria-hidden="true"></i>
                    Revisar
                  </a>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5" class="text-center text-secondary py-4">
                  {{ $busqueda === '' && $estado === '' ? 'No hay solicitudes de congresos.' : 'No se encontraron solicitudes con los filtros seleccionados.' }}
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>

    <x-pagination :paginator="$congresos" label="Paginación de solicitudes de congresos" />

    @foreach ($congresos as $congreso)
      <x-modals.review-congress :congreso="$congreso" :docentes="$docentes" />
    @endforeach

    @if ($propuestasHistorial->isNotEmpty())
      <section class="card">
        <div class="card-header">
          <h2 class="card-title">Historial de propuestas con extenso aceptado</h2>
        </div>
        <div class="list-group list-group-flush">
          @foreach ($propuestasHistorial as $propuesta)
            <div class="list-group-item">
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                  <h3 class="h3 mb-1">{{ $propuesta->congreso->nombre }} ({{ $propuesta->congreso->siglas }})</h3>
                  <p class="mb-1"><strong>Autor:</strong> {{ $propuesta->usuario?->nombre_completo ?? 'Usuario eliminado' }}</p>
                  <p class="mb-1"><strong>Evaluador:</strong> {{ $propuesta->evaluador?->usuario?->nombre_completo ?? 'Docente eliminado' }}</p>
                  <span class="badge bg-green-lt">Propuesta extensa aceptada</span>
                </div>
                <div class="d-flex flex-wrap gap-2">
                  <a class="btn btn-outline-primary" href="{{ route('administracion.congresos.propuesta', $propuesta) }}">
                    Descargar resumen PDF
                  </a>
                  <a class="btn btn-outline-primary" href="{{ route('administracion.congresos.propuesta.extenso', $propuesta) }}">
                    Descargar propuesta extensa PDF
                  </a>
                </div>
              </div>
              @if ($propuesta->comentarios->isNotEmpty())
                <div class="mt-3">
                  <h4 class="h4">Historial de devoluciones</h4>
                  <ul class="mb-0">
                    @foreach ($propuesta->comentarios as $comentario)
                      <li>{{ $comentario->Comentario }}</li>
                    @endforeach
                  </ul>
                </div>
              @endif
              <p class="text-secondary mt-3 mb-0">Propuesta archivada. Solo disponible para consulta.</p>
            </div>
          @endforeach
        </div>
      </section>
    @endif
  </div>
</x-layout.main>
