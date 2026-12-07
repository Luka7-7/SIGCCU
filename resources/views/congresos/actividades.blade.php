<x-layout.main title="Actividades del congreso · SIGCCU">
  <div class="container-xl py-4">
    <div class="page-header mb-4">
      <a href="{{ route('congresos.index') }}" class="btn btn-link px-0">← Volver a congresos</a>
      <h1 class="page-title">{{ $congreso->nombre }}</h1>
      @if ($yaInscritoCongreso)
        <p class="text-secondary mb-0">Estas son las actividades que seleccionaste. La inscripción está confirmada y no se puede modificar.</p>
      @else
        <p class="text-secondary mb-0">
          @if ($usuario->rol === 'docente')
            Puedes elegir las actividades disponibles y, si lo deseas, enviar una propuesta. La inscripción al congreso se confirmará junto con las actividades seleccionadas.
          @else
            Elige al menos {{ $congreso->minimo_conferencias }} conferencia(s) y
            {{ $congreso->minimo_talleres }} taller(es). La inscripción al congreso se confirmará
            junto con las actividades seleccionadas.
          @endif
        </p>
      @endif
    </div>

    @if ($yaInscritoCongreso && $usuario->rol === 'docente')
      <div class="card mb-4">
        <div class="card-body d-flex flex-wrap gap-2 align-items-center justify-content-between">
          <div>
            <strong>Opciones de participación como docente</strong>
            <div class="text-secondary small">Postúlate para el equipo organizador o envía una propuesta de actividad.</div>
          </div>
          <div class="d-flex flex-wrap gap-2">
            @php
              $inscripcionActual = $usuario->inscripcionesCongresos()
                ->where('congreso_id', $congreso->id)
                ->first();
            @endphp
            @if ($inscripcionActual?->postulacion_staff)
              <span class="badge bg-azure-lt align-self-center">Postulación como organizador enviada</span>
            @else
              <form method="POST" action="{{ route('congresos.postulacion-staff.store', $congreso) }}">
                @csrf
                <button type="submit" class="btn btn-outline-primary">Postularme como organizador</button>
              </form>
            @endif
            <a class="btn btn-outline-primary" href="#propuesta-actividad">Enviar propuesta de conferencia o taller</a>
          </div>
        </div>
      </div>
    @endif

    @if (! $yaInscritoCongreso && (now()->lt($congreso->registro_abre) || now()->gt($congreso->registro_cierre)))
      <div class="alert alert-warning" role="alert">
        El periodo de inscripción está cerrado. No puedes inscribirte en este momento.
      </div>
    @endif

    @if (! $yaInscritoCongreso && $errors->any())
      <div class="alert alert-danger" role="alert">
        <ul class="mb-0">
          @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    @php
      $seleccionadas = $yaInscritoCongreso
        ? $actividadesInscritas
        : old('actividades', $actividadesInscritas);
      $seleccionadas = is_array($seleccionadas) ? $seleccionadas : [];
    @endphp

    @if ($yaInscritoCongreso)
      @if ($actividades->isEmpty())
        <div class="alert alert-info" role="status">No hay actividades registradas para esta inscripción.</div>
      @endif
    @else
      <form method="POST" action="{{ route('congresos.inscripcion.store', $congreso) }}" enctype="multipart/form-data">
        @csrf
    @endif

      @foreach (['conferencia' => 'Conferencias', 'taller' => 'Talleres'] as $tipo => $titulo)
        @php
          $actividadesTipo = $actividades->where('tipo', $tipo);
        @endphp
        <section class="card mb-4" id="propuesta-actividad">
          <div class="card-header">
            <h2 class="card-title mb-0">{{ $titulo }}</h2>
          </div>
          <div class="list-group list-group-flush">
            @forelse ($actividadesTipo as $actividad)
              @php
                $seleccionada = in_array($actividad->id, $seleccionadas);
                $yaInscrito = in_array($actividad->id, $actividadesInscritas, true);
                $lugaresDisponibles = $actividad->cupo - $actividad->inscripciones_count + ($yaInscrito ? 1 : 0);
              @endphp
              <label class="list-group-item d-flex gap-3 align-items-start">
                <input
                  class="form-check-input mt-1"
                  type="checkbox"
                  name="actividades[]"
                  value="{{ $actividad->id }}"
                  @checked($yaInscritoCongreso || $seleccionada)
                  @disabled($yaInscritoCongreso || ($lugaresDisponibles <= 0 && ! $seleccionada))
                >
                <span class="w-100">
                  <span class="d-flex flex-wrap justify-content-between gap-2">
                    <strong>{{ $actividad->nombre ?: $actividad->descripcion }}</strong>
                    <span class="badge bg-azure-lt">{{ ucfirst($actividad->tipo) }}</span>
                  </span>
                  @if ($actividad->nombre)
                    <span class="d-block">{{ $actividad->descripcion }}</span>
                  @endif
                  <span class="d-block text-secondary">
                    {{ $actividad->fecha->format('d/m/Y') }} ·
                    {{ substr($actividad->hora_inicio, 0, 5) }}–{{ substr($actividad->hora_fin, 0, 5) }} ·
                    {{ $actividad->ubicacion }} ·
                    Lugares disponibles: {{ max(0, $lugaresDisponibles) }} de {{ $actividad->cupo }}
                  </span>
                </span>
              </label>
            @empty
              <div class="list-group-item text-secondary">No hay {{ strtolower($titulo) }} habilitadas.</div>
            @endforelse
          </div>
        </section>
      @endforeach

      @unless ($yaInscritoCongreso)
        @if ($usuario->rol === 'docente')
          <section class="card mb-4">
            <div class="card-header">
              <h2 class="card-title mb-0">Propuesta de conferencia o taller</h2>
            </div>
            <div class="card-body">
              <label class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="enviar_propuesta" value="1" @checked(old('enviar_propuesta'))>
                <span class="form-check-label">Deseo enviar una propuesta</span>
              </label>

              <div class="row g-3">
                <div class="col-md-4">
                  <label class="form-label" for="tipo_propuesta">Tipo de propuesta</label>
                  <select class="form-select" id="tipo_propuesta" name="tipo_propuesta">
                    <option value="">Selecciona una opción</option>
                    <option value="conferencia" @selected(old('tipo_propuesta') === 'conferencia')>Conferencia</option>
                    <option value="taller" @selected(old('tipo_propuesta') === 'taller')>Taller</option>
                  </select>
                </div>
                <div class="col-md-8">
                  <label class="form-label" for="titulo_propuesta">Título</label>
                  <input class="form-control" id="titulo_propuesta" name="titulo_propuesta" type="text" maxlength="150" value="{{ old('titulo_propuesta') }}">
                </div>
                <div class="col-md-6">
                  <label class="form-label" for="resumen_propuesta">Resumen PDF</label>
                  <input class="form-control" id="resumen_propuesta" name="resumen_propuesta" type="file" accept="application/pdf">
                </div>
                <div class="col-md-6">
                  <label class="form-label" for="extenso_propuesta">Documento extenso PDF (opcional)</label>
                  <input class="form-control" id="extenso_propuesta" name="extenso_propuesta" type="file" accept="application/pdf">
                </div>
              </div>

              @foreach (['tipo_propuesta', 'titulo_propuesta', 'resumen_propuesta', 'extenso_propuesta'] as $campo)
                @error($campo)
                  <div class="text-danger mt-2" role="alert">{{ $message }}</div>
                @enderror
              @endforeach
            </div>
          </section>
        @endif

        <button
          type="submit"
          class="btn btn-primary"
          @disabled(now()->lt($congreso->registro_abre) || now()->gt($congreso->registro_cierre))
        >Confirmar inscripción al congreso</button>
        </form>
      @endunless

      @if ($yaInscritoCongreso && $usuario->rol === 'docente')
        <section class="card mb-4">
          <div class="card-header">
            <h2 class="card-title mb-0">Enviar propuesta de actividad</h2>
          </div>
          <form method="POST" action="{{ route('congresos.propuestas.store', $congreso) }}" enctype="multipart/form-data" class="card-body">
            @csrf
            <div class="row g-3">
              <div class="col-md-4">
                <label class="form-label required" for="tipo_actividad">Tipo de actividad</label>
                <select class="form-select" id="tipo_actividad" name="tipo_actividad" required>
                  <option value="">Selecciona una opción</option>
                  <option value="conferencia" @selected(old('tipo_actividad') === 'conferencia')>Conferencia</option>
                  <option value="taller" @selected(old('tipo_actividad') === 'taller')>Taller</option>
                </select>
                @error('tipo_actividad')
                  <div class="text-danger mt-2" role="alert">{{ $message }}</div>
                @enderror
              </div>
              <div class="col-md-8">
                <label class="form-label required" for="titulo">Título</label>
                <input class="form-control" id="titulo" name="titulo" type="text" maxlength="150" required value="{{ old('titulo') }}">
                @error('titulo')
                  <div class="text-danger mt-2" role="alert">{{ $message }}</div>
                @enderror
              </div>
              <div class="col-md-6">
                <label class="form-label required" for="resumen_propuesta">Resumen PDF</label>
                <input class="form-control" id="resumen_propuesta" name="resumen_propuesta" type="file" accept="application/pdf" required>
                @error('resumen_propuesta')
                  <div class="text-danger mt-2" role="alert">{{ $message }}</div>
                @enderror
              </div>
              <div class="col-md-6">
                <label class="form-label" for="extenso_propuesta">Documento extenso PDF (opcional)</label>
                <input class="form-control" id="extenso_propuesta" name="extenso_propuesta" type="file" accept="application/pdf">
                @error('extenso_propuesta')
                  <div class="text-danger mt-2" role="alert">{{ $message }}</div>
                @enderror
              </div>
            </div>
            <button type="submit" class="btn btn-primary mt-3">Enviar propuesta</button>
          </form>
        </section>
      @endif
  </div>
</x-layout.main>
