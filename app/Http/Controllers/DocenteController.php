<?php

namespace App\Http\Controllers;

use App\Models\Congreso;
use App\Models\InscripcionCongreso;
use App\Models\Propuesta;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class DocenteController extends Controller
{
    public function index(Request $request): View
    {
        return view('docente.dashboard', [
            'propuestas' => $request->user()
                ->propuestas()
                ->with('comentarios')
                ->orderByDesc('id')
                ->paginate(10),
            'congresos' => Congreso::query()
                ->where('creador_id', $request->user()->id)
                ->orWhereHas('inscripciones', fn ($query) => $query
                    ->where('usuario_id', $request->user()->id)
                    ->whereIn('rol_congreso', ['organizador', 'organizador principal']))
                ->orderByDesc('id')
                ->get(),
        ]);
    }

    public function createCongress(Request $request): View
    {
        $this->authorizeDocente($request);

        return view('docente.congresos.create');
    }

    public function storeCongress(Request $request): RedirectResponse
    {
        $this->authorizeDocente($request);

        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'siglas' => ['required', 'string', 'max:12'],
            'edicion' => ['required', 'integer', 'min:1'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'registro_abre' => ['required', 'date'],
            'registro_cierre' => ['required', 'date', 'after:registro_abre'],
            'descripcion' => ['required', 'string'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'minimo_talleres' => ['required', 'integer', 'min:0'],
            'minimo_conferencias' => ['required', 'integer', 'min:0'],
            'eje_tematico' => ['required', 'string', 'max:100'],
            'convocatoria' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'anexo_tecnico' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $data['registro_abre'] = Carbon::parse($data['registro_abre'])->format('Y-m-d H:i:s');
        $data['registro_cierre'] = Carbon::parse($data['registro_cierre'])->format('Y-m-d H:i:s');

        $documentPaths = [];
        foreach ([
            'logo' => ['logo_url', 'congresos/logos'],
            'convocatoria' => ['convocatoria_url', 'congresos/convocatorias'],
            'anexo_tecnico' => ['anexo_tecnico_url', 'congresos/anexos-tecnicos'],
        ] as $field => [$column, $directory]) {
            if (! $request->hasFile($field)) {
                continue;
            }

            $path = $request->file($field)->store($directory, 'public');
            if (! is_string($path)) {
                Storage::disk('public')->delete(array_values($documentPaths));
                throw new RuntimeException("No se pudo guardar el archivo de {$field}.");
            }
            $documentPaths[$column] = $path;
        }

        $created = false;
        try {
            $congreso = DB::transaction(function () use ($data, $documentPaths, $request): Congreso {
                $congreso = Congreso::query()->create(array_merge(
                    collect($data)->except(['logo', 'convocatoria', 'anexo_tecnico'])->all(),
                    $documentPaths,
                    ['creador_id' => $request->user()->id]
                ));

                InscripcionCongreso::query()->create([
                    'usuario_id' => $request->user()->id,
                    'congreso_id' => $congreso->id,
                    'fecha_hora_inscripcion' => now(),
                    'aceptado' => true,
                    'rol_congreso' => 'organizador',
                ]);

                return $congreso;
            });
            $created = true;
        } finally {
            if (! $created && $documentPaths !== []) {
                Storage::disk('public')->delete(array_values($documentPaths));
            }
        }

        return redirect()
            ->route('docente.congresos.organizers', $congreso)
            ->with('status', 'El congreso se creó. Ahora puedes configurar su equipo organizador.');
    }

    public function organizers(Request $request, Congreso $congreso): View
    {
        $this->authorizeCongressCreator($request, $congreso);

        return view('docente.congresos.organizers', [
            'congreso' => $congreso,
            'miembrosStaff' => $this->staffCandidatesQuery($congreso)
                ->whereDoesntHave('inscripcionesCongresos', fn ($query) => $query
                    ->where('congreso_id', $congreso->id)
                    ->whereIn('rol_congreso', ['asistente', 'ponente', 'asistente y/o ponente']))
                ->orderBy('apellidos')
                ->orderBy('nombres')
                ->get(),
            'rolesStaff' => $congreso->inscripciones()
                ->whereIn('rol_congreso', ['organizador', 'organizador principal'])
                ->pluck('rol_congreso', 'usuario_id')
                ->all(),
        ]);
    }

    public function updateOrganizers(Request $request, Congreso $congreso): RedirectResponse
    {
        $this->authorizeCongressCreator($request, $congreso);
        $rolesStaff = $this->validateOrganizerRoles($request, $congreso);

        if (! isset($rolesStaff[$request->user()->id])) {
            $rolesStaff[$request->user()->id] = 'organizador';
        }

        DB::transaction(function () use ($congreso, $rolesStaff): void {
            $conflictingEnrollment = $congreso->inscripciones()
                ->whereIn('usuario_id', array_keys($rolesStaff))
                ->whereIn('rol_congreso', ['asistente', 'ponente', 'asistente y/o ponente'])
                ->lockForUpdate()
                ->exists();

            if ($conflictingEnrollment) {
                throw ValidationException::withMessages([
                    'staff' => 'Un docente seleccionado ya está inscrito como participante.',
                ]);
            }

            $congreso->inscripciones()
                ->whereIn('rol_congreso', ['organizador', 'organizador principal'])
                ->delete();

            foreach ($rolesStaff as $usuarioId => $rol) {
                InscripcionCongreso::query()->updateOrCreate([
                    'usuario_id' => (int) $usuarioId,
                    'congreso_id' => $congreso->id,
                ], [
                    'fecha_hora_inscripcion' => now(),
                    'aceptado' => true,
                    'rol_congreso' => $rol,
                ]);
            }
        });

        return redirect()
            ->route('docente.congresos.activities', $congreso)
            ->with('status', 'El equipo organizador se actualizó correctamente.');
    }

    public function activities(Request $request, Congreso $congreso): View
    {
        $this->authorizeDocente($request);

        $busqueda = $request->query('buscar', '');
        $busqueda = is_string($busqueda) ? mb_substr(trim($busqueda), 0, 120) : '';
        $tipo = $request->query('tipo', '');
        $tipo = in_array($tipo, ['conferencia', 'taller'], true) ? $tipo : '';

        $totales = $congreso->conferenciasTalleres()
            ->selectRaw('tipo, COUNT(*) as total')
            ->groupBy('tipo')
            ->pluck('total', 'tipo');

        $actividades = $congreso->conferenciasTalleres()
            ->when($busqueda !== '', fn ($query) => $query->where(function ($query) use ($busqueda) {
                $query->where('descripcion', 'like', '%'.$busqueda.'%')
                    ->orWhere('nombre', 'like', '%'.$busqueda.'%')
                    ->orWhere('ubicacion', 'like', '%'.$busqueda.'%');
            }))
            ->when($tipo !== '', fn ($query) => $query->where('tipo', $tipo))
            ->orderBy('fecha')
            ->orderBy('hora_inicio')
            ->orderBy('id')
            ->paginate(6, ['*'], 'actividades_page')
            ->withQueryString()
            ->fragment('actividades');

        $esCreador = (int) $congreso->creador_id === (int) $request->user()->id;
        $puedeCrearSinPropuesta = $this->canCreateActivityWithoutProposal($request, $congreso);

        return view('docente.congresos.activities', [
            'congreso' => $congreso,
            'actividades' => $actividades,
            'totales' => $totales,
            'busqueda' => $busqueda,
            'tipo' => $tipo,
            'propuestas' => $congreso->propuestas()
                ->where('resumen_estado', 'Aceptado')
                ->orderByDesc('id')
                ->get(),
            'propuestasRevision' => $esCreador
                ? $congreso->propuestas()->with('usuario')->orderByDesc('id')->get()
                : collect(),
            'esCreador' => $esCreador,
            'puedeCrearSinPropuesta' => $puedeCrearSinPropuesta,
            'esOrganizador' => (int) $congreso->creador_id === (int) $request->user()->id
                || $congreso->inscripciones()
                    ->where('usuario_id', $request->user()->id)
                    ->whereIn('rol_congreso', ['organizador', 'organizador principal'])
                    ->exists(),
        ]);
    }

    public function storeActivity(Request $request, Congreso $congreso): RedirectResponse
    {
        $this->authorizeDocente($request);
        $puedeCrearSinPropuesta = $this->canCreateActivityWithoutProposal($request, $congreso);

        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['required', 'string', 'max:5000'],
            'tipo' => ['required', Rule::in(['conferencia', 'taller'])],
            'cupo' => ['required', 'integer', 'min:1'],
            'ubicacion' => ['required', 'string', 'max:100'],
            'fecha' => [
                'required',
                'date',
                'after_or_equal:'.$congreso->fecha_inicio->toDateString(),
                'before_or_equal:'.$congreso->fecha_fin->toDateString(),
            ],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i', 'after:hora_inicio'],
            'propuestas_id' => [
                Rule::requiredIf(! $puedeCrearSinPropuesta),
                'nullable',
                'integer',
                Rule::exists('propuestas', 'id')
                    ->where('congreso_id', $congreso->id)
                    ->where('resumen_estado', 'Aceptado'),
            ],
        ], [
            'nombre.required' => 'Escribe el nombre de la actividad.',
            'nombre.max' => 'El nombre no debe exceder 150 caracteres.',
            'descripcion.required' => 'Escribe la descripción de la actividad.',
            'descripcion.max' => 'La descripción no debe exceder 5000 caracteres.',
            'tipo.required' => 'Selecciona si es conferencia o taller.',
            'tipo.in' => 'El tipo de actividad seleccionado no es válido.',
            'cupo.required' => 'Indica el cupo de la actividad.',
            'cupo.min' => 'El cupo debe ser de al menos una persona.',
            'ubicacion.required' => 'Indica la ubicación de la actividad.',
            'fecha.after_or_equal' => 'La fecha debe estar dentro de las fechas del congreso.',
            'fecha.before_or_equal' => 'La fecha debe estar dentro de las fechas del congreso.',
            'hora_fin.after' => 'La hora de finalización debe ser posterior a la hora de inicio.',
            'propuestas_id.required' => 'Selecciona una propuesta aceptada de este congreso.',
            'propuestas_id.exists' => 'Selecciona una propuesta aceptada de este congreso.',
        ]);

        $congreso->conferenciasTalleres()->create($data);

        return redirect()
            ->route('docente.congresos.activities', $congreso)
            ->with('status', 'La conferencia o taller se habilitó correctamente.');
    }

    public function reviewProposal(Request $request, Congreso $congreso, Propuesta $propuesta): RedirectResponse
    {
        $this->authorizeCongressCreator($request, $congreso);
        abort_unless((int) $propuesta->congreso_id === (int) $congreso->id, 404);

        $data = $request->validate([
            'decision' => ['required', Rule::in(['Aceptado', 'Rechazado'])],
        ]);

        if (! in_array($propuesta->resumen_estado, ['Enviado', 'En revision'], true)) {
            throw ValidationException::withMessages([
                'decision' => 'Esta propuesta ya fue revisada.',
            ]);
        }

        $propuesta->update(['resumen_estado' => $data['decision']]);

        return redirect()
            ->route('docente.congresos.activities', $congreso)
            ->with('status', 'La propuesta fue '.mb_strtolower($data['decision']).' correctamente.');
    }

    private function authorizeDocente(Request $request): void
    {
        abort_unless($request->user()->rol === 'docente', 404);
    }

    private function authorizeCongressCreator(Request $request, Congreso $congreso): void
    {
        $this->authorizeDocente($request);
        abort_unless((int) $congreso->creador_id === (int) $request->user()->id, 404);
    }

    private function canCreateActivityWithoutProposal(Request $request, Congreso $congreso): bool
    {
        return (int) $congreso->creador_id === (int) $request->user()->id
            || $congreso->inscripciones()
                ->where('usuario_id', $request->user()->id)
                ->where('rol_congreso', 'organizador principal')
                ->exists();
    }

    private function staffCandidatesQuery(Congreso $congreso)
    {
        return Usuario::query()
            ->where('rol', 'docente')
            ->where('activo', true)
            ->where(function ($query) use ($congreso): void {
                $query->whereKey($congreso->creador_id)
                    ->orWhereHas('propuestas', fn ($propuestas) => $propuestas
                        ->where('congreso_id', $congreso->id))
                    ->orWhereHas('inscripcionesCongresos', fn ($inscripciones) => $inscripciones
                        ->where('congreso_id', $congreso->id)
                        ->where(function ($query): void {
                            $query->where('postulacion_staff', true)
                                ->orWhereIn('rol_congreso', ['comite', 'ponente', 'asistente y/o ponente']);
                        }))
                    ->orWhereHas('propuestas', fn ($propuestas) => $propuestas
                        ->whereHas('conferenciasTalleres', fn ($actividades) => $actividades
                            ->where('congreso_id', $congreso->id)));
            });
    }

    /**
     * @return array<int|string, string>
     */
    private function validateOrganizerRoles(Request $request, Congreso $congreso): array
    {
        $data = $request->validate([
            'staff' => ['nullable', 'array'],
            'staff.*' => ['nullable', Rule::in(['organizador', 'organizador principal'])],
        ]);
        $rolesStaff = array_filter(
            $data['staff'] ?? [],
            fn (?string $rol): bool => in_array($rol, ['organizador', 'organizador principal'], true)
        );
        $staffIds = array_map('intval', array_keys($rolesStaff));

        if (count($staffIds) !== count(array_unique($staffIds))) {
            throw ValidationException::withMessages([
                'staff' => 'No repitas miembros del equipo organizador.',
            ]);
        }
        if ($staffIds !== [] && $this->staffCandidatesQuery($congreso)
            ->whereIn('id', $staffIds)
            ->count() !== count(array_unique($staffIds))) {
            throw ValidationException::withMessages([
                'staff' => 'Selecciona únicamente docentes postulados como staff.',
            ]);
        }
        if (count(array_filter(
            $rolesStaff,
            fn (string $rol): bool => $rol === 'organizador principal'
        )) > 2) {
            throw ValidationException::withMessages([
                'staff' => 'Puedes elegir como máximo dos organizadores principales.',
            ]);
        }
        if ($staffIds !== [] && $congreso->inscripciones()
            ->whereIn('usuario_id', $staffIds)
            ->whereIn('rol_congreso', ['asistente', 'ponente', 'asistente y/o ponente'])
            ->exists()) {
            throw ValidationException::withMessages([
                'staff' => 'No puedes asignar como organizador a alguien ya inscrito como participante.',
            ]);
        }

        return $rolesStaff;
    }
}
