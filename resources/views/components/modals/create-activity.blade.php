@props(['congreso'])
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
                <x-activities.form :congreso="$congreso" />
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-link link-secondary me-auto" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary" data-activity-submit><i class="ti ti-plus me-2" aria-hidden="true"></i>Guardar actividad</button>
            </div>
        </form>
    </div>
</div>
