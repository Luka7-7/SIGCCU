<?php

namespace Tests\Feature;

use App\Models\Asistencia;
use App\Models\Carrera;
use App\Models\ConferenciaTaller;
use App\Models\Congreso;
use App\Models\InscripcionConferenciaTaller;
use App\Models\InscripcionCongreso;
use App\Models\Propuesta;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class DescargasCongresoTest extends TestCase
{
    use RefreshDatabase;

    private Propuesta $propuesta;

    public function test_alumnos_y_docentes_con_asistencia_pueden_descargar_su_constancia(): void
    {
        foreach (['alumno', 'docente'] as $rol) {
            $usuario = $this->createUser($rol);
            $congreso = $this->createCongress($usuario);
            $actividad = $this->createActivity($congreso);
            $this->registerParticipant($usuario, $congreso, $actividad);
            $this->markAttendance($usuario, $actividad);

            $this->actingAs($usuario)
                ->get(route('congresos.index'))
                ->assertOk()
                ->assertSee('Completar satisfacción')
                ->assertDontSee('Descargar constancia PDF');

            $this->actingAs($usuario)
                ->get(route('congresos.constancia', $congreso))
                ->assertNotFound();

            $this->actingAs($usuario)
                ->get(route('congresos.satisfaccion', $congreso))
                ->assertOk()
                ->assertSee('Evaluación de satisfacción');

            $this->actingAs($usuario)
                ->post(route('congresos.satisfaccion.store', $congreso), [
                    'respuestas' => [9001 => '5', 9002 => '10'],
                ])
                ->assertRedirect(route('congresos.index'))
                ->assertSessionHas('status');

            $this->actingAs($usuario)
                ->get(route('congresos.index'))
                ->assertOk()
                ->assertSee('Descargar constancia PDF');

            $response = $this->actingAs($usuario)
                ->get(route('congresos.constancia', $congreso));

            $response->assertOk()
                ->assertHeader('Content-Type', 'application/pdf')
                ->assertHeader(
                    'Content-Disposition',
                    'attachment; filename="'.Str::slug($congreso->siglas.'-constancia-'.$usuario->matricula_numtrabajador).'.pdf"'
                );
            $this->assertStringStartsWith('%PDF-1.4', $response->getContent());
        }
    }

    public function test_user_without_an_active_attendance_cannot_download_a_certificate(): void
    {
        $usuario = $this->createUser('alumno');
        $congreso = $this->createCongress($usuario);
        $actividad = $this->createActivity($congreso);
        $this->registerParticipant($usuario, $congreso, $actividad);
        $this->markAttendance($usuario, $actividad, false);

        $this->actingAs($usuario)
            ->get(route('congresos.index'))
            ->assertOk()
            ->assertDontSee('Descargar constancia PDF');

        $this->actingAs($usuario)
            ->get(route('congresos.constancia', $congreso))
            ->assertNotFound();
    }

    public function test_certificate_requires_attendance_at_every_registered_activity(): void
    {
        $usuario = $this->createUser('alumno');
        $congreso = $this->createCongress($usuario);
        $actividad = $this->createActivity($congreso);
        $segundaActividad = $congreso->conferenciasTalleres()->create([
            'descripcion' => 'Segunda actividad',
            'tipo' => 'taller',
            'cupo' => 25,
            'ubicacion' => 'Aula',
            'fecha' => now()->subDays(10)->toDateString(),
            'hora_inicio' => '11:00:00',
            'hora_fin' => '12:00:00',
            'propuestas_id' => $this->propuesta->id,
        ]);
        $this->registerParticipant($usuario, $congreso, $actividad);
        InscripcionConferenciaTaller::query()->create([
            'usuario_id' => $usuario->id,
            'conferencia_taller_id' => $segundaActividad->id,
        ]);
        $this->markAttendance($usuario, $actividad);

        $this->actingAs($usuario)
            ->get(route('congresos.constancia', $congreso))
            ->assertNotFound();
    }

    public function test_certificate_is_unavailable_until_the_congress_ends(): void
    {
        $usuario = $this->createUser('alumno');
        $congreso = $this->createCongress($usuario);
        $congreso->update([
            'fecha_inicio' => now()->addDay()->toDateString(),
            'fecha_fin' => now()->addDays(2)->toDateString(),
        ]);
        $actividad = $this->createActivity($congreso);
        $this->registerParticipant($usuario, $congreso, $actividad);
        $this->markAttendance($usuario, $actividad);

        $this->actingAs($usuario)
            ->get(route('congresos.constancia', $congreso))
            ->assertNotFound();
    }

    public function test_docentes_can_download_the_attendance_log_for_an_accepted_congress(): void
    {
        $organizador = $this->createUser('docente');
        $otroDocente = $this->createUser('docente');
        $asistente = $this->createUser('alumno');
        $sinAsistencia = $this->createUser('alumno');
        $congreso = $this->createCongress($organizador);
        $congreso->update(['creador_id' => $organizador->id]);
        InscripcionCongreso::query()->create([
            'usuario_id' => $organizador->id,
            'congreso_id' => $congreso->id,
            'rol_congreso' => 'organizador',
            'aceptado' => true,
        ]);
        $actividad = $this->createActivity($congreso);
        $this->registerParticipant($asistente, $congreso, $actividad);
        $this->registerParticipant($sinAsistencia, $congreso, $actividad);
        $this->markAttendance($asistente, $actividad);

        $this->actingAs($organizador)
            ->get(route('docente.congresos.activities', $congreso))
            ->assertOk()
            ->assertSee('Descargar bitácora');

        $this->actingAs($otroDocente)
            ->get(route('docente.congresos.bitacora', $congreso))
            ->assertOk();

        $response = $this->actingAs($organizador)
            ->get(route('docente.congresos.bitacora', $congreso));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->assertHeader(
                'Content-Disposition',
                'attachment; filename="'.Str::slug($congreso->siglas.'-bitacora').'.xls"'
            )
            ->assertSee('Actividad inscrita')
            ->assertSee('Marcó asistencia')
            ->assertSee($asistente->nombre_completo)
            ->assertSee($sinAsistencia->nombre_completo)
            ->assertSee('Sí')
            ->assertSee('No');

        $this->actingAs($organizador)
            ->get(route('docente.congresos.asistencia-lista', $congreso))
            ->assertOk()
            ->assertSee($asistente->nombre_completo)
            ->assertSee($asistente->matricula_numtrabajador)
            ->assertSee('Firma');

        $this->actingAs($otroDocente)
            ->get(route('docente.congresos.asistencia-lista', $congreso))
            ->assertNotFound();
    }

    private function createUser(string $rol): Usuario
    {
        $carrera = Carrera::query()->create([
            'id' => ((int) Carrera::query()->max('id')) + 1,
            'nombre_carrera' => 'Ingeniería en Computación',
            'unidad_academica' => 'Unidad Académica de Ciencias Básicas e Ing.',
            'area' => 'ciencias basicas e ingenierias',
            'institucion' => 'Universidad Autónoma de Nayarit',
        ]);

        return Usuario::query()->create([
            'correo_electronico' => fake()->unique()->safeEmail(),
            'contrasena' => Hash::make('password'),
            'nombres' => 'Nombre',
            'apellidos' => 'Prueba',
            'rol' => $rol,
            'matricula_numtrabajador' => (string) random_int(10000000, 99999999),
            'Carrera_id' => $carrera->id,
            'activo' => true,
        ]);
    }

    private function createCongress(Usuario $organizador): Congreso
    {
        $congreso = Congreso::query()->create([
            'nombre' => 'Congreso de prueba',
            'siglas' => 'CDP',
            'edicion' => 1,
            'fecha_inicio' => now()->subDays(10)->toDateString(),
            'fecha_fin' => now()->subDays(8)->toDateString(),
            'registro_abre' => now()->subDay()->format('Y-m-d H:i:s'),
            'registro_cierre' => now()->addDay()->format('Y-m-d H:i:s'),
            'descripcion' => 'Congreso de prueba.',
            'minimo_talleres' => 0,
            'minimo_conferencias' => 0,
            'eje_tematico' => 'Pruebas',
        ]);
        $this->propuesta = Propuesta::query()->create([
            'resumen_url' => 'propuestas/resumen-'.$organizador->id.'.pdf',
            'resumen_estado' => 'Enviado',
            'usuario_id' => $organizador->id,
        ]);

        return $congreso;
    }

    private function createActivity(Congreso $congreso): ConferenciaTaller
    {
        return $congreso->conferenciasTalleres()->create([
            'descripcion' => 'Actividad de prueba',
            'tipo' => 'conferencia',
            'cupo' => 25,
            'ubicacion' => 'Auditorio',
            'fecha' => now()->addMonth()->toDateString(),
            'hora_inicio' => '09:00:00',
            'hora_fin' => '10:00:00',
            'propuestas_id' => $this->propuesta->id,
        ]);
    }

    private function registerParticipant(
        Usuario $usuario,
        Congreso $congreso,
        ConferenciaTaller $actividad
    ): void {
        InscripcionCongreso::query()->create([
            'usuario_id' => $usuario->id,
            'congreso_id' => $congreso->id,
            'rol_congreso' => 'asistente',
            'aceptado' => true,
        ]);
        InscripcionConferenciaTaller::query()->create([
            'usuario_id' => $usuario->id,
            'conferencia_taller_id' => $actividad->id,
        ]);
    }

    private function markAttendance(
        Usuario $usuario,
        ConferenciaTaller $actividad,
        bool $active = true
    ): void {
        Asistencia::query()->create([
            'usuario_id' => $usuario->id,
            'conferencia_taller_id' => $actividad->id,
            'fecha_hora' => now(),
            'ip' => '127.0.0.1',
            'Activo' => $active,
        ]);
    }
}
