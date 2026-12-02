<?php

namespace App\Http\Controllers;

use App\Models\Congreso;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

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
        ]);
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
                    ->orWhere('ubicacion', 'like', '%'.$busqueda.'%');
            }))
            ->when($tipo !== '', fn ($query) => $query->where('tipo', $tipo))
            ->orderBy('fecha')
            ->orderBy('hora_inicio')
            ->orderBy('id')
            ->paginate(6, ['*'], 'actividades_page')
            ->withQueryString()
            ->fragment('actividades');

        return view('docente.congresos.activities', [
            'congreso' => $congreso,
            'actividades' => $actividades,
            'totales' => $totales,
            'busqueda' => $busqueda,
            'tipo' => $tipo,
            'propuestas' => $request->user()->propuestas()->orderByDesc('id')->get(),
        ]);
    }

    public function storeActivity(Request $request, Congreso $congreso): RedirectResponse
    {
        $this->authorizeDocente($request);

        $data = $request->validate([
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
                'required',
                'integer',
                Rule::exists('propuestas', 'id')->where('usuario_id', $request->user()->id),
            ],
        ], [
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
            'propuestas_id.required' => 'Selecciona la propuesta relacionada con la actividad.',
            'propuestas_id.exists' => 'Selecciona una de tus propuestas.',
        ]);

        $congreso->conferenciasTalleres()->create($data);

        return redirect()
            ->route('docente.congresos.activities', $congreso)
            ->with('status', 'La conferencia o taller se habilitó correctamente.');
    }

    private function authorizeDocente(Request $request): void
    {
        abort_unless($request->user()->rol === 'docente', 404);
    }
}
