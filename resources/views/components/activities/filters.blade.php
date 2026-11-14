@props(['action', 'busqueda' => '', 'tipo' => ''])
<form method="GET" action="{{ $action }}" class="row g-2 align-items-end" role="search" aria-label="Buscar actividades">
    <div class="col-12 col-md">
        <label class="form-label" for="activity-search">Buscar actividad</label>
        <input id="activity-search" type="search" class="form-control" name="buscar" maxlength="120" value="{{ $busqueda }}" placeholder="Nombre, descripción o ubicación">
    </div>
    <div class="col-12 col-sm-6 col-md-3">
        <label class="form-label" for="activity-filter-type">Tipo de actividad</label>
        <select id="activity-filter-type" class="form-select" name="tipo">
            <option value="">Todos los tipos</option>
            <option value="conferencia" @selected($tipo === 'conferencia')>Conferencias</option>
            <option value="taller" @selected($tipo === 'taller')>Talleres</option>
        </select>
    </div>
    <div class="col-auto"><button class="btn btn-primary" type="submit">Filtrar</button></div>
    @if ($busqueda !== '' || $tipo !== '')
        <div class="col-auto"><a class="btn btn-outline-secondary" href="{{ $action }}">Limpiar</a></div>
    @endif
</form>
