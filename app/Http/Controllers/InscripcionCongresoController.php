<?php

namespace App\Http\Controllers;

use App\Models\Congreso;
use App\Models\InscripcionConferenciaTaller;
use App\Models\Propuesta;
use App\Models\Usuario;
use App\Services\ConstanciaCongresoEligibility;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class InscripcionCongresoController extends Controller
{
    public function index(Request $request, ConstanciaCongresoEligibility $eligibility): View
    {
        $usuario = $request->user();
        $congresos = Congreso::query()
            ->withCount([
                'inscripciones as usuario_inscrito' => fn ($inscripciones) => $inscripciones
                    ->where('usuario_id', $usuario->id),
                'conferenciasTalleres as usuario_asistio_actividad' => fn ($actividades) => $actividades
                    ->whereHas('asistencias', fn ($asistencias) => $asistencias
                        ->where('usuario_id', $usuario->id)
                        ->where('Activo', true)),
            ])
            ->with([
                'inscripciones' => fn ($inscripciones) => $inscripciones
                    ->where('usuario_id', $usuario->id),
            ])
            ->with([
                'conferenciasTalleres' => fn ($actividades) => $actividades
                    ->whereHas(
                        'inscripciones',
                        fn ($inscripciones) => $inscripciones->where('usuario_id', $usuario->id)
                    )
                    ->orderBy('fecha')
                    ->orderBy('hora_inicio'),
            ])
            ->orderBy('fecha_inicio')
            ->get();

        foreach ($congresos as $congreso) {
            $puedeCompletarSatisfaccion = $eligibility
                ->canCompleteSatisfactionForm($usuario, $congreso);
            $satisfaccionCompletada = $puedeCompletarSatisfaccion
                && $eligibility->hasCompletedSatisfactionForm($usuario, $congreso);
            $inscripcionUsuario = $congreso->inscripciones
                ->first(fn ($inscripcion) => (int) $inscripcion->usuario_id === (int) $usuario->id);
            $congreso->puede_completar_satisfaccion = $puedeCompletarSatisfaccion;
            $congreso->satisfaccion_completada = $satisfaccionCompletada;
            $congreso->puede_descargar_constancia = $satisfaccionCompletada;
            $congreso->postulacion_staff = (bool) ($inscripcionUsuario?->postulacion_staff ?? false);
        }

        return view('congresos.inscripciones', compact('congresos', 'usuario'));
    }

    public function activities(Request $request, Congreso $congreso): View
    {
        $this->authorizeEligibleCongress($request->user(), $congreso);
        $usuario = $request->user();
        $yaInscritoCongreso = $usuario->inscripcionesCongresos()
            ->where('congreso_id', $congreso->id)
            ->exists();
        $consultaActividades = $congreso->conferenciasTalleres()
            ->withCount('inscripciones')
            ->orderBy('fecha')
            ->orderBy('hora_inicio');

        if ($yaInscritoCongreso) {
            $consultaActividades->whereHas(
                'inscripciones',
                fn ($inscripciones) => $inscripciones->where('usuario_id', $usuario->id)
            );
        }

        $actividades = $consultaActividades->get();
        $actividadesInscritas = $usuario->inscripcionesConferenciasTalleres()
            ->whereIn('conferencia_taller_id', $actividades->modelKeys())
            ->pluck('conferencia_taller_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        return view('congresos.actividades', compact(
            'congreso',
            'actividades',
            'actividadesInscritas',
            'yaInscritoCongreso',
            'usuario'
        ));
    }

    public function store(Request $request, Congreso $congreso): RedirectResponse
    {
        /** @var Usuario $usuario */
        $usuario = $request->user();
        $this->authorizeEligibleCongress($usuario, $congreso);

        if (now()->lt($congreso->registro_abre) || now()->gt($congreso->registro_cierre)) {
            throw ValidationException::withMessages([
                'congreso' => 'El periodo de inscripción de este congreso no está abierto.',
            ]);
        }

        if ($usuario->inscripcionesCongresos()->where('congreso_id', $congreso->id)->exists()) {
            throw ValidationException::withMessages([
                'congreso' => 'Ya confirmaste tu inscripción; no es posible cambiar las actividades seleccionadas.',
            ]);
        }

        $data = $request->validate([
            'actividades' => ['nullable', 'array'],
            'actividades.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('conferencias_talleres', 'id')
                    ->where('congreso_id', $congreso->id),
            ],
            'enviar_propuesta' => ['nullable', 'boolean'],
            'tipo_propuesta' => ['nullable', Rule::requiredIf($request->boolean('enviar_propuesta')), Rule::in(['conferencia', 'taller'])],
            'titulo_propuesta' => ['nullable', 'string', 'max:150', Rule::requiredIf($request->boolean('enviar_propuesta'))],
            'resumen_propuesta' => ['nullable', 'file', 'mimes:pdf', 'max:10240', Rule::requiredIf($request->boolean('enviar_propuesta'))],
            'extenso_propuesta' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ], [
            'actividades.*.exists' => 'Selecciona únicamente actividades de este congreso.',
            'tipo_propuesta.required' => 'Selecciona si la propuesta es conferencia o taller.',
            'titulo_propuesta.required' => 'Escribe el título de la propuesta.',
            'resumen_propuesta.required' => 'Adjunta el resumen PDF de la propuesta.',
        ]);
        $actividadIds = array_map('intval', $data['actividades'] ?? []);
        $actividades = $congreso->conferenciasTalleres()
            ->whereIn('id', $actividadIds)
            ->get();

        $conferenciasSeleccionadas = $actividades->where('tipo', 'conferencia')->count();
        $talleresSeleccionados = $actividades->where('tipo', 'taller')->count();
        $erroresMinimos = [];

        if ($usuario->rol !== 'docente' && $conferenciasSeleccionadas < $congreso->minimo_conferencias) {
            $erroresMinimos[] = sprintf(
                'Selecciona al menos %d conferencia(s); seleccionaste %d.',
                $congreso->minimo_conferencias,
                $conferenciasSeleccionadas
            );
        }

        if ($usuario->rol !== 'docente' && $talleresSeleccionados < $congreso->minimo_talleres) {
            $erroresMinimos[] = sprintf(
                'Selecciona al menos %d taller(es); seleccionaste %d.',
                $congreso->minimo_talleres,
                $talleresSeleccionados
            );
        }

        if ($erroresMinimos !== []) {
            throw ValidationException::withMessages(['actividades' => $erroresMinimos]);
        }

        $documentPaths = [];
        if ($usuario->rol === 'docente' && $request->boolean('enviar_propuesta')) {
            foreach ([
                'resumen_propuesta' => ['resumen_url', 'propuestas/resumen'],
                'extenso_propuesta' => ['extenso_url', 'propuestas/extenso'],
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
        }

        try {
            DB::transaction(function () use ($usuario, $congreso, $actividadIds, $request, $data, $documentPaths): void {
            Usuario::query()
                ->whereKey($usuario->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($usuario->inscripcionesCongresos()->where('congreso_id', $congreso->id)->exists()) {
                throw ValidationException::withMessages([
                    'congreso' => 'Ya confirmaste tu inscripción; no es posible cambiar las actividades seleccionadas.',
                ]);
            }

            $actividadesSeleccionadas = $congreso->conferenciasTalleres()
                ->whereIn('id', $actividadIds)
                ->lockForUpdate()
                ->get();

            foreach ($actividadesSeleccionadas as $actividad) {
                $yaInscrito = $actividad->inscripciones()
                    ->where('usuario_id', $usuario->id)
                    ->exists();
                $lugaresOcupados = $actividad->inscripciones()
                    ->count();

                if (! $yaInscrito && $lugaresOcupados >= $actividad->cupo) {
                    throw ValidationException::withMessages([
                        'actividades' => 'Ya no hay lugares disponibles para: '.($actividad->nombre ?: $actividad->descripcion).'.',
                    ]);
                }
            }

            $usuario->inscripcionesCongresos()->create([
                'congreso_id' => $congreso->id,
                'fecha_hora_inscripcion' => now(),
                'rol_congreso' => 'asistente',
            ]);

            if ($usuario->rol === 'docente' && $request->boolean('enviar_propuesta')) {
                Propuesta::query()->create([
                    'resumen_url' => $documentPaths['resumen_url'],
                    'extenso_url' => $documentPaths['extenso_url'] ?? null,
                    'resumen_estado' => 'Enviado',
                    'usuario_id' => $usuario->id,
                    'congreso_id' => $congreso->id,
                    'tipo_actividad' => $data['tipo_propuesta'],
                    'titulo' => $data['titulo_propuesta'],
                ]);
            }

            foreach ($actividadesSeleccionadas as $actividad) {
                InscripcionConferenciaTaller::query()->firstOrCreate(
                    [
                        'usuario_id' => $usuario->id,
                        'conferencia_taller_id' => $actividad->id,
                    ],
                    [
                        'fecha_hora_inscripcion' => now(),
                        'tipo_participacion' => 'asistente',
                    ]
                );
            }
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete(array_values($documentPaths));
            throw $exception;
        }

        return redirect()
            ->route('congresos.index')
            ->with('status', 'Tu inscripción al congreso y a las actividades seleccionadas se registró correctamente.');
    }

    public function submitStaffApplication(Request $request, Congreso $congreso): RedirectResponse
    {
        /** @var Usuario $usuario */
        $usuario = $request->user();

        abort_if($usuario->rol !== 'docente', 404);

        $inscripcion = $usuario->inscripcionesCongresos()
            ->where('congreso_id', $congreso->id)
            ->first();

        abort_unless($inscripcion !== null, 403);

        $inscripcion->update(['postulacion_staff' => true]);

        return redirect()
            ->route('congresos.index')
            ->with('status', 'Tu postulación como organizador fue enviada.');
    }

    public function submitProposal(Request $request, Congreso $congreso): RedirectResponse
    {
        /** @var Usuario $usuario */
        $usuario = $request->user();

        abort_if($usuario->rol !== 'docente', 404);
        abort_unless(
            $usuario->inscripcionesCongresos()
                ->where('congreso_id', $congreso->id)
                ->exists(),
            403
        );

        $data = $request->validate([
            'tipo_actividad' => ['required', Rule::in(['conferencia', 'taller'])],
            'titulo' => ['required', 'string', 'max:150'],
            'resumen_propuesta' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'extenso_propuesta' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ], [
            'tipo_actividad.required' => 'Selecciona si la propuesta es conferencia o taller.',
            'titulo.required' => 'Escribe el título de la propuesta.',
            'resumen_propuesta.required' => 'Adjunta el resumen PDF de la propuesta.',
        ]);

        $documentPaths = [];
        try {
            foreach ([
                'resumen_propuesta' => ['resumen_url', 'propuestas/resumen'],
                'extenso_propuesta' => ['extenso_url', 'propuestas/extenso'],
            ] as $field => [$column, $directory]) {
                if (! $request->hasFile($field)) {
                    continue;
                }

                $path = $request->file($field)->store($directory, 'public');
                if (! is_string($path)) {
                    throw new RuntimeException("No se pudo guardar el archivo de {$field}.");
                }
                $documentPaths[$column] = $path;
            }

            Propuesta::query()->create([
                'resumen_url' => $documentPaths['resumen_url'],
                'extenso_url' => $documentPaths['extenso_url'] ?? null,
                'resumen_estado' => 'Enviado',
                'usuario_id' => $usuario->id,
                'congreso_id' => $congreso->id,
                'tipo_actividad' => $data['tipo_actividad'],
                'titulo' => $data['titulo'],
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete(array_values($documentPaths));
            throw $exception;
        }

        return redirect()
            ->route('congresos.activities', $congreso)
            ->with('status', 'Tu propuesta de actividad fue enviada correctamente.');
    }

    private function authorizeEligibleCongress(Usuario $usuario, Congreso $congreso): void
    {
        abort_if(! in_array($usuario->rol, ['alumno', 'externo', 'docente'], true), 404);
    }
}
