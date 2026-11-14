@props(['congreso'])
@php
    $status = $congreso->dictamen ?? 'Pendiente de revisión';
    $color = match ($congreso->dictamen) {
        'aceptada' => 'green',
        'rechazada' => 'red',
        'con observaciones' => 'yellow',
        default => 'blue',
    };
@endphp
<article class="card d-flex flex-column h-100">
    <div class="bg-primary-lt d-flex align-items-center justify-content-center p-4" style="min-height: 160px;" aria-hidden="true">
        <div class="text-center">
            <div class="h1 mb-1 text-primary">{{ $congreso->siglas }}</div>
            <div class="text-secondary">Edición {{ $congreso->edicion }}</div>
        </div>
    </div>
    <div class="card-body d-flex flex-column">
        <div class="d-flex gap-2 mb-3 flex-wrap">
            <span class="badge bg-secondary-lt text-wrap">{{ $congreso->eje_tematico }}</span>
            <span class="badge bg-{{ $color }} text-blue-fg ms-auto">{{ ucfirst($status) }}</span>
        </div>
        <h2 class="card-title mb-3">{{ $congreso->nombre }}</h2>
        <div class="mt-auto pt-3 border-top text-secondary">
            <p class="mb-2"><i class="ti ti-calendar-event me-2 text-primary" aria-hidden="true"></i>{{ $congreso->fecha_inicio->format('d/m/Y') }} – {{ $congreso->fecha_fin->format('d/m/Y') }}</p>
            <p class="mb-2"><i class="ti ti-school me-2 text-primary" aria-hidden="true"></i>{{ $congreso->programas->count() }} programa(s) participante(s)</p>
            <p class="mb-0"><i class="ti ti-presentation me-2 text-primary" aria-hidden="true"></i>{{ $congreso->talleres_count }} talleres / {{ $congreso->conferencias_count }} conferencias</p>
        </div>
        @if ($congreso->dictamen === 'aceptada')
            <a href="{{ route('docente.congresos.activities', $congreso) }}" class="btn btn-outline-primary w-100 mt-3">Gestionar actividades</a>
        @else
            <button type="button" class="btn btn-outline-primary w-100 mt-3" data-congress-followup="congreso-details-{{ $congreso->id }}"
                    aria-expanded="false" aria-haspopup="dialog">Ver estado de solicitud</button>
        @endif
        <div hidden id="congreso-details-{{ $congreso->id }}">
            <div>{{ $slot }}</div>
        </div>
    </div>
</article>
