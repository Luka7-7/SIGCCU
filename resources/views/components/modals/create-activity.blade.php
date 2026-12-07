@props(['congreso', 'propuestas', 'puedeCrearSinPropuesta' => false])
<div class="modal fade" id="createActivityModal" tabindex="-1" aria-labelledby="createActivityTitle" aria-describedby="createActivityDescription" aria-hidden="true" data-bs-backdrop="static" data-activity-modal data-reopen="{{ $errors->any() ? 'true' : 'false' }}">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <form method="POST" action="{{ route('docente.congresos.activities.store', $congreso) }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <div><h2 class="modal-title" id="createActivityTitle">Agregar actividad</h2><p class="text-secondary small mb-0 mt-1" id="createActivityDescription">Habilitar conferencia o taller · {{ $congreso->nombre }}</p></div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar formulario"></button>
            </div>
            <div class="modal-body">
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">Revisa los campos indicados. Conservamos los datos que capturaste.</div>
                @endif
                <p class="text-secondary small mb-3">La actividad debe realizarse entre el {{ $congreso->fecha_inicio->format('d/m/Y') }} y el {{ $congreso->fecha_fin->format('d/m/Y') }}.</p>
                @if ($propuestas->isEmpty() && ! $puedeCrearSinPropuesta)
                    <div class="alert alert-warning" role="status">Necesitas una propuesta aceptada para vincularla a la actividad.</div>
                @else
                    <label class="form-label {{ $puedeCrearSinPropuesta ? '' : 'required' }}" for="propuestas_id">
                        Propuesta relacionada{{ $puedeCrearSinPropuesta ? ' (opcional)' : '' }}
                    </label>
                    <select class="form-select mb-3" id="propuestas_id" name="propuestas_id" @required(! $puedeCrearSinPropuesta)>
                        <option value="">{{ $puedeCrearSinPropuesta ? 'Crear sin propuesta' : 'Selecciona una propuesta' }}</option>
                        @foreach ($propuestas as $propuesta)
                            <option value="{{ $propuesta->id }}" @selected(old('propuestas_id') == $propuesta->id)>
                                Propuesta #{{ $propuesta->id }} · {{ $propuesta->resumen_estado }}
                            </option>
                        @endforeach
                    </select>
                    @error('propuestas_id')
                        <div class="text-danger mb-3" role="alert">{{ $message }}</div>
                    @enderror
                @endif
                <x-activities.form :congreso="$congreso" />
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-link link-secondary me-auto" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary" data-activity-submit @disabled($propuestas->isEmpty() && ! $puedeCrearSinPropuesta)><i class="ti ti-plus me-2" aria-hidden="true"></i>Guardar actividad</button>
            </div>
        </form>
    </div>
</div>
