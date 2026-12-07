@props(['actividad'])
<article class="card h-100">
    <div class="card-body">
    <span class="badge {{ $actividad->tipo === 'taller' ? 'bg-purple-lt' : 'bg-azure-lt' }}">{{ ucfirst($actividad->tipo) }}</span>
    <h3 class="card-title mt-2 mb-2 text-break" style="white-space: pre-line">{{ $actividad->nombre ?: $actividad->descripcion }}</h3>
    @if ($actividad->nombre)
        <p class="mb-3 text-break" style="white-space: pre-line">{{ $actividad->descripcion }}</p>
    @endif
    <div class="d-flex flex-wrap gap-3 text-secondary small">
        <span><i class="ti ti-calendar-event text-primary me-1" aria-hidden="true"></i>{{ $actividad->fecha->format('d/m/Y') }}</span>
        <span><i class="ti ti-clock text-primary me-1" aria-hidden="true"></i>{{ substr($actividad->hora_inicio, 0, 5) }}–{{ substr($actividad->hora_fin, 0, 5) }}</span>
        <span class="text-break"><i class="ti ti-map-pin text-primary me-1" aria-hidden="true"></i>{{ $actividad->ubicacion }}</span>
        <span><i class="ti ti-users text-primary me-1" aria-hidden="true"></i>Cupo: {{ $actividad->cupo }}</span>
    </div>
    </div>
</article>
