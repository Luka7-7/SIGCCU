<x-layout.main title="Administración · SIGCCU">
    <div class="container-xl py-4">
        <div class="page-header mb-4">
            <div class="page-pretitle">Panel administrativo</div>
            <h1 class="page-title">Usuarios y congresos</h1>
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

        <section class="card mb-4" aria-labelledby="usuarios-title">
            <div class="card-header">
                <h2 class="card-title mb-0" id="usuarios-title">Usuarios</h2>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('administracion.index') }}" class="row g-2 align-items-end" role="search" aria-label="Buscar y filtrar usuarios">
                    @foreach (request()->only(['congresos_buscar', 'congresos_estado', 'congresos_page']) as $parameter => $value)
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
                    <div class="col-auto"><button type="submit" class="btn btn-primary">Filtrar</button></div>
                    @if ($usuariosBusqueda !== '' || $usuariosRol !== '' || $usuariosEstado !== '')
                        <div class="col-auto">
                            <a class="btn btn-outline-secondary" href="{{ route('administracion.index', request()->only(['congresos_buscar', 'congresos_estado', 'congresos_page'])) }}">Limpiar</a>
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
                                        @foreach (request()->only(['usuarios_buscar', 'usuarios_rol', 'usuarios_estado', 'usuarios_page', 'congresos_buscar', 'congresos_estado', 'congresos_page']) as $parameter => $value)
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
            <x-pagination :paginator="$usuarios" label="Paginación de usuarios" />
        </section>

        <section class="card mb-4" aria-labelledby="carreras-title">
            <div class="card-header d-flex align-items-center">
                <h2 class="card-title mb-0" id="carreras-title">Carreras</h2>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('administracion.carreras.store') }}" class="row g-2 align-items-end mb-3">
                    @csrf
                    @foreach (request()->only(['usuarios_buscar', 'usuarios_rol', 'usuarios_estado', 'usuarios_page', 'congresos_buscar', 'congresos_estado', 'congresos_page', 'carreras_buscar', 'carreras_estado', 'carreras_page']) as $parameter => $value)
                        <input type="hidden" name="{{ $parameter }}" value="{{ $value }}">
                    @endforeach
                    <div class="col-12 col-md">
                        <label class="form-label" for="nombre-carrera">Nombre de la carrera</label>
                        <input id="nombre-carrera" class="form-control" type="text" name="nombre_carrera" maxlength="90" value="{{ old('nombre_carrera') }}" required>
                    </div>
                    <div class="col-12 col-md">
                        <label class="form-label" for="unidad-academica">Unidad académica</label>
                        <input id="unidad-academica" class="form-control" type="text" name="unidad_academica" maxlength="45" value="{{ old('unidad_academica') }}" required>
                    </div>
                    <div class="col-12 col-md">
                        <label class="form-label" for="area-carrera">Área</label>
                        <select id="area-carrera" class="form-select" name="area" required>
                            <option value="">Seleccione un área</option>
                            @foreach ($areasCarrera as $area)
                                <option value="{{ $area }}" @selected(old('area') === $area)>
                                    {{ ucfirst($area) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md">
                        <label class="form-label" for="institucion-carrera">Institución</label>
                        <input id="institucion-carrera" class="form-control" type="text" name="institucion" maxlength="90" value="{{ old('institucion') }}" required>
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-primary">Crear carrera</button>
                    </div>
                </form>

                <form method="GET" action="{{ route('administracion.index') }}" class="row g-2 align-items-end" role="search" aria-label="Buscar y filtrar carreras">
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
                    <div class="col-auto"><button type="submit" class="btn btn-primary">Filtrar</button></div>
                    @if ($carrerasBusqueda !== '' || $carrerasEstado !== '')
                        <div class="col-auto">
                            <a class="btn btn-outline-secondary" href="{{ route('administracion.index', request()->only(['usuarios_buscar', 'usuarios_rol', 'usuarios_estado', 'usuarios_page', 'congresos_buscar', 'congresos_estado', 'congresos_page'])) }}">Limpiar</a>
                        </div>
                    @endif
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
                                            @foreach (request()->only(['usuarios_buscar', 'usuarios_rol', 'usuarios_estado', 'usuarios_page', 'congresos_buscar', 'congresos_estado', 'congresos_page', 'carreras_buscar', 'carreras_estado', 'carreras_page']) as $parameter => $value)
                                                <input type="hidden" name="{{ $parameter }}" value="{{ $value }}">
                                            @endforeach
                                            <button type="submit" class="btn btn-sm btn-outline-success">Dar de alta</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('administracion.carreras.delete', $carrera) }}">
                                            @csrf
                                            @method('DELETE')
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
            <x-pagination :paginator="$carreras" label="Paginación de carreras" />
        </section>

        <section class="card" aria-labelledby="congresos-title">
            <div class="card-header">
                <h2 class="card-title mb-0" id="congresos-title">Congresos</h2>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('administracion.index') }}" class="row g-2 align-items-end" role="search" aria-label="Buscar y filtrar congresos">
                    @foreach (request()->only(['usuarios_buscar', 'usuarios_rol', 'usuarios_estado', 'usuarios_page']) as $parameter => $value)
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
                    <div class="col-auto"><button type="submit" class="btn btn-primary">Filtrar</button></div>
                    @if ($congresosBusqueda !== '' || $congresosEstado !== '')
                        <div class="col-auto">
                            <a class="btn btn-outline-secondary" href="{{ route('administracion.index', request()->only(['usuarios_buscar', 'usuarios_rol', 'usuarios_estado', 'usuarios_page'])) }}">Limpiar</a>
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
                                            @foreach (request()->only(['usuarios_buscar', 'usuarios_rol', 'usuarios_estado', 'usuarios_page', 'congresos_buscar', 'congresos_estado', 'congresos_page']) as $parameter => $value)
                                                <input type="hidden" name="{{ $parameter }}" value="{{ $value }}">
                                            @endforeach
                                            <button type="submit" class="btn btn-sm btn-outline-success">Dar de alta</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('administracion.congresos.delete', $congreso) }}">
                                            @csrf
                                            @method('DELETE')
                                            @foreach (request()->only(['usuarios_buscar', 'usuarios_rol', 'usuarios_estado', 'usuarios_page', 'congresos_buscar', 'congresos_estado', 'congresos_page']) as $parameter => $value)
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
            <x-pagination :paginator="$congresos" label="Paginación de congresos" />
        </section>
    </div>
</x-layout.main>
