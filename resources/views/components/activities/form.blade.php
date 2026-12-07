@props(['congreso'])
<div class="row g-3">
    <div class="col-12">
        <label for="activity-tipo" class="form-label required">Tipo de actividad</label>
        <select id="activity-tipo" name="tipo" class="form-select @error('tipo') is-invalid @enderror" required @error('tipo') aria-invalid="true" aria-describedby="activity-error-tipo" @enderror>
            <option value="">Selecciona un tipo</option>
            @foreach (['conferencia' => 'Conferencia', 'taller' => 'Taller'] as $value => $label)
                <option value="{{ $value }}" @selected(old('tipo') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('tipo')<div class="invalid-feedback" id="activity-error-tipo">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <label for="activity-nombre" class="form-label required">Nombre de la actividad</label>
        <input id="activity-nombre" name="nombre" type="text" class="form-control @error('nombre') is-invalid @enderror" value="{{ old('nombre') }}" maxlength="150" required @error('nombre') aria-invalid="true" aria-describedby="activity-error-nombre" @enderror>
        @error('nombre')<div class="invalid-feedback" id="activity-error-nombre">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <label for="activity-descripcion" class="form-label required">Descripción</label>
        <textarea id="activity-descripcion" name="descripcion" class="form-control @error('descripcion') is-invalid @enderror" rows="4" maxlength="5000" required @error('descripcion') aria-invalid="true" aria-describedby="activity-error-descripcion" @enderror>{{ old('descripcion') }}</textarea>
        @error('descripcion')<div class="invalid-feedback" id="activity-error-descripcion">{{ $message }}</div>@enderror
    </div>
    @foreach ([['name' => 'ubicacion', 'label' => 'Ubicación', 'type' => 'text', 'class' => 'col-md-8'], ['name' => 'cupo', 'label' => 'Cupo', 'type' => 'number', 'class' => 'col-md-4'], ['name' => 'fecha', 'label' => 'Fecha', 'type' => 'date', 'class' => 'col-12'], ['name' => 'hora_inicio', 'label' => 'Hora de inicio', 'type' => 'time', 'class' => 'col-sm-6'], ['name' => 'hora_fin', 'label' => 'Hora de fin', 'type' => 'time', 'class' => 'col-sm-6']] as $field)
        <div class="col-12 {{ $field['class'] }}">
            <label for="activity-{{ $field['name'] }}" class="form-label required">{{ $field['label'] }}</label>
            <input id="activity-{{ $field['name'] }}" name="{{ $field['name'] }}" type="{{ $field['type'] }}" class="form-control {{ $errors->has($field['name']) ? 'is-invalid' : '' }}" value="{{ old($field['name']) }}" required
                @if ($field['name'] === 'ubicacion') maxlength="100" @endif
                @if ($field['name'] === 'cupo') min="1" step="1" @endif
                @if ($field['name'] === 'fecha') min="{{ $congreso->fecha_inicio->toDateString() }}" max="{{ $congreso->fecha_fin->toDateString() }}" @endif
                @if ($errors->has($field['name'])) aria-invalid="true" aria-describedby="activity-error-{{ $field['name'] }}" @endif>
            @error($field['name'])<div class="invalid-feedback" id="activity-error-{{ $field['name'] }}">{{ $message }}</div>@enderror
        </div>
    @endforeach
</div>
