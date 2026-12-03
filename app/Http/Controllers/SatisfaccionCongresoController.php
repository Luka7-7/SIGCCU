<?php

namespace App\Http\Controllers;

use App\Models\Congreso;
use App\Services\ConstanciaCongresoEligibility;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SatisfaccionCongresoController extends Controller
{
    private const OPCIONES = ['Excelente', 'Bueno', 'Regular', 'Malo', 'No aplica'];

    public function show(
        Request $request,
        Congreso $congreso,
        ConstanciaCongresoEligibility $eligibility
    ): View {
        abort_unless(
            $eligibility->canCompleteSatisfactionForm($request->user(), $congreso),
            404
        );

        $preguntas = DB::table('preguntas_satisfaccion')
            ->orderBy('seccion')
            ->orderBy('id')
            ->get();
        abort_if($preguntas->isEmpty(), 503, 'El formulario de satisfacción no está configurado.');

        return view('congresos.satisfaccion', [
            'congreso' => $congreso,
            'preguntas' => $preguntas,
            'completado' => $eligibility->hasCompletedSatisfactionForm($request->user(), $congreso),
            'opciones' => self::OPCIONES,
        ]);
    }

    public function store(
        Request $request,
        Congreso $congreso,
        ConstanciaCongresoEligibility $eligibility
    ): RedirectResponse {
        abort_unless(
            $eligibility->canCompleteSatisfactionForm($request->user(), $congreso),
            404
        );
        abort_if(
            $eligibility->hasCompletedSatisfactionForm($request->user(), $congreso),
            409,
            'El formulario de satisfacción ya fue enviado.'
        );

        $preguntas = DB::table('preguntas_satisfaccion')->orderBy('id')->get();
        abort_if($preguntas->isEmpty(), 503, 'El formulario de satisfacción no está configurado.');

        $rules = ['respuestas' => ['required', 'array']];
        foreach ($preguntas as $pregunta) {
            $key = 'respuestas.'.$pregunta->id;
            $required = $pregunta->obligatoria ? 'required' : 'nullable';

            if ($pregunta->tipo === 'Likert') {
                $rules[$key] = [$required, 'integer', 'between:1,5'];
            } elseif ($pregunta->tipo === 'NPS') {
                $rules[$key] = [$required, 'integer', 'between:0,10'];
            } elseif ($pregunta->tipo === 'Opcion unica') {
                $rules[$key] = [$required, 'string', Rule::in(self::OPCIONES)];
            } elseif ($pregunta->tipo === 'Opcion multiple') {
                $rules[$key] = [$required, 'array', $pregunta->obligatoria ? 'min:1' : 'nullable'];
                $rules[$key.'.*'] = ['string', 'distinct', Rule::in(self::OPCIONES)];
            } else {
                $rules[$key] = [$required, 'string', 'max:5000'];
            }
        }

        $data = $request->validate($rules);
        $respuestas = $data['respuestas'];
        $usuario = $request->user();
        $rows = [];

        foreach ($preguntas as $pregunta) {
            $value = $respuestas[$pregunta->id] ?? null;
            if ($value === null || $value === '') {
                continue;
            }

            $values = $pregunta->tipo === 'Opcion multiple' ? $value : [$value];
            foreach ($values as $answer) {
                $rows[] = [
                    'usuario_id' => $usuario->id,
                    'congreso_id' => $congreso->id,
                    'pregunta_id' => $pregunta->id,
                    'valor_num' => in_array($pregunta->tipo, ['Likert', 'NPS'], true)
                        ? (int) $answer
                        : null,
                    'opcion' => in_array($pregunta->tipo, ['Opcion unica', 'Opcion multiple'], true)
                        ? (string) $answer
                        : '',
                    'texto_abierto' => $pregunta->tipo === 'Abierta' ? (string) $answer : null,
                    'fecha_hora' => now(),
                ];
            }
        }

        DB::transaction(function () use ($usuario, $congreso, $rows): void {
            DB::table('respuestas_satisfaccion')
                ->where('usuario_id', $usuario->id)
                ->where('congreso_id', $congreso->id)
                ->delete();

            if ($rows !== []) {
                DB::table('respuestas_satisfaccion')->insert($rows);
            }
        });

        return redirect()
            ->route('congresos.index')
            ->with('status', 'El formulario de satisfacción se guardó correctamente.');
    }
}
