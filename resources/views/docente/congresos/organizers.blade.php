<x-layout.main title="Equipo organizador · SIGCCU">
    <div class="container-xl py-4">
        <div class="page-header mb-4">
            <div class="page-pretitle">{{ $congreso->siglas }}</div>
            <h1 class="page-title">Equipo organizador</h1>
            <p class="text-secondary mb-0">{{ $congreso->nombre }}</p>
        </div>

        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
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

        <p>Selecciona únicamente docentes que hayan presentado una postulación como staff para este congreso. Puedes asignar como máximo dos organizadores principales. El creador permanece en el equipo.</p>

        <form method="POST" action="{{ route('docente.congresos.organizers.update', $congreso) }}">
            @csrf
            @method('PUT')
            <div class="card mb-4">
                <div class="table-responsive">
                    <table class="table card-table table-vcenter">
                        <thead>
                            <tr><th>Docente</th><th>Correo</th><th>Rol en el congreso</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($miembrosStaff as $miembro)
                                @php
                                    $rolStaff = old('staff.'.$miembro->id, $rolesStaff[$miembro->id] ?? '');
                                    if ($miembro->id === auth()->id() && $rolStaff === '') {
                                        $rolStaff = 'organizador';
                                    }
                                @endphp
                                <tr>
                                    <td>{{ $miembro->nombre_completo }}@if ($miembro->id === auth()->id()) <span class="text-secondary">(creador)</span>@endif</td>
                                    <td>{{ $miembro->correo_electronico }}</td>
                                    <td>
                                        <select class="form-select" name="staff[{{ $miembro->id }}]">
                                            <option value="">No incluir</option>
                                            <option value="organizador" @selected($rolStaff === 'organizador')>Organizador</option>
                                            <option value="organizador principal" @selected($rolStaff === 'organizador principal')>Organizador principal</option>
                                        </select>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3">No hay docentes postulados como staff disponibles para integrar el equipo.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-primary" type="submit">Guardar equipo</button>
                <a class="btn btn-outline-secondary" href="{{ route('docente.congresos.activities', $congreso) }}">Continuar a actividades</a>
            </div>
        </form>
    </div>
</x-layout.main>
