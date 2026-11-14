@props(['totales'])
<div class="row row-deck g-3 mb-4">
    @foreach ([['label' => 'Actividades', 'total' => $totales->sum(), 'icon' => 'calendar-event'], ['label' => 'Conferencias', 'total' => $totales->get('conferencia', 0), 'icon' => 'presentation'], ['label' => 'Talleres', 'total' => $totales->get('taller', 0), 'icon' => 'tools']] as $resumen)
        <div class="col-12 col-sm-4">
            <div class="card">
                <div class="card-stamp" aria-hidden="true">
                    <div class="card-stamp-icon bg-yellow">
                        <i class="ti ti-{{ $resumen['icon'] }}" aria-hidden="true"></i>
                    </div>
                </div>
                <div class="card-body">
                    <h3 class="card-title">{{ $resumen['label'] }}</h3>
                    <p class="h1 mb-0">{{ $resumen['total'] }}</p>
                </div>
            </div>
        </div>
    @endforeach
</div>
