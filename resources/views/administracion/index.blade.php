@php
    $tieneErroresCarrera = $errors->hasAny(['nombre_carrera', 'unidad_academica', 'area', 'institucion']);

    $activeTab = match (true) {
        request()->query('tab') === 'carreras'
            || request()->hasAny(['carreras_buscar', 'carreras_estado', 'carreras_page'])
            || old('nombre_carrera') !== null
            || $tieneErroresCarrera => 'carreras',
        request()->query('tab') === 'congresos'
            || request()->hasAny(['congresos_buscar', 'congresos_estado', 'congresos_page']) => 'congresos',
        default => 'usuarios',
    };
@endphp

<x-layout.main title="Administración · SIGCCU">
    <div class="container-xl py-4">
        <div class="page-header mb-4">
            <div class="page-pretitle">Panel administrativo</div>
            <h1 class="page-title">Usuarios, carreras y congresos</h1>
        </div>

        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <div class="card">
            <div class="card-header">
                <ul class="nav nav-tabs card-header-tabs" data-bs-toggle="tabs" id="adminDashboardTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <a
                            href="#pane-usuarios"
                            class="nav-link {{ $activeTab === 'usuarios' ? 'active' : '' }}"
                            id="tab-usuarios"
                            data-bs-toggle="tab"
                            role="tab"
                            aria-controls="pane-usuarios"
                            aria-selected="{{ $activeTab === 'usuarios' ? 'true' : 'false' }}"
                        >
                            <i class="ti ti-users me-2" aria-hidden="true"></i>
                            Usuarios
                            <span class="badge bg-azure-lt ms-2">{{ $usuarios->total() }}</span>
                        </a>
                    </li>
                    <li class="nav-item" role="presentation">
                        <a
                            href="#pane-carreras"
                            class="nav-link {{ $activeTab === 'carreras' ? 'active' : '' }}"
                            id="tab-carreras"
                            data-bs-toggle="tab"
                            role="tab"
                            aria-controls="pane-carreras"
                            aria-selected="{{ $activeTab === 'carreras' ? 'true' : 'false' }}"
                        >
                            <i class="ti ti-school me-2" aria-hidden="true"></i>
                            Carreras
                            <span class="badge bg-azure-lt ms-2">{{ $carreras->total() }}</span>
                        </a>
                    </li>
                    <li class="nav-item" role="presentation">
                        <a
                            href="#pane-congresos"
                            class="nav-link {{ $activeTab === 'congresos' ? 'active' : '' }}"
                            id="tab-congresos"
                            data-bs-toggle="tab"
                            role="tab"
                            aria-controls="pane-congresos"
                            aria-selected="{{ $activeTab === 'congresos' ? 'true' : 'false' }}"
                        >
                            <i class="ti ti-calendar-event me-2" aria-hidden="true"></i>
                            Congresos
                            <span class="badge bg-azure-lt ms-2">{{ $congresos->total() }}</span>
                        </a>
                    </li>
                </ul>
            </div>

            <div class="tab-content" id="adminDashboardTabsContent">
                {{-- Pestaña 1: Usuarios --}}
                <section
                    class="tab-pane fade {{ $activeTab === 'usuarios' ? 'show active' : '' }}"
                    id="pane-usuarios"
                    role="tabpanel"
                    aria-labelledby="tab-usuarios"
                >
                    <div class="card-body">
                        <form method="GET" action="{{ route('administracion.index') }}" class="row g-2 align-items-end" role="search" aria-label="Buscar y filtrar usuarios">
                            <input type="hidden" name="tab" value="usuarios">
                            @foreach (request()->only(['congresos_buscar', 'congresos_estado', 'congresos_page', 'carreras_buscar', 'carreras_estado', 'carreras_page']) as $parameter => $value)
                                <input type="hidden" name="{{ $parameter }}" value="{{ $value }}">
                            @endforeach
                            <div class="col-12 col-md">
                                <label class="form-label" for="usuarios-buscar">Buscar usuario</label>
                                <input id="usuarios-buscar" class="form-control" type="search" name="usuarios_buscar" maxlength="120" value="{{ $usuariosBusqueda }}" placeholder="Nombre, apellido o correo">
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <label class="form-label" for="usuarios-rol">Rol</label>
                                <select id="usuarios-rol" class="form-select" name="usuarios_rol">
                                    <option value="">Todos los roles</option>
                                    @foreach (['administrador' => 'Administrador', 'alumno' => 'Alumno', 'docente' => 'Docente', 'externo' => 'Externo'] as $valor => $etiqueta)
                                        <option value="{{ $valor }}" @selected($usuariosRol === $valor)>{{ $etiqueta }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 col-md-2">
                                <label class="form-label" for="usuarios-estado">Estado</label>
                                <select id="usuarios-estado" class="form-select" name="usuarios_estado">
                                    <option value="">Todos</option>
                                    <option value="activos" @selected($usuariosEstado === 'activos')>Activos</option>
                                    <option value="baja" @selected($usuariosEstado === 'baja')>Baja</option>
                                </select>
                            </div>
                            <div class="col-auto"><button type="submit" class="btn btn-outline-primary">Filtrar</button></div>
                            @if ($usuariosBusqueda !== '' || $usuariosRol !== '' || $usuariosEstado !== '')
                                <div class="col-auto">
                                    <a class="btn btn-outline-secondary" href="{{ route('administracion.index', array_merge(['tab' => 'usuarios'], request()->only(['congresos_buscar', 'congresos_estado', 'congresos_page', 'carreras_buscar', 'carreras_estado', 'carreras_page']))) }}">Limpiar</a>
                                </div>
                            @endif
                        </form>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-vcenter card-table">
                            <thead>
                                <tr>
                                    <th>Nombre</th>
                                    <th>Correo</th>
                                    <th>Rol</th>
                                    <th>Estado</th>
                                    <th class="w-1">Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($usuarios as $usuario)
                                    <tr>
                                        <td>{{ $usuario->nombre_completo }}</td>
                                        <td>{{ $usuario->correo_electronico }}</td>
                                        <td>{{ ucfirst($usuario->rol) }}</td>
                                        <td>
                                            <span class="badge {{ $usuario->activo ? 'bg-green-lt' : 'bg-red-lt' }}">
                                                {{ $usuario->activo ? 'Activo' : 'Baja' }}
                                            </span>
                                        </td>
                                        <td>
                                            <form method="POST" action="{{ route('administracion.usuarios.estado', $usuario) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="tab" value="usuarios">
                                                @foreach (request()->only(['usuarios_buscar', 'usuarios_rol', 'usuarios_estado', 'usuarios_page', 'congresos_buscar', 'congresos_estado', 'congresos_page', 'carreras_buscar', 'carreras_estado', 'carreras_page']) as $parameter => $value)
                                                    <input type="hidden" name="{{ $parameter }}" value="{{ $value }}">
                                                @endforeach
                                                <input type="hidden" name="activo" value="{{ $usuario->activo ? 0 : 1 }}">
                                                <button
                                                    type="submit"
                                                    class="btn btn-sm {{ $usuario->activo ? 'btn-outline-danger' : 'btn-outline-success' }}"
                                                    @disabled((int) $usuario->id === (int) auth()->id())
                                                >
                                                    {{ $usuario->activo ? 'Dar de baja' : 'Reactivar' }}
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-secondary">No hay usuarios que coincidan con los filtros.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($usuarios->hasPages())
                        <div class="card-footer d-flex align-items-center">
                            <p class="m-0 text-secondary">
                                Mostrando <span>{{ $usuarios->firstItem() }}</span> a <span>{{ $usuarios->lastItem() }}</span> de <span>{{ $usuarios->total() }}</span> registros
                            </p>
                            <div class="ms-auto">
                                <x-pagination :paginator="$usuarios" label="Paginación de usuarios" />
                            </div>
                        </div>
                    @endif
                </section>

                {{-- Pestaña 2: Carreras --}}
                <section
                    class="tab-pane fade {{ $activeTab === 'carreras' ? 'show active' : '' }}"
                    id="pane-carreras"
                    role="tabpanel"
                    aria-labelledby="tab-carreras"
                >
                    <div class="card-body">
                        <form method="GET" action="{{ route('administracion.index') }}" class="row g-2 align-items-end" role="search" aria-label="Buscar y filtrar carreras">
                            <input type="hidden" name="tab" value="carreras">
                            @foreach (request()->only(['usuarios_buscar', 'usuarios_rol', 'usuarios_estado', 'usuarios_page', 'congresos_buscar', 'congresos_estado', 'congresos_page']) as $parameter => $value)
                                <input type="hidden" name="{{ $parameter }}" value="{{ $value }}">
                            @endforeach
                            <div class="col-12 col-md">
                                <label class="form-label" for="carreras-buscar">Buscar carrera</label>
                                <input id="carreras-buscar" class="form-control" type="search" name="carreras_buscar" maxlength="120" value="{{ $carrerasBusqueda }}" placeholder="Nombre, unidad o institución">
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <label class="form-label" for="carreras-estado">Estado</label>
                                <select id="carreras-estado" class="form-select" name="carreras_estado">
                                    <option value="">Todos</option>
                                    <option value="activos" @selected($carrerasEstado === 'activos')>Activas</option>
                                    <option value="baja" @selected($carrerasEstado === 'baja')>Baja</option>
                                </select>
                            </div>
                            <div class="col-auto"><button type="submit" class="btn btn-outline-primary">Filtrar</button></div>
                            @if ($carrerasBusqueda !== '' || $carrerasEstado !== '')
                                <div class="col-auto">
                                    <a class="btn btn-outline-secondary" href="{{ route('administracion.index', array_merge(['tab' => 'carreras'], request()->only(['usuarios_buscar', 'usuarios_rol', 'usuarios_estado', 'usuarios_page', 'congresos_buscar', 'congresos_estado', 'congresos_page']))) }}">Limpiar</a>
                                </div>
                            @endif
                            <div class="col-auto ms-md-auto">
                                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal-crear-carrera">
                                    <i class="ti ti-plus me-2" aria-hidden="true"></i>Nueva carrera
                                </button>
                            </div>
                        </form>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-vcenter card-table">
                            <thead>
                                <tr>
                                    <th>Carrera</th>
                                    <th>Unidad académica</th>
                                    <th>Área</th>
                                    <th>Institución</th>
                                    <th>Estado</th>
                                    <th class="w-1">Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($carreras as $carrera)
                                    <tr>
                                        <td><strong>{{ $carrera->nombre_carrera }}</strong></td>
                                        <td>{{ $carrera->unidad_academica }}</td>
                                        <td>{{ ucfirst($carrera->area) }}</td>
                                        <td>{{ $carrera->institucion }}</td>
                                        <td>
                                            <span class="badge {{ $carrera->trashed() ? 'bg-red-lt' : 'bg-green-lt' }}">
                                                {{ $carrera->trashed() ? 'Baja' : 'Activa' }}
                                            </span>
                                        </td>
                                        <td>
                                            @if ($carrera->trashed())
                                                <form method="POST" action="{{ route('administracion.carreras.restore', $carrera->id) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="tab" value="carreras">
                                                    @foreach (request()->only(['usuarios_buscar', 'usuarios_rol', 'usuarios_estado', 'usuarios_page', 'congresos_buscar', 'congresos_estado', 'congresos_page', 'carreras_buscar', 'carreras_estado', 'carreras_page']) as $parameter => $value)
                                                        <input type="hidden" name="{{ $parameter }}" value="{{ $value }}">
                                                    @endforeach
                                                    <button type="submit" class="btn btn-sm btn-outline-success">Dar de alta</button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('administracion.carreras.delete', $carrera) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <input type="hidden" name="tab" value="carreras">
                                                    @foreach (request()->only(['usuarios_buscar', 'usuarios_rol', 'usuarios_estado', 'usuarios_page', 'congresos_buscar', 'congresos_estado', 'congresos_page', 'carreras_buscar', 'carreras_estado', 'carreras_page']) as $parameter => $value)
                                                        <input type="hidden" name="{{ $parameter }}" value="{{ $value }}">
                                                    @endforeach
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Dar de baja</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-secondary">No hay carreras que coincidan con los filtros.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($carreras->hasPages())
                        <div class="card-footer d-flex align-items-center">
                            <p class="m-0 text-secondary">
                                Mostrando <span>{{ $carreras->firstItem() }}</span> a <span>{{ $carreras->lastItem() }}</span> de <span>{{ $carreras->total() }}</span> registros
                            </p>
                            <div class="ms-auto">
                                <x-pagination :paginator="$carreras" label="Paginación de carreras" />
                            </div>
                        </div>
                    @endif
                </section>

                {{-- Pestaña 3: Congresos --}}
                <section
                    class="tab-pane fade {{ $activeTab === 'congresos' ? 'show active' : '' }}"
                    id="pane-congresos"
                    role="tabpanel"
                    aria-labelledby="tab-congresos"
                >
                    <div class="card-body">
                        <form method="GET" action="{{ route('administracion.index') }}" class="row g-2 align-items-end" role="search" aria-label="Buscar y filtrar congresos">
                            <input type="hidden" name="tab" value="congresos">
                            @foreach (request()->only(['usuarios_buscar', 'usuarios_rol', 'usuarios_estado', 'usuarios_page', 'carreras_buscar', 'carreras_estado', 'carreras_page']) as $parameter => $value)
                                <input type="hidden" name="{{ $parameter }}" value="{{ $value }}">
                            @endforeach
                            <div class="col-12 col-md">
                                <label class="form-label" for="congresos-buscar">Buscar congreso</label>
                                <input id="congresos-buscar" class="form-control" type="search" name="congresos_buscar" maxlength="120" value="{{ $congresosBusqueda }}" placeholder="Nombre o siglas">
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <label class="form-label" for="congresos-estado">Estado</label>
                                <select id="congresos-estado" class="form-select" name="congresos_estado">
                                    <option value="">Todos</option>
                                    <option value="activos" @selected($congresosEstado === 'activos')>Activos</option>
                                    <option value="baja" @selected($congresosEstado === 'baja')>Baja</option>
                                </select>
                            </div>
                            <div class="col-auto"><button type="submit" class="btn btn-outline-primary">Filtrar</button></div>
                            @if ($congresosBusqueda !== '' || $congresosEstado !== '')
                                <div class="col-auto">
                                    <a class="btn btn-outline-secondary" href="{{ route('administracion.index', array_merge(['tab' => 'congresos'], request()->only(['usuarios_buscar', 'usuarios_rol', 'usuarios_estado', 'usuarios_page', 'carreras_buscar', 'carreras_estado', 'carreras_page']))) }}">Limpiar</a>
                                </div>
                            @endif
                        </form>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-vcenter card-table">
                            <thead>
                                <tr>
                                    <th>Congreso</th>
                                    <th>Fechas</th>
                                    <th>Estado</th>
                                    <th class="w-1">Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($congresos as $congreso)
                                    <tr>
                                        <td>
                                            <strong>{{ $congreso->nombre }}</strong>
                                            <div class="text-secondary">{{ $congreso->siglas }} · edición {{ $congreso->edicion }}</div>
                                        </td>
                                        <td>{{ $congreso->fecha_inicio->format('d/m/Y') }}–{{ $congreso->fecha_fin->format('d/m/Y') }}</td>
                                        <td>
                                            <span class="badge {{ $congreso->trashed() ? 'bg-red-lt' : 'bg-green-lt' }}">
                                                {{ $congreso->trashed() ? 'Baja' : 'Activo' }}
                                            </span>
                                        </td>
                                        <td>
                                            @if ($congreso->trashed())
                                                <form method="POST" action="{{ route('administracion.congresos.restore', $congreso->id) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="tab" value="congresos">
                                                    @foreach (request()->only(['usuarios_buscar', 'usuarios_rol', 'usuarios_estado', 'usuarios_page', 'congresos_buscar', 'congresos_estado', 'congresos_page', 'carreras_buscar', 'carreras_estado', 'carreras_page']) as $parameter => $value)
                                                        <input type="hidden" name="{{ $parameter }}" value="{{ $value }}">
                                                    @endforeach
                                                    <button type="submit" class="btn btn-sm btn-outline-success">Dar de alta</button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('administracion.congresos.delete', $congreso) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <input type="hidden" name="tab" value="congresos">
                                                    @foreach (request()->only(['usuarios_buscar', 'usuarios_rol', 'usuarios_estado', 'usuarios_page', 'congresos_buscar', 'congresos_estado', 'congresos_page', 'carreras_buscar', 'carreras_estado', 'carreras_page']) as $parameter => $value)
                                                        <input type="hidden" name="{{ $parameter }}" value="{{ $value }}">
                                                    @endforeach
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Dar de baja</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-secondary">No hay congresos que coincidan con los filtros.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($congresos->hasPages())
                        <div class="card-footer d-flex align-items-center">
                            <p class="m-0 text-secondary">
                                Mostrando <span>{{ $congresos->firstItem() }}</span> a <span>{{ $congresos->lastItem() }}</span> de <span>{{ $congresos->total() }}</span> registros
                            </p>
                            <div class="ms-auto">
                                <x-pagination :paginator="$congresos" label="Paginación de congresos" />
                            </div>
                        </div>
                    @endif
                </section>
            </div>
        </div>
    </div>

    {{-- Modal: Crear Carrera --}}
    <div class="modal modal-blur fade" id="modal-crear-carrera" tabindex="-1" role="dialog" aria-labelledby="modal-crear-carrera-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <form method="POST" action="{{ route('administracion.carreras.store') }}" class="modal-content">
                @csrf
                <input type="hidden" name="tab" value="carreras">
                @foreach (request()->only(['usuarios_buscar', 'usuarios_rol', 'usuarios_estado', 'usuarios_page', 'congresos_buscar', 'congresos_estado', 'congresos_page', 'carreras_buscar', 'carreras_estado', 'carreras_page']) as $parameter => $value)
                    <input type="hidden" name="{{ $parameter }}" value="{{ $value }}">
                @endforeach

                <div class="modal-header">
                    <h5 class="modal-title" id="modal-crear-carrera-title">Crear carrera</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="nombre-carrera">Nombre de la carrera</label>
                        <input
                            id="nombre-carrera"
                            class="form-control @error('nombre_carrera') is-invalid @enderror"
                            type="text"
                            name="nombre_carrera"
                            maxlength="90"
                            value="{{ old('nombre_carrera') }}"
                            required
                        >
                        @error('nombre_carrera')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="unidad-academica">Unidad académica</label>
                        <input
                            id="unidad-academica"
                            class="form-control @error('unidad_academica') is-invalid @enderror"
                            type="text"
                            name="unidad_academica"
                            maxlength="45"
                            value="{{ old('unidad_academica') }}"
                            required
                        >
                        @error('unidad_academica')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="area-carrera">Área</label>
                        <select
                            id="area-carrera"
                            class="form-select @error('area') is-invalid @enderror"
                            name="area"
                            required
                        >
                            <option value="">Seleccione un área</option>
                            @foreach ($areasCarrera as $area)
                                <option value="{{ $area }}" @selected(old('area') === $area)>
                                    {{ ucfirst($area) }}
                                </option>
                            @endforeach
                        </select>
                        @error('area')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-0">
                        <label class="form-label" for="institucion-carrera">Institución</label>
                        <input
                            id="institucion-carrera"
                            class="form-control @error('institucion') is-invalid @enderror"
                            type="text"
                            name="institucion"
                            maxlength="90"
                            value="{{ old('institucion') }}"
                            required
                        >
                        @error('institucion')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn me-auto" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="ti ti-plus me-2" aria-hidden="true"></i>Crear carrera
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if ($tieneErroresCarrera)
        @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    const modalEl = document.getElementById('modal-crear-carrera');
                    if (modalEl && window.bootstrap) {
                        new bootstrap.Modal(modalEl).show();
                    }
                });
            </script>
        @endpush
    @endif
</x-layout.main>