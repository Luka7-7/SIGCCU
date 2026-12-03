<x-layout.main title="Crear congreso · SIGCCU">
    <div class="container-xl py-4">
        <div class="page-header mb-4">
            <div class="page-pretitle">Docente</div>
            <h1 class="page-title">Crear congreso</h1>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('docente.congresos.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="card mb-4">
                <div class="card-header"><h2 class="card-title">Datos del congreso</h2></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label" for="nombre">Nombre</label>
                            <input class="form-control" id="nombre" name="nombre" maxlength="120" required value="{{ old('nombre') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="siglas">Siglas</label>
                            <input class="form-control" id="siglas" name="siglas" maxlength="12" required value="{{ old('siglas') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="edicion">Edición</label>
                            <input class="form-control" id="edicion" name="edicion" type="number" min="1" required value="{{ old('edicion', 1) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="fecha_inicio">Fecha de inicio</label>
                            <input class="form-control" id="fecha_inicio" name="fecha_inicio" type="date" required value="{{ old('fecha_inicio') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="fecha_fin">Fecha de término</label>
                            <input class="form-control" id="fecha_fin" name="fecha_fin" type="date" required value="{{ old('fecha_fin') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="registro_abre">Apertura de registro</label>
                            <input class="form-control" id="registro_abre" name="registro_abre" type="datetime-local" required value="{{ old('registro_abre') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="registro_cierre">Cierre de registro</label>
                            <input class="form-control" id="registro_cierre" name="registro_cierre" type="datetime-local" required value="{{ old('registro_cierre') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="descripcion">Descripción</label>
                            <textarea class="form-control" id="descripcion" name="descripcion" rows="4" required>{{ old('descripcion') }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="eje_tematico">Eje temático</label>
                            <input class="form-control" id="eje_tematico" name="eje_tematico" maxlength="100" required value="{{ old('eje_tematico') }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="minimo_conferencias">Mínimo de conferencias</label>
                            <input class="form-control" id="minimo_conferencias" name="minimo_conferencias" type="number" min="0" required value="{{ old('minimo_conferencias', 0) }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="minimo_talleres">Mínimo de talleres</label>
                            <input class="form-control" id="minimo_talleres" name="minimo_talleres" type="number" min="0" required value="{{ old('minimo_talleres', 0) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="logo">Logo (imagen, opcional)</label>
                            <input class="form-control" id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp,.png,.jpg,.jpeg,.webp">
                            <small class="form-hint">PNG, JPG o WEBP; tamaño máximo: 5 MB.</small>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="convocatoria">Documento de convocatoria (PDF, opcional)</label>
                            <input class="form-control" id="convocatoria" name="convocatoria" type="file" accept="application/pdf,.pdf">
                            <small class="form-hint">Tamaño máximo: 10 MB.</small>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="anexo_tecnico">Documento de anexo técnico (PDF, opcional)</label>
                            <input class="form-control" id="anexo_tecnico" name="anexo_tecnico" type="file" accept="application/pdf,.pdf">
                            <small class="form-hint">Tamaño máximo: 10 MB.</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2">
                <button class="btn btn-primary" type="submit">Crear congreso y continuar</button>
                <a class="btn btn-outline-secondary" href="{{ route('docente.dashboard') }}">Cancelar</a>
            </div>
        </form>
    </div>
</x-layout.main>
