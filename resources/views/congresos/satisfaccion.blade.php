<x-layout.main title="Satisfacción del congreso · SIGCCU">
    <div class="container-xl py-4">
        <div class="page-pretitle">{{ $congreso->siglas }}</div>
        <h1 class="page-title">Evaluación de satisfacción</h1>
        <p class="text-secondary">{{ $congreso->nombre }}</p>

        @if ($completado)
            <div class="alert alert-success" role="status">
                Ya completaste el formulario. Tu constancia está disponible en la lista de congresos.
            </div>
            <a class="btn btn-primary" href="{{ route('congresos.index') }}">Volver a congresos</a>
        @else
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('congresos.satisfaccion.store', $congreso) }}">
                @csrf
                @foreach ($preguntas as $pregunta)
                    <fieldset class="card mb-3">
                        <div class="card-body">
                            <legend class="h3">{{ $pregunta->seccion }}</legend>
                            <p>{{ $pregunta->pregunta }} @if ($pregunta->obligatoria)<span class="text-danger">*</span>@endif</p>
                            @if ($pregunta->tipo === 'Likert')
                                <div class="d-flex flex-wrap gap-3">
                                    @foreach (range(1, 5) as $valor)
                                        <label class="form-check">
                                            <input class="form-check-input" type="radio" name="respuestas[{{ $pregunta->id }}]" value="{{ $valor }}" @checked(old('respuestas.'.$pregunta->id) == $valor) @required($pregunta->obligatoria)>
                                            <span class="form-check-label">{{ $valor }}{{ $valor === 1 ? ' · Muy insatisfecho' : ($valor === 5 ? ' · Muy satisfecho' : '') }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            @elseif ($pregunta->tipo === 'NPS')
                                <div class="d-flex flex-wrap gap-2">
                                    @foreach (range(0, 10) as $valor)
                                        <label class="form-check">
                                            <input class="form-check-input" type="radio" name="respuestas[{{ $pregunta->id }}]" value="{{ $valor }}" @checked(old('respuestas.'.$pregunta->id) == $valor) @required($pregunta->obligatoria)>
                                            <span class="form-check-label">{{ $valor }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            @elseif ($pregunta->tipo === 'Opcion unica')
                                <div class="d-flex flex-wrap gap-3">
                                    @foreach ($opciones as $opcion)
                                        <label class="form-check">
                                            <input class="form-check-input" type="radio" name="respuestas[{{ $pregunta->id }}]" value="{{ $opcion }}" @checked(old('respuestas.'.$pregunta->id) === $opcion) @required($pregunta->obligatoria)>
                                            <span class="form-check-label">{{ $opcion }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            @elseif ($pregunta->tipo === 'Opcion multiple')
                                @foreach ($opciones as $opcion)
                                    <label class="form-check">
                                        <input class="form-check-input" type="checkbox" name="respuestas[{{ $pregunta->id }}][]" value="{{ $opcion }}" @checked(in_array($opcion, (array) old('respuestas.'.$pregunta->id, []), true))>
                                        <span class="form-check-label">{{ $opcion }}</span>
                                    </label>
                                @endforeach
                            @else
                                <textarea class="form-control" name="respuestas[{{ $pregunta->id }}]" rows="3" maxlength="5000" @required($pregunta->obligatoria)>{{ old('respuestas.'.$pregunta->id) }}</textarea>
                            @endif
                        </div>
                    </fieldset>
                @endforeach
                <button class="btn btn-primary" type="submit">Enviar evaluación</button>
            </form>
        @endif
    </div>
</x-layout.main>
