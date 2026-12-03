<?php

namespace App\Http\Controllers;

use App\Models\Congreso;
use App\Models\InscripcionConferenciaTaller;
use App\Models\Usuario;
use App\Services\ConstanciaCongresoEligibility;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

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
            $congreso->puede_completar_satisfaccion = $puedeCompletarSatisfaccion;
            $congreso->satisfaccion_completada = $satisfaccionCompletada;
            $congreso->puede_descargar_constancia = $satisfaccionCompletada;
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
        ], [
            'actividades.*.exists' => 'Selecciona únicamente actividades de este congreso.',
        ]);
        $actividadIds = array_map('intval', $data['actividades'] ?? []);
        $actividades = $congreso->conferenciasTalleres()
            ->whereIn('id', $actividadIds)
            ->get();

        $conferenciasSeleccionadas = $actividades->where('tipo', 'conferencia')->count();
        $talleresSeleccionados = $actividades->where('tipo', 'taller')->count();
        $erroresMinimos = [];

        if ($conferenciasSeleccionadas < $congreso->minimo_conferencias) {
            $erroresMinimos[] = sprintf(
                'Selecciona al menos %d conferencia(s); seleccionaste %d.',
                $congreso->minimo_conferencias,
                $conferenciasSeleccionadas
            );
        }

        if ($talleresSeleccionados < $congreso->minimo_talleres) {
            $erroresMinimos[] = sprintf(
                'Selecciona al menos %d taller(es); seleccionaste %d.',
                $congreso->minimo_talleres,
                $talleresSeleccionados
            );
        }

        if ($erroresMinimos !== []) {
            throw ValidationException::withMessages(['actividades' => $erroresMinimos]);
        }

        DB::transaction(function () use ($usuario, $congreso, $actividadIds): void {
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
                        'actividades' => "Ya no hay lugares disponibles para: {$actividad->descripcion}.",
                    ]);
                }
            }

            $usuario->inscripcionesCongresos()->create([
                'congreso_id' => $congreso->id,
                'fecha_hora_inscripcion' => now(),
                'rol_congreso' => 'asistente',
            ]);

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

        return redirect()
            ->route('congresos.index')
            ->with('status', 'Tu inscripción al congreso y a las actividades seleccionadas se registró correctamente.');
    }

    private function authorizeEligibleCongress(Usuario $usuario, Congreso $congreso): void
    {
        abort_if(! in_array($usuario->rol, ['alumno', 'externo', 'docente'], true), 404);
    }
}
