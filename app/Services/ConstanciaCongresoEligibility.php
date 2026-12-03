<?php

namespace App\Services;

use App\Models\Congreso;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;

class ConstanciaCongresoEligibility
{
    public function isParticipant(Usuario $usuario, Congreso $congreso): bool
    {
        return $congreso->inscripciones()
            ->where('usuario_id', $usuario->id)
            ->whereIn('rol_congreso', ['asistente', ' ponente'])
            ->exists();
    }

    public function hasAttendedAllActivities(Usuario $usuario, Congreso $congreso): bool
    {
        $attendance = DB::table('inscripciones_conferencias_talleres as ia')
            ->join('conferencias_talleres as ct', 'ct.id', '=', 'ia.conferencia_taller_id')
            ->leftJoin('asistencias as a', function ($join) use ($usuario): void {
                $join->on('a.conferencia_taller_id', '=', 'ia.conferencia_taller_id')
                    ->where('a.usuario_id', '=', $usuario->id)
                    ->where('a.Activo', '=', true);
            })
            ->where('ia.usuario_id', $usuario->id)
            ->where('ct.congreso_id', $congreso->id)
            ->selectRaw('COUNT(*) as total, COUNT(a.conferencia_taller_id) as asistidas')
            ->first();

        return $attendance !== null
            && (int) $attendance->total > 0
            && (int) $attendance->total === (int) $attendance->asistidas;
    }

    public function hasCompletedSatisfactionForm(Usuario $usuario, Congreso $congreso): bool
    {
        $requiredQuestionIds = DB::table('preguntas_satisfaccion')
            ->where('obligatoria', true)
            ->pluck('id');

        return $requiredQuestionIds->isNotEmpty()
            && DB::table('respuestas_satisfaccion')
                ->where('usuario_id', $usuario->id)
                ->where('congreso_id', $congreso->id)
                ->whereIn('pregunta_id', $requiredQuestionIds)
                ->distinct()
                ->count('pregunta_id') === $requiredQuestionIds->count();
    }

    public function canCompleteSatisfactionForm(Usuario $usuario, Congreso $congreso): bool
    {
        return $this->isParticipant($usuario, $congreso)
            && now()->toDateString() > $congreso->fecha_fin->toDateString()
            && $this->hasAttendedAllActivities($usuario, $congreso);
    }

    public function canDownloadCertificate(Usuario $usuario, Congreso $congreso): bool
    {
        return $this->canCompleteSatisfactionForm($usuario, $congreso)
            && $this->hasCompletedSatisfactionForm($usuario, $congreso);
    }
}
