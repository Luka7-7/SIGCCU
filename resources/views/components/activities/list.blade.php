@props(['actividades', 'filtrado' => false])
<div class="row row-deck g-3">
    @forelse ($actividades as $actividad)
        <div class="col-12 col-md-6">
            <x-activities.item :actividad="$actividad" />
        </div>
    @empty
        <div class="col-12"><div class="card"><div class="empty py-5">
            <div class="empty-icon"><i class="ti ti-calendar-event text-primary" aria-hidden="true"></i></div>
            @if ($filtrado)
                <p class="empty-title">No se encontraron actividades.</p>
                <p class="empty-subtitle text-secondary">Prueba con otro nombre, ubicación o tipo de actividad.</p>
            @else
                <p class="empty-title">Aún no hay conferencias o talleres habilitados.</p>
                <p class="empty-subtitle text-secondary">Agrega la primera actividad para comenzar a organizar el programa.</p>
                <div class="empty-action"><button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createActivityModal"><i class="ti ti-plus me-2" aria-hidden="true"></i>Agregar primera actividad</button></div>
            @endif
        </div></div></div>
    @endforelse
</div>
