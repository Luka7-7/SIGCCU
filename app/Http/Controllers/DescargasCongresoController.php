<?php

namespace App\Http\Controllers;

use App\Models\Congreso;
use App\Services\BitacoraCongresoExcel;
use App\Services\ConstanciaCongresoEligibility;
use App\Services\ConstanciaCongresoPdf;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class DescargasCongresoController extends Controller
{
    public function constancia(
        Request $request,
        Congreso $congreso,
        ConstanciaCongresoPdf $pdf,
        ConstanciaCongresoEligibility $eligibility
    ): Response {
        $usuario = $request->user();
        abort_unless($eligibility->canDownloadCertificate($usuario, $congreso), 404);

        $filename = Str::slug($congreso->siglas.'-constancia-'.$usuario->matricula_numtrabajador).'.pdf';

        return response($pdf->generate($usuario, $congreso), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function attendanceSheet(Request $request, Congreso $congreso): Response
    {
        abort_unless(
            (int) $congreso->creador_id === (int) $request->user()->id
                || $congreso->inscripciones()
                    ->where('usuario_id', $request->user()->id)
                    ->whereIn('rol_congreso', ['organizador', 'organizador principal'])
                    ->exists(),
            404
        );

        $asistentes = DB::table('inscripciones_congresos as ic')
            ->join('usuarios as u', 'u.id', '=', 'ic.usuario_id')
            ->where('ic.congreso_id', $congreso->id)
            ->whereNotIn('ic.rol_congreso', ['organizador', 'organizador principal'])
            ->orderBy('u.apellidos')
            ->orderBy('u.nombres')
            ->get([
                'u.nombres',
                'u.apellidos',
                'u.matricula_numtrabajador',
            ]);

        return response()->view('docente.congresos.attendance-sheet', [
            'congreso' => $congreso,
            'asistentes' => $asistentes,
        ]);
    }

    public function bitacora(
        Request $request,
        Congreso $congreso,
        BitacoraCongresoExcel $excel
    ): Response {
        abort_unless(
            $request->user()->rol === 'docente',
            404
        );

        $actividadesInscritas = DB::table('inscripciones_conferencias_talleres as ia')
            ->join('conferencias_talleres as ct', 'ct.id', '=', 'ia.conferencia_taller_id')
            ->where('ct.congreso_id', $congreso->id)
            ->select([
                'ia.usuario_id',
                'ia.tipo_participacion',
                'ia.aceptado as actividad_aceptada',
                'ct.id as actividad_id',
                DB::raw('COALESCE(ct.nombre, ct.descripcion) as actividad'),
                'ct.tipo as tipo_actividad',
                'ct.fecha',
                'ct.hora_inicio',
                'ct.hora_fin',
            ]);

        $registros = DB::table('inscripciones_congresos as ic')
            ->join('usuarios as u', 'u.id', '=', 'ic.usuario_id')
            ->leftJoinSub($actividadesInscritas, 'ai', function (JoinClause $join): void {
                $join->on('ai.usuario_id', '=', 'u.id');
            })
            ->leftJoin('asistencias as a', function (JoinClause $join): void {
                $join->on('a.usuario_id', '=', 'u.id')
                    ->on('a.conferencia_taller_id', '=', 'ai.actividad_id')
                    ->where('a.Activo', true);
            })
            ->where('ic.congreso_id', $congreso->id)
            ->orderBy('u.apellidos')
            ->orderBy('u.nombres')
            ->orderBy('ai.fecha')
            ->orderBy('ai.hora_inicio')
            ->get([
                'u.nombres',
                'u.apellidos',
                'u.matricula_numtrabajador',
                'u.correo_electronico',
                'u.rol as rol_usuario',
                'ic.rol_congreso',
                'ic.aceptado as congreso_aceptado',
                'ai.actividad',
                'ai.tipo_actividad',
                'ai.fecha',
                'ai.hora_inicio',
                'ai.hora_fin',
                'ai.tipo_participacion',
                'ai.actividad_aceptada',
                'a.fecha_hora as fecha_hora_asistencia',
            ]);

        $rows = $registros->map(fn (object $registro): array => [
            trim($registro->nombres.' '.$registro->apellidos),
            $registro->matricula_numtrabajador ?? '',
            $registro->correo_electronico,
            ucfirst($registro->rol_usuario),
            $registro->rol_congreso ?? '',
            $registro->congreso_aceptado ? 'Sí' : 'No',
            $registro->actividad ?? 'Sin actividad inscrita',
            $registro->tipo_actividad ? ucfirst($registro->tipo_actividad) : '',
            $registro->fecha ?? '',
            $registro->hora_inicio ?? '',
            $registro->hora_fin ?? '',
            $registro->tipo_participacion ?? '',
            $registro->actividad_aceptada === null
                ? ''
                : ($registro->actividad_aceptada ? 'Sí' : 'No'),
            $registro->fecha_hora_asistencia ? 'Sí' : 'No',
            $registro->fecha_hora_asistencia ?? '',
        ]);

        $filename = Str::slug($congreso->siglas.'-bitacora').'.xls';

        return response($excel->generate([
            'Participante',
            'Matrícula / número de trabajador',
            'Correo electrónico',
            'Tipo de usuario',
            'Rol en el congreso',
            'Inscripción al congreso aceptada',
            'Actividad inscrita',
            'Tipo de actividad',
            'Fecha de actividad',
            'Hora de inicio',
            'Hora de fin',
            'Participación',
            'Inscripción a actividad aceptada',
            'Marcó asistencia',
            'Fecha y hora de asistencia',
        ], $rows), 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
